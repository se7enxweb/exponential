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
     *                      'objects' => object id => number of versions and drafts it loses )
     */
    public static function purge( $apply, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $languageIDs = array_keys( eZContentLanguage::fetchList( true ) );
        if ( !$languageIDs )
            throw new RuntimeException( 'the content languages could not be read' );
        $places = new expContentLanguagePlaces( $db );
        $leftovers = $places->leftovers( $languageIDs );
        $purge = new self( $db, $apply );
        foreach ( array_keys( $leftovers ) as $bit )
            $purge->gone |= $bit;
        if ( $leftovers )
        {
            $purge->versions();
            $purge->attributes();
            $purge->names( 'ezcontentobject_name', 'language_id', array( 'contentobject_id', 'content_version', 'content_translation' ), 'contentobject_id', $purge->keptObjects, 'names of objects removed' );
            $purge->entries( 'ezcontentobject', 'language_mask', 'initial_language_id', 'object', array(), array_keys( $purge->keptObjects ) );
            $purge->entries( 'ezcontentclass', 'language_mask', 'initial_language_id', 'class', array( 'ezcontentclass_name' => array( 'language_id', 'contentclass_id' ) ) );
            $purge->entries( 'ezcobj_state_group', 'language_mask', 'default_language_id', 'state group', array( 'ezcobj_state_group_language' => array( 'real_language_id', 'contentobject_state_group_id' ) ) );
            $purge->entries( 'ezcobj_state', 'language_mask', 'default_language_id', 'state', array( 'ezcobj_state_language' => array( 'language_id', 'contentobject_state_id' ) ) );
            $tables = $places->tables();
            if ( in_array( 'eztags', $tables, true ) && in_array( 'eztags_keyword', $tables, true ) )
                $purge->entries( 'eztags', 'language_mask', 'main_language_id', 'tag', array( 'eztags_keyword' => array( 'language_id', 'keyword_id' ) ) );
            if ( in_array( 'ezcontentclass_attribute_ml', $tables, true ) )
                $purge->names( 'ezcontentclass_attribute_ml', 'language_id', array( 'contentclass_attribute_id', 'version', 'language_id' ), 'contentclass_attribute_id', array(), 'names of class attributes removed' );
            $purge->aliases();
            if ( $apply )
            {
                eZContentObject::clearCache();
                eZContentCacheManager::clearAllContentCache();
            }
        }
        return array( 'leftovers' => $leftovers, 'changes' => $purge->changes, 'kept' => $purge->kept, 'objects' => $purge->objects );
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
            if ( ( $keep & ~1 ) === 0 && $object )
            {
                if ( !isset( $remaining[$objectID] ) )
                    $remaining[$objectID] = count( $this->rows( 'ezcontentobject_version', array( 'contentobject_id' => $objectID ), array( 'id' ) ) );
                if ( (int)$row['status'] === eZContentObjectVersion::STATUS_PUBLISHED || (int)$object['current_version'] === $version || $remaining[$objectID] < 2 )
                {
                    $this->keptObjects[$objectID] = true;
                    $this->kept[] = "object $objectID, version $version, exists in a removed language only";
                    continue;
                }
                $remaining[$objectID]--;
                $this->objects[$objectID] = ( isset( $this->objects[$objectID] ) ? $this->objects[$objectID] : 0 ) + 1;
                $this->change( 'versions and drafts removed', function () use ( $objectID, $version ) {
                    $object = eZContentObjectVersion::fetchVersion( $version, $objectID );
                    if ( $object )
                        $object->removeThis();
                } );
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

    /** $preferred when the mask has it, else the lowest language of the mask. */
    private static function mainLanguage( $mask, $preferred )
    {
        if ( $preferred > 1 && ( $mask & $preferred ) )
            return $preferred & ~1;
        $mask &= ~1;
        return $mask & -$mask;
    }

    /** Counts a change, and makes it with --apply, each in a transaction of its own. */
    private function change( $text, callable $write )
    {
        $this->changes[$text] = ( isset( $this->changes[$text] ) ? $this->changes[$text] : 0 ) + 1;
        if ( !$this->apply )
            return;
        $this->db->begin();
        try
        {
            $write();
        }
        catch ( Throwable $e )
        {
            if ( $this->db->transactionCounter() > 0 )
                $this->db->rollback();
            throw $e;
        }
        $this->db->commit();
    }

    /** The rows whose column has the bit of a removed language, by their values. */
    private function find( $table, $column, array $fields )
    {
        if ( $this->db->databaseName() === 'mongo' )
            $rows = $this->db->aggregate( $table, array( array( '$match' => array( $column => array( '$bitsAnySet' => $this->gone ) ) ),
                                                         array( '$project' => array( '_id' => 0 ) + array_fill_keys( $fields, 1 ) ) ) );
        else
            $rows = $this->db->arrayQuery( 'SELECT ' . implode( ', ', $fields ) . " FROM $table WHERE " . $this->db->bitAnd( $column, $this->gone ) . ' > 0', array(), eZDBInterface::SERVER_MASTER );
        if ( !is_array( $rows ) )
            throw new RuntimeException( "$table.$column could not be read" );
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

    private function rows( $table, array $where, array $fields )
    {
        if ( $this->db->databaseName() === 'mongo' )
            return (array)$this->db->aggregate( $table, array( array( '$match' => $where ), array( '$project' => array( '_id' => 0 ) + array_fill_keys( $fields, 1 ) ) ) );
        return (array)$this->db->arrayQuery( 'SELECT ' . implode( ', ', $fields ) . " FROM $table WHERE " . $this->where( $where ), array(), eZDBInterface::SERVER_MASTER );
    }

    private function row( $table, array $where, array $fields )
    {
        $rows = $this->rows( $table, $where, $fields );
        return $rows ? $rows[0] : null;
    }

    private function update( $table, array $set, array $where )
    {
        if ( $this->db->databaseName() === 'mongo' )
            return $this->db->mongoUpdateMany( $table, self::typed( $where ), array( '$set' => $set ) );
        $columns = array();
        foreach ( $set as $column => $value )
            $columns[] = $column . ' = ' . (int)$value;
        return $this->db->query( "UPDATE $table SET " . implode( ', ', $columns ) . ' WHERE ' . $this->where( $where ) );
    }

    private function delete( $table, array $where )
    {
        if ( $this->db->databaseName() === 'mongo' )
            return $this->db->deleteWhere( $table, self::typed( $where ) );
        return $this->db->query( "DELETE FROM $table WHERE " . $this->where( $where ) );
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
