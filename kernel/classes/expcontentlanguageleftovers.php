<?php
/**
 * File containing the expContentLanguageLeftovers class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Removes what removed content languages left behind (exp:language:purge-leftovers), so that their places are free for
 * other languages. See expContentLanguagePlaces.
 *
 * - A version or draft that exists only in removed languages is removed, never a published or current version and never
 *   the last version of an object. From any other version the translation is removed.
 * - Names of objects, classes, states, state groups and tags in a removed language, URL aliases and the bits in the
 *   masks are removed. A main language that is gone becomes a language the entry has.
 * - What exists in removed languages only (an object, class, state, state group or tag) stays as it is and is reported:
 *   it needs a decision, and nothing here deletes content.
 * - The bit is taken out of an approval or multiplexer event of a workflow. An event limited to removed languages only
 *   stays as it is and is reported: without a language it would apply to every one.
 * - Reported without a removed language too: an event whose languages its column could not store, see
 *   expWorkflowEventLanguages::CUT_OFF. What was chosen cannot be read from it.
 * - A version whose object does not exist any more, in removed languages only, is removed and counted apart: nothing can
 *   show or translate it.
 *
 * What is to stay is found out by reading, so a read or write that fails ends the run (the entry 'error' of the result).
 *
 * Without $apply nothing is written; the result is the same list.
 *
 * @package kernel
 */
class expContentLanguageLeftovers
{
    /** @var eZDBInterface */
    private $db;

    /** @var bool */
    private $apply;

    /** @var int the bits of the languages that are gone, together */
    private $gone = 0;

    /** @var array action => number */
    private $changes = array();

    /** @var array id of the object => number of its versions that are removed */
    private $objects = array();

    /** @var string[] what stays */
    private $kept = array();

    /** @var array ids of objects that exist in removed languages only => true */
    private $keptObjects = array();

    private function __construct( $db, $apply )
    {
        $this->db = $db;
        $this->apply = (bool)$apply;
    }

    /**
     * @param bool $apply false: only list
     * @param eZDBInterface|null $db
     * @return array array( 'leftovers' => bit => table => rows (before), 'changes' => text => number, 'kept' => string[],
     *                      'objects' => object id => number of versions and drafts it loses,
     *                      'error' => null, or why the run ended early; the others then say what was done until then )
     */
    public static function purge( $apply, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $purge = new self( $db, $apply );
        $leftovers = array();
        $error = null;
        // An error in a transaction ends the script otherwise, and nobody learns what was done until then
        $handling = $db instanceof eZDBInterface ? expAuditIndexSchema::errorHandling( $db ) : null;
        if ( $handling !== null )
            $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            $languageIDs = array_keys( eZContentLanguage::fetchList( true ) );
            if ( !$languageIDs )
                throw new RuntimeException( 'the content languages could not be read' );
            $places = new expContentLanguagePlaces( $db );
            $leftovers = $places->leftovers( $languageIDs );
            foreach ( array_keys( $leftovers ) as $bit )
                $purge->gone |= $bit;
            if ( $leftovers )
                $purge->all( $places->tables() );
            $purge->cutOffEvents();
        }
        catch ( Throwable $e )
        {
            $error = $e->getMessage() !== '' ? $e->getMessage() : get_class( $e );
        }
        finally
        {
            if ( $handling !== null )
                $db->setErrorHandling( $handling );
        }
        if ( $apply && $purge->changes )
        {
            eZContentObject::clearCache();
            eZContentCacheManager::clearAllContentCache();
        }
        return array( 'leftovers' => $leftovers, 'changes' => $purge->changes, 'kept' => $purge->kept, 'objects' => $purge->objects, 'error' => $error );
    }

    /** @param string[] $tables the tables with languages this database has */
    private function all( array $tables )
    {
        $this->versions();
        $this->attributes();
        $this->names( 'ezcontentobject_name', 'language_id', array( 'contentobject_id', 'content_version', 'content_translation' ), 'contentobject_id', $this->keptObjects, 'names of objects removed' );
        $this->entries( 'ezcontentobject', 'language_mask', 'initial_language_id', 'object', array(), array_keys( $this->keptObjects ) );
        $this->entries( 'ezcontentclass', 'language_mask', 'initial_language_id', 'class', array( 'ezcontentclass_name' => array( 'language_id', 'contentclass_id' ) ) );
        $this->entries( 'ezcobj_state_group', 'language_mask', 'default_language_id', 'state group', array( 'ezcobj_state_group_language' => array( 'real_language_id', 'contentobject_state_group_id' ) ) );
        $this->entries( 'ezcobj_state', 'language_mask', 'default_language_id', 'state', array( 'ezcobj_state_language' => array( 'language_id', 'contentobject_state_id' ) ) );
        if ( in_array( 'eztags', $tables, true ) && in_array( 'eztags_keyword', $tables, true ) )
            $this->entries( 'eztags', 'language_mask', 'main_language_id', 'tag', array( 'eztags_keyword' => array( 'language_id', 'keyword_id' ) ) );
        if ( in_array( 'ezcontentclass_attribute_ml', $tables, true ) )
            $this->names( 'ezcontentclass_attribute_ml', 'language_id', array( 'contentclass_attribute_id', 'version', 'language_id' ), 'contentclass_attribute_id', array(), 'names of class attributes removed' );
        $this->aliases();
        $this->events();
    }

    /** Versions: removed when they have no other language, else without the translation. */
    private function versions()
    {
        $fields = array( 'id', 'contentobject_id', 'version', 'status', 'language_mask', 'initial_language_id' );
        $rows = $this->find( 'ezcontentobject_version', 'language_mask', $fields ) + $this->find( 'ezcontentobject_version', 'initial_language_id', $fields );
        $remaining = array();
        foreach ( $rows as $row )
        {
            $objectID = (int)$row['contentobject_id'];
            $version = (int)$row['version'];
            $keep = (int)$row['language_mask'] & ~$this->gone;
            $object = $this->row( 'ezcontentobject', array( 'id' => $objectID ), array( 'id', 'current_version', 'initial_language_id' ) );
            if ( ( $keep & ~1 ) === 0 && $object === null )
            {
                $this->change( 'versions without an object removed', function () use ( $row ) { $this->removeVersion( $row ); } );
                continue;
            }
            if ( ( $keep & ~1 ) === 0 )
            {
                if ( !isset( $remaining[$objectID] ) )
                    $remaining[$objectID] = count( $this->rows( 'ezcontentobject_version', array( 'contentobject_id' => $objectID ), array( 'id' ) ) );
                if ( (int)$row['status'] === eZContentObjectVersion::STATUS_PUBLISHED || (int)$object['current_version'] === $version || $remaining[$objectID] < 2 )
                {
                    $this->keptObjects[$objectID] = true;
                    $this->kept[] = "object $objectID, version $version, exists in a removed language only";
                    continue;
                }
                $this->change( 'versions and drafts removed', function () use ( $row ) { $this->removeVersion( $row ); } );
                $remaining[$objectID]--;
                $this->objects[$objectID] = ( isset( $this->objects[$objectID] ) ? $this->objects[$objectID] : 0 ) + 1;
                continue;
            }
            $set = array( 'language_mask' => $keep );
            if ( (int)$row['initial_language_id'] & $this->gone )
                $set['initial_language_id'] = self::mainLanguage( $keep, $object ? (int)$object['initial_language_id'] : 0 );
            $this->change( 'versions kept without the removed language', function () use ( $row, $set ) {
                $this->update( 'ezcontentobject_version', $set, array( 'id' => (int)$row['id'] ) );
            } );
        }
    }

    /** Removes a version with all that belongs to it, and looks whether it is gone. */
    private function removeVersion( array $row )
    {
        $version = eZContentObjectVersion::fetchVersion( (int)$row['version'], (int)$row['contentobject_id'] );
        if ( $version )
            $version->removeThis();
        if ( $this->row( 'ezcontentobject_version', array( 'id' => (int)$row['id'] ), array( 'id' ) ) )
            throw new RuntimeException( 'version ' . (int)$row['version'] . ' of object ' . (int)$row['contentobject_id'] . ' could not be removed' );
    }

    /** The attributes of the removed languages, through their datatypes (files and images go with them). */
    private function attributes()
    {
        foreach ( $this->find( 'ezcontentobject_attribute', 'language_id', array( 'id', 'version', 'contentobject_id' ) ) as $row )
        {
            if ( isset( $this->keptObjects[(int)$row['contentobject_id']] ) )
                continue;
            $key = array( 'id' => (int)$row['id'], 'version' => (int)$row['version'] );
            $this->change( 'attributes removed', function () use ( $key ) {
                $attribute = eZPersistentObject::fetchObject( eZContentObjectAttribute::definition(), null, $key );
                if ( $attribute )
                    $attribute->removeThis( $key['id'], $key['version'] );
                // its files would stay behind
                else if ( $this->row( 'ezcontentobject_attribute', $key, array( 'id' ) ) )
                    throw new RuntimeException( "attribute {$key['id']}, version {$key['version']}, could not be read" );
                // of a datatype that is not installed any more
                $this->delete( 'ezcontentobject_attribute', $key );
            } );
        }
    }

    /** The rows of a table that has one row for each language. */
    private function names( $table, $column, array $key, $owner, array $keptOwners, $text )
    {
        foreach ( $this->find( $table, $column, array_values( array_unique( array_merge( $key, array( $owner ) ) ) ) ) as $row )
        {
            if ( isset( $keptOwners[(int)$row[$owner]] ) )
                continue;
            $where = array_intersect_key( $row, array_flip( $key ) );
            $this->change( $text, function () use ( $table, $where ) { $this->delete( $table, $where ); } );
        }
    }

    /** Rows with a mask and a main language, and their names in the tables of $names ( table => language column, owner column ). */
    private function entries( $table, $maskColumn, $mainColumn, $what, array $names, array $reported = array() )
    {
        $key = $table === 'ezcontentclass' ? array( 'id', 'version' ) : array( 'id' );
        $fields = array_merge( $key, array( $maskColumn, $mainColumn ) );
        $kept = array();
        foreach ( $this->find( $table, $maskColumn, $fields ) + $this->find( $table, $mainColumn, $fields ) as $row )
        {
            $keep = (int)$row[$maskColumn] & ~$this->gone;
            if ( ( $keep & ~1 ) === 0 )
            {
                $kept[(int)$row['id']] = true;
                if ( !in_array( (int)$row['id'], $reported, true ) )
                    $this->kept[] = "$what " . (int)$row['id'] . ' exists in a removed language only';
                continue;
            }
            $set = array( $maskColumn => $keep );
            if ( (int)$row[$mainColumn] & $this->gone )
                $set[$mainColumn] = self::mainLanguage( $keep, 0 );
            $where = array_intersect_key( $row, array_flip( $key ) );
            $this->change( ( $what === 'class' ? 'classes' : $what . 's' ) . ' kept without the removed language', function () use ( $table, $set, $where ) { $this->update( $table, $set, $where ); } );
        }
        foreach ( $names as $nameTable => list( $column, $owner ) )
        {
            $keyColumns = $nameTable === 'ezcontentclass_name' ? array( 'contentclass_id', 'contentclass_version', $column ) : array( $owner, $column );
            if ( $nameTable === 'eztags_keyword' )
                $keyColumns = array( $owner, 'locale' );
            $this->names( $nameTable, $column, $keyColumns, $owner, $kept, 'names of ' . ( $what === 'class' ? 'classes' : $what . 's' ) . ' removed' );
        }
    }

    /** URL aliases: the bit, or the entry when it was its only language (one with entries below it stays as a folder). */
    private function aliases()
    {
        foreach ( $this->find( 'ezurlalias_ml', 'lang_mask', array( 'parent', 'text_md5', 'lang_mask' ) ) as $row )
        {
            $this->change( 'URL aliases cleaned', function () use ( $row ) {
                foreach ( expContentLanguagePlaces::all() as $bit )
                    if ( $bit & $this->gone & (int)$row['lang_mask'] )
                        eZURLAliasML::removeSingleEntry( (int)$row['parent'], $row['text_md5'], new eZContentLanguage( array( 'id' => $bit, 'locale' => '', 'name' => '', 'disabled' => 0 ) ) );
            } );
        }
    }

    /** Workflow events that are limited to languages. No language in the mask means every language. */
    private function events()
    {
        $reported = array();
        foreach ( $this->find( 'ezworkflow_event', 'data_int2', array( 'id', 'version', 'workflow_id', 'workflow_type_string', 'data_int2', 'data_text5' ) ) as $row )
        {
            if ( !in_array( $row['workflow_type_string'], expContentLanguagePlaces::ROWS['ezworkflow_event']['workflow_type_string'], true ) )
                continue;
            $id = (int)$row['id'];
            $mask = (int)$row['data_int2'];
            $keep = $mask & ~$this->gone;
            if ( $mask === expWorkflowEventLanguages::CUT_OFF )
                continue; // cutOffEvents()
            if ( $keep === 0 && !expWorkflowEventLanguages::codes( $row['data_text5'] ) )
            {
                if ( !isset( $reported[$id] ) )
                    $this->kept[] = "workflow event $id of workflow " . (int)$row['workflow_id'] . ' is limited to a removed language only';
                $reported[$id] = true;
                continue;
            }
            $where = array( 'id' => $id, 'version' => (int)$row['version'] );
            $this->change( 'workflow events kept without the removed language', function () use ( $keep, $where ) { $this->update( 'ezworkflow_event', array( 'data_int2' => $keep ), $where ); } );
        }
    }

    /** Workflow events whose languages were lost when they were stored */
    private function cutOffEvents()
    {
        $reported = array();
        foreach ( $this->rows( 'ezworkflow_event', array( 'data_int2' => expWorkflowEventLanguages::CUT_OFF ), array( 'id', 'workflow_id', 'workflow_type_string' ) ) as $row )
        {
            if ( isset( $reported[(int)$row['id']] ) || !in_array( $row['workflow_type_string'], expContentLanguagePlaces::ROWS['ezworkflow_event']['workflow_type_string'], true ) )
                continue;
            $reported[(int)$row['id']] = true;
            $this->kept[] = 'workflow event ' . (int)$row['id'] . ' of workflow ' . (int)$row['workflow_id'] . ' has lost the languages chosen for it, its column could not store them';
        }
    }

    /** $preferred when the mask has it, else the lowest language of the mask. */
    private static function mainLanguage( $mask, $preferred )
    {
        if ( $preferred > 1 && ( $mask & $preferred ) )
            return $preferred & ~1;
        $mask &= ~1;
        return $mask & -$mask;
    }

    /**
     * Counts a change; with --apply after it is made, each in a transaction of its own.
     *
     * @throws RuntimeException when it could not be written
     */
    private function change( $text, callable $write )
    {
        if ( $this->apply )
        {
            $mongo = $this->db->databaseName() === 'mongo';
            if ( $mongo )
                $this->db->setError();
            $this->db->begin();
            try
            {
                $write();
                // MongoDB has no transaction that a failed statement makes invalid; what the kernel calls did leaves its error
                if ( $mongo && $this->db->ErrorMessage !== '' )
                    throw new RuntimeException( $this->db->ErrorMessage );
            }
            catch ( Throwable $e )
            {
                if ( $this->db->transactionCounter() > 0 )
                    $this->db->rollback();
                throw $e;
            }
            if ( $this->db->commit() === false )
                throw new RuntimeException( "a change could not be written ($text)" );
        }
        $this->changes[$text] = ( isset( $this->changes[$text] ) ? $this->changes[$text] : 0 ) + 1;
    }

    /** The rows whose column has the bit of a removed language, by their values. */
    private function find( $table, $column, array $fields )
    {
        $rows = $this->read( $table, $fields, $this->db->bitAnd( $column, $this->gone ) . ' > 0', array( $column => array( '$bitsAnySet' => $this->gone ) ) );
        $found = array();
        foreach ( $rows as $row )
        {
            $values = array();
            foreach ( $fields as $field )
                $values[$field] = $row[$field];
            $found[implode( '|', $values )] = $values;
        }
        return $found;
    }

    /**
     * The one way this class reads. A failed read is never an empty result.
     *
     * @param string $table
     * @param string[] $fields
     * @param string $where for SQL
     * @param array $match for MongoDB
     * @throws RuntimeException when the table cannot be read
     * @return array
     */
    private function read( $table, array $fields, $where, array $match )
    {
        $error = '';
        if ( $this->db->databaseName() === 'mongo' )
        {
            // aggregate() gives an empty array for an error, and leaves its message
            $before = $this->db->ErrorMessage;
            $this->db->setError();
            $rows = $this->db->aggregate( $table, array( array( '$match' => $match ), array( '$project' => array( '_id' => 0 ) + array_fill_keys( $fields, 1 ) ) ) );
            $error = $this->db->ErrorMessage;
            if ( $error === '' )
                $this->db->ErrorMessage = $before;
        }
        else
            $rows = $this->db->arrayQuery( 'SELECT ' . implode( ', ', $fields ) . " FROM $table WHERE $where", array(), eZDBInterface::SERVER_MASTER );
        if ( !is_array( $rows ) || $error !== '' )
            throw new RuntimeException( "$table could not be read" . ( $error !== '' ? ": $error" : '' ) );
        return $rows;
    }

    private function rows( $table, array $where, array $fields )
    {
        return $this->read( $table, $fields, $this->where( $where ), self::typed( $where ) );
    }

    /** @return array|null null: there is no such row */
    private function row( $table, array $where, array $fields )
    {
        $rows = $this->rows( $table, $where, $fields );
        return $rows ? $rows[0] : null;
    }

    private function update( $table, array $set, array $where )
    {
        $columns = array();
        foreach ( $set as $column => $value )
            $columns[] = $column . ' = ' . (int)$value;
        $done = $this->db->databaseName() === 'mongo' ? $this->db->mongoUpdateMany( $table, self::typed( $where ), array( '$set' => $set ) )
                                                      : $this->db->query( "UPDATE $table SET " . implode( ', ', $columns ) . ' WHERE ' . $this->where( $where ) );
        if ( $done === false )
            throw new RuntimeException( "$table could not be changed" );
    }

    private function delete( $table, array $where )
    {
        $done = $this->db->databaseName() === 'mongo' ? $this->db->deleteWhere( $table, self::typed( $where ) )
                                                      : $this->db->query( "DELETE FROM $table WHERE " . $this->where( $where ) );
        if ( $done === false )
            throw new RuntimeException( "rows of $table could not be removed" );
    }

    private static function isText( $column )
    {
        return $column === 'content_translation' || $column === 'locale';
    }

    private static function typed( array $where )
    {
        foreach ( $where as $column => $value )
            $where[$column] = self::isText( $column ) ? (string)$value : (int)$value;
        return $where;
    }

    private function where( array $where )
    {
        $terms = array();
        foreach ( self::typed( $where ) as $column => $value )
            $terms[] = $column . ' = ' . ( is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'" );
        return implode( ' AND ', $terms );
    }
}
