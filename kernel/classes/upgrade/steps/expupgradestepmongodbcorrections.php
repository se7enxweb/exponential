<?php
/**
 * File containing the expUpgradeStepMongoDBCorrections class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * MongoDB only: corrects what earlier versions of the installer, of the import and of bin/mongodb/create_indexes.js left
 * in a database.
 *
 * - The unique index on ezurlalias_ml.id becomes an ordinary one: the addresses of an object in several languages share
 *   the id, so an address in a second language could not be stored.
 * - A unique index of the kernel's schema on a column that may be NULL (ezcontentobject.remote_id ...) holds only the rows
 *   that have a value: MongoDB counted a missing value as one and allowed a single row without it.
 * - A counter (collection ezsequence) below the highest id of its table is raised to it: the counters of ezkeyword and
 *   ezpreferences started at 1 in an imported database, and new rows took ids in use. No counter is lowered.
 * - A number in a column the schema declares as text becomes text ("2024"), so that names, logins and remote ids are
 *   found. A text the installer had changed ("007" stored as 7) cannot be told from the number: it becomes "7".
 *   Columns that refer to an id (expMongoDB::textColumnMayHoldNumbers()) are left as they are.
 *
 * The step reads every collection of the schema once to find such numbers. It can run while the site is in use, and
 * again.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepMongoDBCorrections extends expUpgradeBaseStep
{
    /** The BSON types of a number */
    const NUMBER_TYPES = array( 'int', 'long', 'double', 'decimal' );

    public function id()
    {
        return '6.0.15-mongodb-corrections';
    }

    public function stage()
    {
        return 'database';
    }

    public function description()
    {
        return 'MongoDB: an address may have a second language, counters start after the highest id, texts that look like numbers are texts';
    }

    public function engines()
    {
        return array( 'mongodb' );
    }

    public function detect( expUpgradeContext $context )
    {
        $plan = $this->plan( $context );
        return $plan ? self::effect( self::MISSING, count( $plan ) . ' correction(s) to make' )
                     : self::effect( self::PRESENT, 'indexes, counters and texts are right' );
    }

    public function plan( expUpgradeContext $context )
    {
        $plan = array();
        foreach ( self::wrongIndexes( $context->db() ) as $name )
            $plan[] = "replace the unique index $name of ezurlalias_ml by one that is not unique";
        foreach ( self::indexesWithoutFilter( $context->db() ) as $index )
            $plan[] = "let the unique index {$index['name']} of {$index['table']} allow several rows without a value";
        foreach ( self::lowCounters( $context ) as $name => $counter )
            $plan[] = "raise the counter $name from {$counter['seq']} to {$counter['highest']}";
        foreach ( self::numbersInTexts( $context ) as $table => $columns )
            foreach ( $columns as $column => $count )
                $plan[] = "store $count number(s) in $table.$column as text";
        return $plan;
    }

    public function apply( expUpgradeContext $context )
    {
        $db = $context->db();
        $done = array();
        $failures = array();
        $aliases = self::collection( $db, 'ezurlalias_ml' );
        foreach ( self::wrongIndexes( $db ) as $name )
        {
            $aliases->dropIndex( $name );
            $aliases->createIndex( array( 'id' => 1 ), array( 'name' => 'ezurlalias_ml_id' ) );
            $done[] = "replaced the unique index $name of ezurlalias_ml by one that is not unique";
        }
        foreach ( self::indexesWithoutFilter( $db ) as $index )
        {
            $collection = self::collection( $db, $index['table'] );
            $collection->dropIndex( $index['name'] );
            $options = array( 'name' => $index['name'], 'unique' => true );
            try
            {
                $collection->createIndex( $index['keys'], $options + array( 'partialFilterExpression' => $index['filter'] ) );
                $done[] = "the unique index {$index['name']} of {$index['table']} allows several rows without a value";
            }
            catch ( Exception $e )
            {
                $failures[] = "index {$index['name']} of {$index['table']}: " . $e->getMessage();
                $collection->createIndex( $index['keys'], $options );
            }
        }
        foreach ( self::lowCounters( $context ) as $name => $counter )
        {
            // $max: a row stored in the meantime may have raised it further
            self::collection( $db, 'ezsequence' )->updateOne( array( '_id' => $name ), array( '$max' => array( 'seq' => $counter['highest'] ) ) );
            $done[] = "raised the counter $name from {$counter['seq']} to {$counter['highest']}";
        }
        foreach ( self::numbersInTexts( $context ) as $table => $columns )
        {
            $collection = self::collection( $db, $table );
            foreach ( array_keys( $columns ) as $column )
            {
                $count = 0;
                foreach ( $collection->find( array( $column => array( '$type' => self::NUMBER_TYPES ) ), array( 'projection' => array( $column => 1 ) ) ) as $document )
                {
                    try
                    {
                        // the old value in the filter: a value saved in the meantime stays
                        $collection->updateOne( array( '_id' => $document['_id'], $column => $document[$column] ),
                                                array( '$set' => array( $column => (string)$document[$column] ) ) );
                        $count++;
                    }
                    catch ( Exception $e )
                    {
                        $failures[] = "$table.$column " . (string)$document[$column] . ': ' . $e->getMessage();
                    }
                }
                if ( $count )
                    $done[] = "stored $count number(s) in $table.$column as text";
            }
        }
        if ( method_exists( $db, 'fallbackInvalidate' ) )
            $db->fallbackInvalidate();
        if ( $failures )
            throw new RuntimeException( count( $failures ) . ' correction(s) could not be made, correct the values by hand and run the step again: '
                                        . implode( '; ', array_slice( $failures, 0, 5 ) ) );
        return $done;
    }

    /** @return MongoDB\Collection */
    private static function collection( $db, $name )
    {
        return $db->getClient()->selectCollection( $db->DB, $name );
    }

    /**
     * The unique indexes on ezurlalias_ml.id alone.
     *
     * @param expMongoDB $db
     * @return string[] their names
     */
    public static function wrongIndexes( $db )
    {
        if ( !in_array( 'ezurlalias_ml', $db->listCollectionNames(), true ) )
            return array();
        $names = array();
        foreach ( self::collection( $db, 'ezurlalias_ml' )->listIndexes() as $index )
            if ( $index->isUnique() && array_keys( (array)$index->getKey() ) === array( 'id' ) )
                $names[] = $index->getName();
        return $names;
    }

    /**
     * The unique indexes of the kernel's schema that must allow several rows without a value (expMongoDB::uniqueIndexFilter())
     * and do not. An index that is missing is not reported. Empty on a database that is not MongoDB itself.
     *
     * @param expMongoDB $db
     * @return array[] table, name, keys, filter
     */
    public static function indexesWithoutFilter( $db )
    {
        $profile = $db->wireProfile();
        if ( $profile['name'] !== 'mongodb' )
            return array();
        $collections = array_flip( $db->listCollectionNames() );
        $found = array();
        foreach ( eZDbSchema::readArray( 'share/db_schema.dba' ) as $table => $definition )
        {
            if ( !isset( $collections[$table], $definition['indexes'] ) )
                continue;
            foreach ( $definition['indexes'] as $index )
            {
                if ( $index['type'] !== 'unique' )
                    continue;
                $fields = array();
                foreach ( $index['fields'] as $field )
                    $fields[] = is_array( $field ) ? $field['name'] : $field;
                $filter = expMongoDB::uniqueIndexFilter( $fields, $definition['fields'] );
                if ( !$filter )
                    continue;
                foreach ( self::collection( $db, $table )->listIndexes() as $existing )
                    if ( $existing->isUnique() && array_keys( (array)$existing->getKey() ) === $fields && !isset( $existing['partialFilterExpression'] ) )
                        $found[] = array( 'table' => $table, 'name' => $existing->getName(), 'keys' => (array)$existing->getKey(), 'filter' => $filter );
            }
        }
        return $found;
    }

    /**
     * The counters below the highest id of their table.
     *
     * @param expUpgradeContext $context
     * @return array counter name => array( 'seq' => int, 'highest' => int )
     */
    public static function lowCounters( expUpgradeContext $context )
    {
        $db = $context->db();
        $collections = array_flip( $db->listCollectionNames() );
        $low = array();
        foreach ( self::collection( $db, 'ezsequence' )->find() as $counter )
        {
            $parts = explode( '.', (string)$counter['_id'] );
            $table = $parts[0];
            $column = isset( $parts[1] ) ? $parts[1] : 'id';
            // other counters may be kept there: only those of a table with that column
            if ( !isset( $collections[$table] ) || !isset( expMongoDB::numericColumns( $table )[$column] ) )
                continue;
            $highest = self::collection( $db, $table )->findOne( array( $column => array( '$type' => self::NUMBER_TYPES ) ),
                                                                 array( 'sort' => array( $column => -1 ), 'projection' => array( $column => 1 ) ) );
            if ( $highest !== null && (int)(string)$highest[$column] > (int)$counter['seq'] )
                $low[(string)$counter['_id']] = array( 'seq' => (int)$counter['seq'], 'highest' => (int)(string)$highest[$column] );
        }
        ksort( $low );
        return $low;
    }

    /**
     * How many numbers each column holds that the schema (the kernel's and that of the active extensions) declares as
     * text.
     *
     * @param expUpgradeContext $context
     * @return array table => array( column => int )
     */
    public static function numbersInTexts( expUpgradeContext $context )
    {
        $db = $context->db();
        $found = array();
        $collections = $db->listCollectionNames();
        sort( $collections );
        foreach ( $collections as $table )
        {
            $group = array( '_id' => null );
            $columns = array();
            foreach ( expMongoDB::declaredColumns( $table ) as $column => $definition )
            {
                if ( !in_array( $definition['type'], array( 'char', 'varchar', 'text', 'tinytext', 'mediumtext', 'longtext' ), true )
                  || expMongoDB::textColumnMayHoldNumbers( $column ) )
                    continue;
                $key = 'c' . count( $columns );
                $columns[$key] = $column;
                $group[$key] = array( '$sum' => array( '$cond' => array( array( '$in' => array( array( '$type' => '$' . $column ), self::NUMBER_TYPES ) ), 1, 0 ) ) );
            }
            if ( !$columns )
                continue;
            foreach ( self::collection( $db, $table )->aggregate( array( array( '$group' => $group ) ) ) as $row )
                foreach ( $columns as $key => $column )
                    if ( (int)$row[$key] > 0 )
                        $found[$table][$column] = (int)$row[$key];
        }
        return $found;
    }
}
