<?php
/**
 * File containing the expContentJobContentImport class.
 *
 * The content job 'contentimport': objects of one class created below a parent node, or updated by their remote id,
 * from JSON lines or CSV, in the background as the user who asked for it. Each value is given in the datatype's string
 * format (fromString(), the format the export 'contentexport' writes), so an export of a class can be read back.
 *
 * Parameters: format (jsonl or csv), data (the text, at most rest.ini [BulkApiSettings] MaxImportBytes), class (a class
 * identifier), parent_node_id, update (true: a row whose remote id exists updates that object; false: such a row is an
 * error), language (a locale, optional: the site's default). validate() parses and checks everything before a job
 * exists, so a dry run of the API set bulk answers the plan: rows, creates, updates, the columns read and ignored and
 * the first errors (row number and reason), and writes nothing. The normalized parameters keep the parsed rows, not
 * the text.
 *
 * Rights: creating needs content/create of the class below the parent (canCreateClassList()), updating content/edit
 * of each object, both checked as the requesting user in validate() and again by the worker as the job's owner. A
 * row that fails is skipped and listed in the result (errors), the others are imported.
 *
 * A JSON line is an object: remoteId (optional), fields (identifier => string), or the fields at the top level. A CSV
 * file has a header line: remoteId (optional) and attribute identifiers; the base columns of an export (nodeId,
 * objectId, name ...) are ignored.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentJobContentImport implements expContentJobType
{
    /** Rows imported per batch, per unit of BatchSize */
    const ROWS_PER_UNIT = 1;

    /** Errors kept in the plan and the result at most */
    const MAX_ERRORS = 50;

    /** @return int the largest text an import takes */
    public static function maxBytes()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $max = $ini->hasVariable( 'BulkApiSettings', 'MaxImportBytes' ) ? (int)$ini->variable( 'BulkApiSettings', 'MaxImportBytes' ) : 2097152;
        return $max > 0 ? $max : 2097152;
    }

    /**
     * Parses the text of an import into rows (pure).
     *
     * @param string $data
     * @param string $format jsonl or csv
     * @return array( rows: list of array( line, remoteId, fields ), errors: list of array( line, message ) )
     */
    public static function parse( $data, $format )
    {
        $rows = array();
        $errors = array();
        if ( $format === 'csv' )
        {
            $h = fopen( 'php://temp', 'r+' );
            fwrite( $h, (string)$data );
            rewind( $h );
            $header = fgetcsv( $h, 0, ',', '"', '' );
            if ( !is_array( $header ) || $header === array( null ) )
                return array( 'rows' => array(), 'errors' => array( array( 'line' => 1, 'message' => 'The CSV has no header line.' ) ) );
            $header = array_map( function ( $c ) { return trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string)$c ) ); }, $header );
            $line = 1;
            while ( ( $cells = fgetcsv( $h, 0, ',', '"', '' ) ) !== false )
            {
                $line++;
                if ( $cells === array( null ) )
                    continue;
                if ( count( $cells ) !== count( $header ) )
                {
                    $errors[] = array( 'line' => $line, 'message' => sprintf( 'The line has %d cells, the header %d.', count( $cells ), count( $header ) ) );
                    continue;
                }
                $values = array_combine( $header, $cells );
                // a formula guard of the export ('=...) is taken off again
                foreach ( $values as $k => $v )
                    if ( is_string( $v ) && strlen( $v ) > 1 && $v[0] === "'" && strpbrk( $v[1], "=+-@\t\r" ) !== false )
                        $values[$k] = substr( $v, 1 );
                $remoteId = isset( $values['remoteId'] ) ? trim( (string)$values['remoteId'] ) : '';
                $fields = array_diff_key( $values, array_flip( expContentJobContentExport::BASE ) );
                $rows[] = array( 'line' => $line, 'remoteId' => $remoteId, 'fields' => array_map( 'strval', $fields ) );
            }
            fclose( $h );
            return array( 'rows' => $rows, 'errors' => $errors );
        }
        $line = 0;
        foreach ( preg_split( '/\r\n|\n|\r/', (string)$data ) as $text )
        {
            $line++;
            if ( trim( $text ) === '' )
                continue;
            $record = json_decode( $text, true );
            if ( !is_array( $record ) || ( $record && array_keys( $record ) === range( 0, count( $record ) - 1 ) ) )
            {
                $errors[] = array( 'line' => $line, 'message' => 'The line is not a JSON object.' );
                continue;
            }
            $fields = isset( $record['fields'] ) && is_array( $record['fields'] ) ? $record['fields'] : array_diff_key( $record, array_flip( expContentJobContentExport::BASE ) + array( 'fields' => 0 ) );
            $clean = array();
            foreach ( $fields as $k => $v )
            {
                if ( !is_scalar( $v ) && $v !== null )
                {
                    $errors[] = array( 'line' => $line, 'message' => "The value of $k is not text, a number or a boolean." );
                    continue 2;
                }
                $clean[(string)$k] = is_bool( $v ) ? ( $v ? '1' : '0' ) : (string)$v;
            }
            $rows[] = array( 'line' => $line, 'remoteId' => isset( $record['remoteId'] ) ? trim( (string)$record['remoteId'] ) : '', 'fields' => $clean );
        }
        return array( 'rows' => $rows, 'errors' => $errors );
    }

    /**
     * The plan of parsed rows against a class (pure apart from the callables).
     *
     * @param array $parsed parse()
     * @param string[] $attributes the class's attribute identifiers
     * @param callable $existing function( string $remoteId ): null (no object), true (an object the user may edit), false (one they may not)
     * @param bool $update rows whose remote id exists update it
     * @return array( rows: the rows to import, each with action create or update; creates, updates, columns, ignored, errors )
     */
    public static function plan( array $parsed, array $attributes, callable $existing, $update )
    {
        $errors = $parsed['errors'];
        $rows = array();
        $columns = array();
        $ignored = array();
        $creates = 0;
        $updates = 0;
        $seen = array();
        foreach ( $parsed['rows'] as $row )
        {
            $fields = array();
            foreach ( $row['fields'] as $k => $v )
            {
                if ( in_array( $k, $attributes, true ) )
                {
                    $fields[$k] = $v;
                    $columns[$k] = true;
                }
                else if ( $k !== 'remoteId' )
                    $ignored[$k] = true;
            }
            if ( !$fields )
            {
                $errors[] = array( 'line' => $row['line'], 'message' => 'The row has no field of the class.' );
                continue;
            }
            $action = 'create';
            if ( $row['remoteId'] !== '' )
            {
                if ( !preg_match( '/^[A-Za-z0-9_.:\-]{1,100}$/', $row['remoteId'] ) )
                {
                    $errors[] = array( 'line' => $row['line'], 'message' => 'The remote id has characters other than letters, digits and _ . : -.' );
                    continue;
                }
                if ( isset( $seen[$row['remoteId']] ) )
                {
                    $errors[] = array( 'line' => $row['line'], 'message' => 'The remote id ' . $row['remoteId'] . ' is in line ' . $seen[$row['remoteId']] . ' already.' );
                    continue;
                }
                $seen[$row['remoteId']] = $row['line'];
                $found = $existing( $row['remoteId'] );
                if ( $found !== null )
                {
                    if ( !$update )
                    {
                        $errors[] = array( 'line' => $row['line'], 'message' => 'An object with the remote id ' . $row['remoteId'] . ' exists (update is off).' );
                        continue;
                    }
                    if ( $found === false )
                    {
                        $errors[] = array( 'line' => $row['line'], 'message' => 'The object with the remote id ' . $row['remoteId'] . ' is of another class, or you may not edit it.' );
                        continue;
                    }
                    $action = 'update';
                }
            }
            $action === 'update' ? $updates++ : $creates++;
            $rows[] = array( 'line' => $row['line'], 'remoteId' => $row['remoteId'], 'action' => $action, 'fields' => $fields );
        }
        usort( $errors, function ( $a, $b ) { return $a['line'] <=> $b['line']; } );
        return array( 'rows' => $rows, 'creates' => $creates, 'updates' => $updates, 'columns' => array_keys( $columns ), 'ignored' => array_keys( $ignored ),
                      'errorCount' => count( $errors ), 'errors' => array_slice( $errors, 0, self::MAX_ERRORS ) );
    }

    /**
     * The remote id of an imported row that names none (pure).
     *
     * @return string
     */
    public static function generatedRemoteId( $jobId, $line )
    {
        return 'import:' . preg_replace( '/[^A-Za-z0-9-]/', '', (string)$jobId ) . ':' . (int)$line;
    }

    /** @return bool|null null: no such object; else whether the current user may edit it */
    protected static function existing( $remoteId, $classIdentifier )
    {
        $object = eZContentObject::fetchByRemoteID( (string)$remoteId );
        if ( !$object instanceof eZContentObject )
            return null;
        return (string)$object->attribute( 'class_identifier' ) === (string)$classIdentifier && $object->canEdit();
    }

    public function validate( array $params, eZUser $user )
    {
        $format = isset( $params['format'] ) ? (string)$params['format'] : 'jsonl';
        if ( !in_array( $format, array( 'jsonl', 'csv' ), true ) )
            throw new expContentJobException( "Unknown import format $format: jsonl or csv." );
        if ( isset( $params['rows'] ) && is_array( $params['rows'] ) && !isset( $params['data'] ) )
            $parsed = array( 'rows' => $params['rows'], 'errors' => array() ); // stored parameters, validated again
        else
        {
            $data = isset( $params['data'] ) ? (string)$params['data'] : '';
            if ( $data === '' )
                throw new expContentJobException( 'data is empty: the JSON lines or the CSV to import.' );
            if ( strlen( $data ) > self::maxBytes() )
                throw new expContentJobException( sprintf( 'data has %d bytes; an import takes at most %d (rest.ini [BulkApiSettings] MaxImportBytes).', strlen( $data ), self::maxBytes() ) );
            $parsed = self::parse( $data, $format );
        }
        $classIdentifier = isset( $params['class'] ) ? (string)$params['class'] : '';
        $class = $classIdentifier !== '' ? eZContentClass::fetchByIdentifier( $classIdentifier ) : null;
        if ( !$class instanceof eZContentClass )
            throw new expContentJobException( "There is no class $classIdentifier." );
        $parentId = isset( $params['parent_node_id'] ) ? (int)$params['parent_node_id'] : 0;
        $parent = $parentId > 0 ? eZContentObjectTreeNode::fetch( $parentId ) : null;
        if ( !$parent instanceof eZContentObjectTreeNode || !$parent->canRead() )
            throw new expContentJobException( "There is no node $parentId you may read." );
        $language = isset( $params['language'] ) ? trim( (string)$params['language'] ) : '';
        if ( $language !== '' && !eZContentLanguage::fetchByLocale( $language ) )
            throw new expContentJobException( "There is no language $language." );
        $attributes = array();
        foreach ( $class->fetchAttributes() as $attribute )
            $attributes[] = (string)$attribute->attribute( 'identifier' );
        $update = !empty( $params['update'] );
        $plan = self::plan( $parsed, $attributes, function ( $remoteId ) use ( $classIdentifier ) { return self::existing( $remoteId, $classIdentifier ); }, $update );
        if ( $plan['creates'] > 0 )
        {
            $allowed = false;
            foreach ( (array)$parent->canCreateClassList( true ) as $creatable )
                if ( (int)( is_object( $creatable ) ? $creatable->attribute( 'id' ) : $creatable['id'] ) === (int)$class->attribute( 'id' ) )
                    $allowed = true;
            if ( !$allowed )
                throw new expContentJobException( "You may not create objects of the class $classIdentifier below node $parentId (content/create)." );
        }
        if ( !$plan['rows'] )
            throw new expContentJobException( 'Nothing to import: ' . ( $plan['errors'] ? 'line ' . $plan['errors'][0]['line'] . ': ' . $plan['errors'][0]['message'] : 'no rows.' ) );
        return array( 'format' => $format, 'class' => $classIdentifier, 'parent_node_id' => $parentId, 'path' => (string)$parent->attribute( 'path_string' ),
                      'update' => $update, 'language' => $language, 'rows' => $plan['rows'], 'creates' => $plan['creates'], 'updates' => $plan['updates'],
                      'columns' => $plan['columns'], 'ignored' => $plan['ignored'], 'errorCount' => $plan['errorCount'], 'errors' => $plan['errors'] );
    }

    public function countNodes( array $params )
    {
        return isset( $params['rows'] ) ? count( $params['rows'] ) : 0;
    }

    public function locks( array $params )
    {
        // new children of the parent: the parent itself, so no move or removal of it runs meanwhile
        return array( array( 'path' => (string)$params['path'], 'mode' => expContentJobLock::NODE ) );
    }

    public function describe( array $params )
    {
        return sprintf( 'Import %d %s objects below node %d (%d new, %d updated) from %s', count( (array)$params['rows'] ), $params['class'], (int)$params['parent_node_id'],
                        (int)$params['creates'], (int)$params['updates'], $params['format'] === 'csv' ? 'CSV' : 'JSON lines' );
    }

    public function prepare( expContentJob $job )
    {
        $cp =& $job->checkpoint();
        if ( !isset( $cp['index'] ) )
        {
            $cp['index'] = 0;
            $cp['created'] = 0;
            $cp['updated'] = 0;
            $cp['errors'] = array();
        }
    }

    public function runBatch( expContentJob $job, $batchSize )
    {
        $cp =& $job->checkpoint();
        $params = $job->params();
        $rows = (array)$params['rows'];
        $take = max( 1, (int)$batchSize * self::ROWS_PER_UNIT );
        $user = eZUser::currentUser();
        $parent = eZContentObjectTreeNode::fetch( (int)$params['parent_node_id'] );
        $class = eZContentClass::fetchByIdentifier( (string)$params['class'] );
        $mayCreate = false;
        if ( $parent && $class )
            foreach ( (array)$parent->canCreateClassList( true ) as $creatable )
                if ( (int)( is_object( $creatable ) ? $creatable->attribute( 'id' ) : $creatable['id'] ) === (int)$class->attribute( 'id' ) )
                    $mayCreate = true;
        $start = (int)$cp['index'];
        $end = min( count( $rows ), $start + $take );
        for ( $i = $start; $i < $end; $i++ )
        {
            $row = $rows[$i];
            $error = self::importRow( $row, $params, $user, $mayCreate, $job->id() );
            if ( $error === 'created' )
                $cp['created']++;
            else if ( $error === 'updated' )
                $cp['updated']++;
            else if ( count( $cp['errors'] ) < self::MAX_ERRORS )
                $cp['errors'][] = array( 'line' => (int)$row['line'], 'message' => $error );
        }
        $cp['index'] = $end;
        eZContentObject::clearCache();
        return array( 'done' => $end - $start, 'finished' => $end >= count( $rows ), 'done_total' => $end,
                      'message' => sprintf( '%d of %d rows: %d new, %d updated', $end, count( $rows ), (int)$cp['created'], (int)$cp['updated'] ) );
    }

    /**
     * @return string created, updated, or why the row was skipped
     */
    protected static function importRow( array $row, array $params, eZUser $user, $mayCreate, $jobId )
    {
        if ( $row['remoteId'] === '' )
        {
            // a row without a remote id gets one of the job and its line: a batch run again after a crash finds it
            $row['remoteId'] = self::generatedRemoteId( $jobId, $row['line'] );
            if ( eZContentObject::fetchByRemoteID( $row['remoteId'] ) instanceof eZContentObject )
                return 'created';
        }
        $object = $row['remoteId'] !== '' && $row['action'] === 'update' ? eZContentObject::fetchByRemoteID( $row['remoteId'] ) : null;
        if ( $row['action'] === 'create' && eZContentObject::fetchByRemoteID( $row['remoteId'] ) instanceof eZContentObject )
            return strpos( $row['remoteId'], 'import:' ) === 0 ? 'created' : 'An object with the remote id ' . $row['remoteId'] . ' exists now.';
        if ( $object instanceof eZContentObject )
        {
            if ( !$params['update'] || (string)$object->attribute( 'class_identifier' ) !== (string)$params['class'] || !$object->canEdit() )
                return 'The object with the remote id ' . $row['remoteId'] . ' cannot be updated by this user.';
            $update = array( 'attributes' => $row['fields'] );
            if ( $params['language'] !== '' )
                $update['language'] = $params['language'];
            return eZContentFunctions::updateAndPublishObject( $object, $update ) ? 'updated' : 'The object could not be published.';
        }
        if ( !$mayCreate )
            return 'This user may not create objects of the class here.';
        $create = array( 'parent_node_id' => (int)$params['parent_node_id'], 'class_identifier' => (string)$params['class'],
                         'creator_id' => (int)$user->attribute( 'contentobject_id' ), 'attributes' => $row['fields'] );
        $create['remote_id'] = $row['remoteId'];
        if ( $params['language'] !== '' )
            $create['language'] = $params['language'];
        return eZContentFunctions::createAndPublishObject( $create ) instanceof eZContentObject ? 'created' : 'The object could not be created.';
    }

    public function afterBatch( expContentJob $job )
    {
    }

    public function finish( expContentJob $job )
    {
        $cp = $job->checkpoint();
        $job->setResult( 'created', isset( $cp['created'] ) ? (int)$cp['created'] : 0 );
        $job->setResult( 'updated', isset( $cp['updated'] ) ? (int)$cp['updated'] : 0 );
        $job->setResult( 'skipped', isset( $cp['errors'] ) ? count( $cp['errors'] ) : 0 );
        $job->setResult( 'errors', isset( $cp['errors'] ) ? array_values( $cp['errors'] ) : array() );
    }
}

?>
