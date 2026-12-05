<?php
/**
 * File containing the expContentJobContentExport class.
 *
 * The content job 'contentexport': the content of a subtree (optionally of one class) as JSON lines or CSV, written in
 * the background as the user who asked for it may read it (the worker runs as the job's owner, so the tree fetches
 * apply that user's content/read). The file lies next to the job (var/<site>/jobs/content/<id>.export, site user only,
 * no web access) and goes with the job when finished jobs are purged ([ContentJobSettings] KeepDays). The API set bulk
 * hands out a short-lived signed address of it (bulk.contentJobs.download, doc/eng-us/headless/bulk-and-jobs.md).
 *
 * Parameters: node_id (the subtree), class (a class identifier, optional), format (jsonl or csv), fields (attribute
 * identifiers, optional: all), language (a locale, optional: each object's main language). validate() adds path,
 * total (what the user may read) and limit (at most rest.ini [BulkApiSettings] MaxExportItems).
 *
 * The fields graphql.ini HiddenFieldList[] and HiddenDatatypeList[] hide (user accounts, passwords, the form recipients)
 * are never exported (expApiOperationCall::fieldShown()).
 *
 * A record (JSON lines): nodeId, objectId, remoteId, parentNodeId, classIdentifier, name, language, urlAlias,
 * published, modified, fields (attribute identifier => the datatype's string format, toString(): what an import with
 * fromString() reads back). CSV: the same base columns, then one column per field of fields, or of the class's
 * attributes when class is given; without either, no field columns.
 *
 * A batch reads only; the checkpoint keeps the offset and the length of the file after the last batch, so a job
 * resumed after a crash cuts what a batch wrote after that and writes it again. The result: file, name, format, count,
 * total, bytes, sha256.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentJobContentExport implements expContentJobType
{
    /** Records written per batch, per unit of BatchSize */
    const RECORDS_PER_UNIT = 4;

    /** The suffix of the export file in the job store */
    const SUFFIX = '.export';

    /** The formats */
    const FORMATS = array( 'jsonl' => 'application/x-ndjson', 'csv' => 'text/csv' );

    /** The base columns of a record */
    const BASE = array( 'nodeId', 'objectId', 'remoteId', 'parentNodeId', 'classIdentifier', 'name', 'language', 'urlAlias', 'published', 'modified' );

    /**
     * The export file of a job.
     *
     * @param expContentJob|string $job
     * @return string
     */
    public static function file( $job )
    {
        return expContentJobStore::path( is_object( $job ) ? $job->id() : (string)$job, self::SUFFIX );
    }

    /** @return int the most records one export holds */
    public static function maxItems()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $max = $ini->hasVariable( 'BulkApiSettings', 'MaxExportItems' ) ? (int)$ini->variable( 'BulkApiSettings', 'MaxExportItems' ) : 100000;
        return $max > 0 ? $max : 100000;
    }

    /**
     * The subtree fetch of an export.
     *
     * @param array $params normalized
     * @return array the parameters of eZContentObjectTreeNode::subTreeByNodeID()
     */
    public static function fetchParameters( array $params )
    {
        $fetch = array( 'MainNodeOnly' => true, 'SortBy' => array( array( 'path', true ) ) );
        if ( $params['class'] !== '' )
            $fetch += array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array( $params['class'] ) );
        return $fetch;
    }

    public function validate( array $params, eZUser $user )
    {
        $format = isset( $params['format'] ) ? (string)$params['format'] : 'jsonl';
        if ( !isset( self::FORMATS[$format] ) )
            throw new expContentJobException( "Unknown export format $format: jsonl or csv." );
        $nodeId = isset( $params['node_id'] ) ? (int)$params['node_id'] : 0;
        $node = $nodeId > 0 ? eZContentObjectTreeNode::fetch( $nodeId ) : null;
        if ( !$node instanceof eZContentObjectTreeNode || ( $nodeId !== 1 && !$node->canRead() ) )
            throw new expContentJobException( "There is no node $nodeId you may read." );
        $class = isset( $params['class'] ) ? trim( (string)$params['class'] ) : '';
        if ( $class !== '' && !eZContentClass::fetchByIdentifier( $class ) )
            throw new expContentJobException( "There is no class $class." );
        $fields = array();
        foreach ( isset( $params['fields'] ) ? (array)$params['fields'] : array() as $field )
        {
            if ( !is_string( $field ) || !preg_match( '/^[a-z0-9_]{1,50}$/', $field ) )
                throw new expContentJobException( 'A field is an attribute identifier (a-z, 0-9, _).' );
            $fields[] = $field;
        }
        $language = isset( $params['language'] ) ? trim( (string)$params['language'] ) : '';
        if ( $language !== '' && !eZContentLanguage::fetchByLocale( $language ) )
            throw new expContentJobException( "There is no language $language." );
        $normalized = array( 'node_id' => $nodeId, 'path' => (string)$node->attribute( 'path_string' ), 'class' => $class, 'format' => $format,
                             'fields' => array_values( array_unique( $fields ) ), 'language' => $language );
        $total = (int)eZContentObjectTreeNode::subTreeCountByNodeID( self::fetchParameters( $normalized ), $nodeId );
        $normalized['total'] = $total;
        $normalized['limit'] = min( $total, self::maxItems() );
        return $normalized;
    }

    public function countNodes( array $params )
    {
        return isset( $params['limit'] ) ? (int)$params['limit'] : 0;
    }

    public function locks( array $params )
    {
        // reads only
        return array();
    }

    public function describe( array $params )
    {
        return sprintf( 'Export %d items below node %d%s as %s', (int)$params['limit'], (int)$params['node_id'],
                        $params['class'] !== '' ? ' of the class ' . $params['class'] : '', $params['format'] === 'csv' ? 'CSV' : 'JSON lines' );
    }

    /**
     * The CSV columns of an export.
     *
     * @return string[] base columns, then the field identifiers
     */
    public static function columns( array $params )
    {
        $fields = $params['fields'];
        if ( !$fields && $params['class'] !== '' && ( $class = eZContentClass::fetchByIdentifier( $params['class'] ) ) )
            foreach ( $class->fetchAttributes() as $attribute )
                if ( !class_exists( 'expApiOperationCall' )
                     || expApiOperationCall::fieldShown( $params['class'], (string)$attribute->attribute( 'identifier' ), (string)$attribute->attribute( 'data_type_string' ), true ) )
                    $fields[] = (string)$attribute->attribute( 'identifier' );
        return array_merge( self::BASE, $fields );
    }

    /**
     * One CSV line (pure), RFC 4180, with a leading quote guard against spreadsheet formulas.
     *
     * @param array $cells
     * @return string
     */
    public static function csvLine( array $cells )
    {
        $out = array();
        foreach ( $cells as $c )
        {
            $c = is_bool( $c ) ? ( $c ? '1' : '0' ) : (string)$c;
            if ( $c !== '' && strpbrk( $c[0], "=+-@\t\r" ) !== false )
                $c = "'" . $c;
            $out[] = '"' . str_replace( '"', '""', $c ) . '"';
        }
        return implode( ',', $out ) . "\r\n";
    }

    /**
     * The record of a node.
     *
     * @param eZContentObjectTreeNode $node
     * @param array $params normalized
     * @return array
     */
    public static function record( eZContentObjectTreeNode $node, array $params )
    {
        $object = $node->attribute( 'object' );
        $language = $params['language'] !== '' ? $params['language'] : (string)$object->attribute( 'initial_language_code' );
        $map = $object->fetchDataMap( false, $language );
        if ( !$map )
        {
            $language = (string)$object->attribute( 'initial_language_code' );
            $map = $object->fetchDataMap( false, $language );
        }
        $fields = array();
        $class = (string)$object->attribute( 'class_identifier' );
        foreach ( (array)$map as $identifier => $attribute )
            // graphql.ini HiddenFieldList[] and HiddenDatatypeList[] (user accounts, passwords, form recipients) are never
            // exported; the export runs for a signed-in user, who reads e-mail addresses as the rights allow
            if ( ( !$params['fields'] || in_array( $identifier, $params['fields'], true ) )
                 && ( !class_exists( 'expApiOperationCall' ) || expApiOperationCall::fieldShown( $class, (string)$identifier, (string)$attribute->attribute( 'data_type_string' ), true ) ) )
                $fields[(string)$identifier] = (string)$attribute->toString();
        $time = function ( $t ) { return (int)$t > 0 ? gmdate( 'c', (int)$t ) : null; };
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'objectId' => (int)$object->attribute( 'id' ), 'remoteId' => (string)$object->attribute( 'remote_id' ),
                      'parentNodeId' => (int)$node->attribute( 'parent_node_id' ), 'classIdentifier' => (string)$object->attribute( 'class_identifier' ),
                      'name' => (string)$object->name( false, $language ), 'language' => $language, 'urlAlias' => (string)$node->attribute( 'url_alias' ),
                      'published' => $time( $object->attribute( 'published' ) ), 'modified' => $time( $object->attribute( 'modified' ) ),
                      'fields' => $fields );
    }

    /**
     * A record as a line of the format (pure).
     *
     * @param array $record
     * @param string $format
     * @param string[] $columns CSV only
     * @return string
     */
    public static function line( array $record, $format, array $columns = array() )
    {
        if ( $format !== 'csv' )
        {
            if ( !$record['fields'] )
                $record['fields'] = new stdClass();
            return json_encode( $record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n";
        }
        $cells = array();
        foreach ( $columns as $column )
            $cells[] = array_key_exists( $column, $record ) && $column !== 'fields' ? $record[$column]
                     : ( isset( $record['fields'][$column] ) ? $record['fields'][$column] : '' );
        return self::csvLine( $cells );
    }

    public function prepare( expContentJob $job )
    {
        $cp =& $job->checkpoint();
        $file = self::file( $job );
        if ( !isset( $cp['offset'] ) || !is_file( $file ) || @filesize( $file ) < (int)$cp['bytes'] )
        {
            $cp['offset'] = 0;
            $cp['bytes'] = 0;
            $cp['count'] = 0;
        }
    }

    public function runBatch( expContentJob $job, $batchSize )
    {
        $cp =& $job->checkpoint();
        $params = $job->params();
        $file = self::file( $job );
        $new = !is_file( $file );
        $fh = @fopen( $file, 'c' );
        if ( !$fh )
            throw new expContentJobException( "The export file $file cannot be written." );
        if ( $new )
        {
            @chmod( $file, eZFile::fileMode( 0660 ) );
            expContentJobStore::fixOwner( $file );
        }
        // what a batch wrote after the last checkpoint (a crash before it was saved) is written again
        ftruncate( $fh, (int)$cp['bytes'] );
        fseek( $fh, 0, SEEK_END );
        $columns = $params['format'] === 'csv' ? self::columns( $params ) : array();
        $write = function ( $s ) use ( $fh, $file ) {
            if ( fwrite( $fh, $s ) !== strlen( $s ) )
                throw new expContentJobException( "The export file $file could not be written completely (disk full?)." );
        };
        if ( (int)$cp['bytes'] === 0 && $columns )
            $write( self::csvLine( $columns ) );
        $limit = (int)$params['limit'];
        $take = min( max( 1, (int)$batchSize * self::RECORDS_PER_UNIT ), max( 0, $limit - (int)$cp['offset'] ) );
        $nodes = $take > 0 ? (array)eZContentObjectTreeNode::subTreeByNodeID( self::fetchParameters( $params ) + array( 'Offset' => (int)$cp['offset'], 'Limit' => $take ),
                                                                              (int)$params['node_id'] ) : array();
        foreach ( $nodes as $node )
            $write( self::line( self::record( $node, $params ), $params['format'], $columns ) );
        fflush( $fh );
        $bytes = ftell( $fh );
        fclose( $fh );
        eZContentObject::clearCache();
        $cp['offset'] = (int)$cp['offset'] + $take;
        $cp['bytes'] = $bytes;
        $cp['count'] = (int)$cp['count'] + count( $nodes );
        $finished = $cp['offset'] >= $limit || count( $nodes ) < $take;
        return array( 'done' => count( $nodes ), 'finished' => $finished, 'done_total' => (int)$cp['count'],
                      'message' => sprintf( '%d of %d items', (int)$cp['count'], $limit ) );
    }

    public function afterBatch( expContentJob $job )
    {
    }

    public function finish( expContentJob $job )
    {
        $params = $job->params();
        $cp = $job->checkpoint();
        $file = self::file( $job );
        $job->setResult( 'file', basename( $file ) );
        $job->setResult( 'name', 'export-' . $job->id() . '.' . $params['format'] );
        $job->setResult( 'format', (string)$params['format'] );
        $job->setResult( 'count', isset( $cp['count'] ) ? (int)$cp['count'] : 0 );
        $job->setResult( 'total', (int)$params['total'] );
        $job->setResult( 'bytes', is_file( $file ) ? (int)filesize( $file ) : 0 );
        $job->setResult( 'sha256', is_file( $file ) ? hash_file( 'sha256', $file ) : '' );
    }
}

?>
