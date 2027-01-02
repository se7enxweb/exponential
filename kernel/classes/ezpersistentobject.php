<?php
/**
 * File containing the eZPersistentObject class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

 use Exception as Exception;
 use MongoDB\Client;
 use MongoDB\Driver\ServerApi;

/**
 * Allows for object persistence in a database
 *
 * Classes which stores simple types in databases should inherit from this
 * and implement the definition() function. The class will then get initialization,
 * fetching, listing, moving, storing and deleting for free as well as attribute
 * access. The new class must have a constructor which takes one parameter called
 * $row and pass that this constructor.
 *
 * <code>
 * class MyClass extends eZPersistentObject
 * {
 *     public function __construct( $row )
 *     {
 *         parent::__construct( $row );
 *     }
 * }
 * </code>
 *
 * @package eZKernel
 */
#[AllowDynamicProperties]
class eZPersistentObject
{
    /**
     * Whether the data is dirty, ie needs to be stored, or not.
     *
     * @todo Change the actual access to protected instead of just marking it as such
     * @access protected
     * @var bool
     */
    public $PersistentDataDirty;

    /** Backing store for dynamic persistent fields (replaces PHP dynamic properties). */
    protected array $__persistentData = [];

    public function __get( string $name )
    {
        return $this->__persistentData[$name] ?? null;
    }

    public function __set( string $name, $value ): void
    {
        $this->__persistentData[$name] = $value;
    }

    public function __isset( string $name ): bool
    {
        return isset( $this->__persistentData[$name] );
    }

    public function __unset( string $name ): void
    {
        unset( $this->__persistentData[$name] );
    }

    /**
     * The connection of the call in progress when it is not the site's database (onConnection()), else null.
     *
     * @var eZDBInterface|null
     */
    protected static $connectionDB = null;

    /**
     * Initializes the object with the $row.
     *
     * It will try to set each field taken from the database row. Calls fill
     * to do the job. If $row is an integer, it will try to fetch it from the
     * database using it as the unique ID.
     *
     * @param int|array $row
     */
    public function __construct( $row = null )
    {
        //var_dump($row);
        $this->PersistentDataDirty = false;
        if ( is_numeric( $row ) )
            $row = $this->fetch( $row, false );
           // var_dump($row);
        $this->fill( $row );
    }

    /**
     * @deprecated Use eZPersistentObject::__construct() instead
     * @param int|array $row
     */
    public function eZPersistentObject( $row = null )
    {
        self::__construct( $row );
    }

    /**
     * Tries to fill in the data in the object by using the object definition
     * which is returned by the function definition() and the database row
     * data $row. Each field will be fetch from the definition and then
     * use that fieldname to fetch from the row and set the data.
     *
     * @todo Change the actual access to protected instead of just marking it as such
     * @access protected
     * @param array $row
     * @return bool
     */
    public function fill( $row )
    {
        if ( !is_array( $row ) )
            return;
        $def = $this->definition();

        foreach ( $def["fields"] as $key => $item )
        {
            //var_dump( $row[$key]); echo "<hr>";
            if ( isset( $item['name'] ) )
            {
                $item = $item['name'];
            }
            $this->$item = isset( $row[$key] ) ? $row[$key] : null;
        }

        return true;
    }

    /**
     * For the given array $fields treats its keys (for associative array) or
     * values (for non-associative array) as table fields names and replaces them
     * with short names (aliases) found in $fieldDefs.
     *
     * @todo Change the actual access to protected instead of just marking it as such
     * @access protected
     * @param eZDBInterface $db
     * @param array $fieldDefs
     * @param array $fields
     * @return void
     */
    public static function replaceFieldsWithShortNames( eZDBInterface $db, array $fieldDefs, &$fields )
    {
        if ( !$db->useShortNames() || !$fields )
            return;

        $short_fields_names = array();
        foreach ( $fields as $key => $val )
        {
            if( is_numeric( $key ) ) // $fields is not an associative array
            {
                if ( array_key_exists( $val,  $fieldDefs ) &&
                     is_array( $fieldDefs[$val] ) && array_key_exists( 'short_name', $fieldDefs[$val] ) )
                {
                    $short_fields_names[$key] = $fieldDefs[$val]['short_name'];
                }
                else
                    $short_fields_names[$key] = $val;
            }
            else // $fields is an associative array
            {
                if ( array_key_exists( $key,  $fieldDefs ) &&
                     is_array( $fieldDefs[$key] ) && array_key_exists( 'short_name', $fieldDefs[$key] ) )
                {
                    $newkey = $fieldDefs[$key]['short_name'];
                }
                else
                    $newkey = $key;
                $short_fields_names[$newkey] = $val;
            }

        }
        $fields = $short_fields_names;
    }

    /**
     * For the given array $fields treats its keystable fields names and replaces them
     * with long names if there is an alias in $fieldDefs.
     *
     * @access protected
     * @param eZDBInterface $db
     * @param array $fieldDefs
     * @param array $fields
     * @return void
     */
    protected static function replaceFieldsWithLongNames( eZDBInterface $db, array $fieldDefs, &$fields )
    {
        if ( !$db->useShortNames() || !$fields )
            return;

        foreach ( $fieldDefs as $fieldName => $fieldDefinition )
        {
            if ( !isset( $fieldDefinition['short_name'] ) )
            {
                continue;
            }
            $shortName = $fieldDefinition['short_name'];
            if ( !isset( $fields[$shortName] ) )
            {
                // A column that is NULL is renamed too, unless the row already has a value under the long name
                if ( !is_array( $fields ) || !array_key_exists( $shortName, $fields ) || array_key_exists( $fieldName, $fields ) )
                {
                    continue;
                }
            }
            $fields[$fieldName] = $fields[$shortName];
            unset( $fields[$shortName] );
        }
    }

    /**
     * The pattern of a plain column name, optionally qualified by its table: name or table.name. D: $ matches only at
     * the very end, not before a trailing newline.
     */
    const PLAIN_IDENTIFIER_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/D';

    /**
     * Whether $name may be written into a query as a column name (ORDER BY, GROUP BY, a condition, an alias): a
     * field of the definition, by its long or its short name, alone or as table.field, or a plain identifier
     * (letters, digits and underscores, not starting with a digit), optionally qualified by a table name.
     *
     * Anything else (an expression, a function, a second statement, a comment) is refused: sort keys and the like
     * come from code, and a caller that passes a value it was given (a request parameter) must not be able to put
     * SQL of its own into the query.
     *
     * @param mixed $name
     * @param array $fieldDefs The fields of the definition ($def['fields']), or none
     * @return bool
     */
    public static function isPlainIdentifier( $name, array $fieldDefs = array() )
    {
        if ( !is_string( $name ) || $name === '' )
        {
            return false;
        }
        if ( preg_match( self::PLAIN_IDENTIFIER_PATTERN, $name ) )
        {
            return true;
        }
        if ( !$fieldDefs )
        {
            return false;
        }

        // a field of the definition whose name is not a plain identifier, alone or behind a plain table name
        $field = $name;
        $dot = strpos( $name, '.' );
        if ( $dot !== false )
        {
            if ( !preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/D', substr( $name, 0, $dot ) ) )
            {
                return false;
            }
            $field = substr( $name, $dot + 1 );
        }
        if ( array_key_exists( $field, $fieldDefs ) )
        {
            return true;
        }
        foreach ( $fieldDefs as $fieldDef )
        {
            if ( is_array( $fieldDef ) && isset( $fieldDef['short_name'] ) && $fieldDef['short_name'] === $field )
            {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether $name may be written into a WHERE condition as its left side: a plain column name (see
     * isPlainIdentifier()), or one wrapped in LOWER() or UPPER(), as eZUser::fetchByName() does.
     *
     * @param mixed $name
     * @return bool
     */
    public static function isConditionColumn( $name )
    {
        if ( self::isPlainIdentifier( $name ) )
        {
            return true;
        }
        return is_string( $name )
            && (bool)preg_match( '/^\s*(LOWER|UPPER)\s*\(\s*[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?\s*\)\s*$/iD', $name );
    }

    /**
     * The ORDER BY clause of a sort list, field => direction (" ORDER BY a ASC, b DESC"), or '' when nothing is
     * left to sort by.
     *
     * A sort key is written only when it is a field of the definition or a plain identifier
     * (isPlainIdentifier()); any other key is left out with an error in the debug output, so the page still renders.
     * The direction is DESC for "desc" (in any case) and for true, as before, and ASC for anything else.
     *
     * @param array $sortList field => direction
     * @param array $fieldDefs The fields of the definition ($def['fields'])
     * @return string
     */
    public static function sortText( array $sortList, array $fieldDefs = array() )
    {
        $parts = array();
        foreach ( $sortList as $sortID => $sortType )
        {
            if ( !self::isPlainIdentifier( $sortID, $fieldDefs ) )
            {
                eZDebug::writeError( 'Sort key refused, not a column name: ' . var_export( $sortID, true ), __METHOD__ );
                continue;
            }
            $descending = $sortType === true || ( is_string( $sortType ) && strtolower( $sortType ) === 'desc' );
            $parts[] = $sortID . ( $descending ? ' DESC' : ' ASC' );
        }
        return $parts ? ' ORDER BY ' . implode( ', ', $parts ) : '';
    }

    /**
     * The GROUP BY clause of a list of fields (" GROUP BY a, b"), or '' when nothing is left to group by. A field
     * that is not a field of the definition or a plain identifier is left out with an error, as in sortText().
     *
     * @param array $groupingList
     * @param array $fieldDefs The fields of the definition ($def['fields'])
     * @return string
     */
    public static function groupingText( array $groupingList, array $fieldDefs = array() )
    {
        $parts = array();
        foreach ( $groupingList as $groupingID )
        {
            if ( !self::isPlainIdentifier( $groupingID, $fieldDefs ) )
            {
                eZDebug::writeError( 'Grouping key refused, not a column name: ' . var_export( $groupingID, true ), __METHOD__ );
                continue;
            }
            $parts[] = $groupingID;
        }
        return $parts ? ' GROUP BY ' . implode( ', ', $parts ) : '';
    }

    /**
     * Fetches the number of rows by using the object definition.
     *
     * Uses fetchObjectList for the actual SQL handling.
     * See {@link eZPersistentObject::fetchObjectList()} for a full description
     * of the input parameters.
     *
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param array|null $conds
     * @param string|null $field
     * @return int
     */
    public static function count( $def, $conds = null, $field = null )
    {
        if ( !isset( $field ) )
        {
            $field = '*';
        }
        else if ( $field !== '*' && !self::isPlainIdentifier( $field, $def['fields'] )
                  && !( is_string( $field ) && preg_match( '/^DISTINCT\s+(.+)$/iD', $field, $distinct )
                        && self::isPlainIdentifier( $distinct[1], $def['fields'] ) ) )
        {
            eZDebug::writeError( 'Count field refused, not a column name: ' . var_export( $field, true ), __METHOD__ );
            $field = '*';
        }
        $customFields = array( array( 'operation' => 'COUNT( ' . $field . ' )', 'name' => 'row_count' ) );
        $rows = eZPersistentObject::fetchObjectList( $def, array(), $conds, array(), null, false, false, $customFields );
        return $rows[0]['row_count'];
    }

    /**
     * Fetches and returns an object based on the given parameters and returns
     * is either as an object or as an array
     *
     * See {@link eZPersistentObject::fetchObjectList()} for a full description
     * of the input parameters.
     *
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param array $field_filters If defined determines the fields which are extracted, if not all fields are fetched
     * @param array $conds An array of conditions which determines which rows are fetched
     * @param bool $asObject If true the returned item is an object otherwise a db row (array).
     * @param array|null $grouping An array of elements to group by
     * @param array $custom_fields|null An array of extra fields to fetch, each field may be a SQL operation
     * @return eZPersistentObject|array|null
     */
    public static function fetchObject( $def, $field_filters, $conds, $asObject = true, $grouping = null, $custom_fields = null )
    {
        $rows = eZPersistentObject::fetchObjectList( $def, $field_filters, $conds,
                                                      array(), null, $asObject,
                                                      $grouping, $custom_fields );
                                                      
        ///var_dump($rows[0]); die('silly');
        if ( $rows )
            return $rows[0];
        return null;
    }

    /**
     * Removes the object from the database, it will use the keys in the object
     * definition to figure out which table row should be removed unless
     * $conditions is defined as an array with fieldnames.
     *
     * It uses removeObject to do the real job and passes the object defintion,
     * conditions and extra conditions \a $extraConditions to this function.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array|null $conditions
     * @param array|null $extraConditions
     * @return void
     */
    public function remove( $conditions = null, $extraConditions = null )
    {
        $def = $this->definition();
        $keys = $def["keys"];
        if ( !is_array( $conditions ) )
        {
            $conditions = array();
            foreach ( $keys as $key )
            {
                $value = $this->attribute( $key );
                $conditions[$key] = $value;
            }
        }
        eZPersistentObject::removeObject( $def, $conditions, $extraConditions );
    }

    /**
     * Runs a read whose empty result leads to a removal ("nothing else uses this file"), and tells "nothing found"
     * from "not read": the MongoDB driver answers both with an empty list and keeps the error apart, the other
     * drivers give false. Who gets false here leaves things as they are.
     *
     * @param callable $read returns the rows
     * @return array|false the rows, false when the database could not be read
     */
    public static function rowsOrFalse( $read )
    {
        $db = eZDB::instance();
        $mongo = $db->databaseName() === 'mongo';
        if ( $mongo )
            $db->setError();
        $rows = call_user_func( $read );
        if ( is_array( $rows ) && ( !$mongo || (string)$db->errorMessage() === '' ) )
            return $rows;
        eZDebug::writeError( 'The database could not be read, nothing is removed: ' . $db->errorMessage(), __METHOD__ );
        return false;
    }

    /**
     * Deletes the object from the table defined in $def with conditions $conditions
     * and extra conditions \a $extraConditions. The extra conditions will either be
     * appended to the existing conditions or overwrite existing fields.
     *
     * Uses conditionText() to create the condition SQL.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param array|null $conditions
     * @param array|null $extraConditions
     * @return void
     */
    public static function removeObject( $def, $conditions = null, $extraConditions = null )
    {
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
        {
            self::onConnection( $db, function () use ( $def, $conditions, $extraConditions ) {
                self::removeObject( $def, $conditions, $extraConditions );
            } );
            return;
        }

        $table = $def["name"];
        if ( is_array( $extraConditions ) )
        {
            foreach ( $extraConditions as $key => $cond )
            {
                $conditions[$key] = $cond;
            }
        }

        // substitute fields mentioned the conditions whith their short names (if any)
        $fields = $def['fields'];
        eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $conditions );

        $cond_text = eZPersistentObject::conditionText( $conditions );

        if ( $db->databaseName() === 'mongo' )
        {
            $filter = [];
            foreach ( $conditions as $field => $value )
                $filter[$field] = is_numeric( $value ) ? (int)$value : $value;
            $db->deleteWhere( $table, $filter );
        }
        else
        {
            $db->query( "DELETE FROM $table $cond_text" );
        }
    }

    /**
     * The rows that match $conditions and have columns the definition does not name, each as
     * array( 'row' => the whole row, 'unknown' => the values of those columns ). Another system that shares the
     * database adds such columns to tables of Exponential. Code that removes a row and inserts it again reads them
     * first and writes them back with storeUndefinedColumns(). Empty, after one query, for a table without such columns.
     * A field of the definition under the name another system gives it is not one of them (translatedColumns()).
     *
     * @param array $def
     * @param array $conditions as for conditionText()
     * @return array
     */
    protected static function fetchUndefinedColumns( $def, $conditions )
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $match = array();
            foreach ( $conditions as $field => $condition )
                $match[$field] = is_array( $condition ) ? array( '$in' => array_map( 'intval', $condition[0] ) ) : (int)$condition;
            $rows = $db->aggregate( $def['name'], array( array( '$match' => $match ), array( '$project' => array( '_id' => 0 ) ) ) );
        }
        else
            $rows = $db->arrayQuery( 'SELECT * FROM ' . $def['name'] . self::conditionText( $conditions ) );

        $defined = array();
        foreach ( $def['fields'] as $name => $field )
        {
            $defined[strtolower( $name )] = true;
            if ( is_array( $field ) && !empty( $field['short_name'] ) )
                $defined[strtolower( $field['short_name'] )] = true;
        }

        $found = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $unknown = array();
            foreach ( $row as $column => $value )
                if ( !isset( $defined[strtolower( $column )] ) && self::isConditionColumn( $column ) )
                    $unknown[$column] = $value;
            if ( $unknown )
                $found[] = array( 'row' => $row, 'unknown' => $unknown );
        }

        $translated = $found ? self::translatedColumns( $def, $conditions, $defined, array_keys( $found[0]['unknown'] ) ) : array();
        foreach ( $translated ? $found : array() as $index => $entry )
        {
            $found[$index]['unknown'] = array_diff_key( $entry['unknown'], $translated );
            if ( !$found[$index]['unknown'] )
                unset( $found[$index] );
        }
        return array_values( $found );
    }

    /**
     * Those of $columns that are fields of the definition under another name. Where a system that shares the database
     * has renamed columns, the connection can translate the names (ImplementationAlias in site.ini); its rows have such
     * a column under both names. The connection itself is asked: each column is selected as a number of its own, and a
     * field that comes back with the number of a column is this column. Written back as an unknown one, the column
     * would overwrite the field.
     *
     * On MongoDB no name is translated: the Platform stores its documents with the names of Exponential, and no
     * connection to MongoDB adds others (Storage::toDocument() and ExponentialNames in its core).
     *
     * @param array $def
     * @param array $conditions as for conditionText(), matching at least one row
     * @param array $defined lower-case names of the fields => true
     * @param array $columns
     * @return array column => true; all columns if the connection does not answer
     */
    private static function translatedColumns( $def, $conditions, $defined, $columns )
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            return array();

        $select = array();
        foreach ( $columns as $number => $column )
            $select[] = "$number AS $column";
        $rows = $db->arrayQuery( 'SELECT ' . implode( ', ', $select ) . ' FROM ' . $def['name'] . self::conditionText( $conditions ), array( 'limit' => 1 ) );
        if ( !is_array( $rows ) || !isset( $rows[0] ) )
            return array_fill_keys( $columns, true );

        $translated = array();
        foreach ( $rows[0] as $name => $number )
            if ( isset( $defined[strtolower( $name )], $columns[(int)$number] ) )
                $translated[$columns[(int)$number]] = true;
        return $translated;
    }

    /**
     * Writes values read by fetchUndefinedColumns() to the rows that match $conditions.
     *
     * @param array $def
     * @param array $conditions column => integer value
     * @param array $values column => value
     */
    protected static function storeUndefinedColumns( $def, $conditions, $values )
    {
        if ( !$values )
            return;

        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $db->upsert( $def['name'], array_map( 'intval', $conditions ), $values );
            return;
        }
        $set = array();
        foreach ( $values as $column => $value )
            $set[] = $column . ( $value === null ? '=NULL' : "='" . $db->escapeString( is_bool( $value ) ? (string)(int)$value : (string)$value ) . "'" );
        $db->query( 'UPDATE ' . $def['name'] . ' SET ' . implode( ', ', $set ) . self::conditionText( $conditions ) );
    }

    /**
     * Stores the object in the database, uses storeObject() to do the actual
     * job and passes $fieldFilters to it.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array|null $fieldFilters
     * @return void
     */
    public function store( $fieldFilters = null )
    {
        eZPersistentObject::storeObject( $this, $fieldFilters );
    }

    /**
     * Makes sure data is stored if the data is considered dirty.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array|null $fieldFilters
     * @return void
     */
    public function sync( $fieldFilters = null )
    {
        if ( $this->hasDirtyData() )
            $this->store( $fieldFilters );
    }

    /**
     * Stores the data in $obj to database.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @todo Change the actual access to protected instead of just marking it as such
     * @access protected
     * @param eZPersistentObject $obj
     * @param array|null $fieldFilters If specified only certain fields will be stored.
     * @return void
     */
    /**
     * A value of a condition for the MongoDB branch of fetchObjectList(), cast as the field's datatype says.
     *
     * @param mixed $value
     * @param string|null $dtype
     * @return mixed
     */
    /**
     * The id of a new row on MongoDB: from the table's sequence counter, which only grows, as an auto_increment
     * column does on the other databases. The highest id plus one gave a removed row's id to the next new row, so rows
     * that still pointed to the removed one (a newsletter subscription of a removed subscriber) belonged to the new
     * one; two writers could also take the same id.
     *
     * @param object $db the MongoDB database handler
     * @param string $table
     * @param string $column the increment key
     * @return int
     */
    public static function mongoNextID( $db, $table, $column )
    {
        if ( method_exists( $db, 'nextAtomicID' ) )
        {
            $id = $db->nextAtomicID( $table . '.' . $column, $table, $column );
            if ( $id )
                return (int)$id;
        }
        return (int)$db->nextSeqID( $table, $column );
    }

    protected static function mongoValue( $value, $dtype )
    {
        if ( $value !== null && !is_array( $value ) && ( $dtype === 'integer' || $dtype === 'int' ) )
            return (int)$value;
        if ( $value !== null && !is_array( $value ) && ( $dtype === 'float' || $dtype === 'double' ) )
            return (float)$value;
        return $value;
    }

    /**
     * An array condition of fetchObjectList() as a MongoDB filter of one field, as conditionText() writes it for SQL:
     * array( array( 1, 3 ) ) is IN ( 1, 3 ), array( false, array( 1, 9 ) ) is BETWEEN 1 AND 9, array( '>', 5 ) the
     * operator (>=, <=, <, >, =, <>, !=, like). Anything else (a filter written for MongoDB) is kept as it is.
     *
     * @param array $value
     * @param string|null $dtype
     * @return mixed
     */
    protected static function mongoCondition( array $value, $dtype )
    {
        if ( !array_key_exists( 0, $value ) )
            return $value;
        if ( is_array( $value[0] ) )
        {
            $list = array();
            foreach ( $value[0] as $item )
                $list[] = self::mongoValue( $item, $dtype );
            return array( '$in' => $list );
        }
        if ( array_key_exists( 1, $value ) && is_array( $value[1] ) && count( $value[1] ) >= 2 )
        {
            $range = array_values( $value[1] );
            return array( '$gte' => self::mongoValue( $range[0], $dtype ), '$lte' => self::mongoValue( $range[1], $dtype ) );
        }
        if ( is_string( $value[0] ) && array_key_exists( 1, $value ) && !is_array( $value[1] ) )
        {
            $compared = self::mongoValue( $value[1], $dtype );
            switch ( strtolower( $value[0] ) )
            {
                case '=':  return $compared;
                case '<>':
                case '!=': return array( '$ne' => $compared );
                case '<':  return array( '$lt' => $compared );
                case '<=': return array( '$lte' => $compared );
                case '>':  return array( '$gt' => $compared );
                case '>=': return array( '$gte' => $compared );
                case 'like':
                    $pattern = '';
                    foreach ( preg_split( '/(%|_)/', (string)$value[1], -1, PREG_SPLIT_DELIM_CAPTURE ) as $part )
                        $pattern .= $part === '%' ? '.*' : ( $part === '_' ? '.' : preg_quote( $part, '/' ) );
                    return array( '$regex' => '^' . $pattern . '$', '$options' => 'i' );
            }
        }
        return $value;
    }

    /**
     * A short call trace for the MongoDB write guards, so a refused write
     * names whoever asked for it rather than just the store method.
     */
    protected static function mongoCallerTrace()
    {
        $frames = array();
        foreach ( array_slice( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ), 1, 6 ) as $frame )
        {
            if ( !isset( $frame['function'] ) )
                continue;
            $frames[] = ( isset( $frame['class'] ) ? $frame['class'] . '::' : '' ) . $frame['function'];
        }
        return implode( ' <- ', $frames );
    }

    public static function storeObject( $obj, $fieldFilters = null )
    {
        // An object whose stored values differ from its working ones (expPersistentStoreHooks: encrypted content
        // attributes) prepares them around the write
        if ( !$obj instanceof expPersistentStoreHooks )
            return self::storeObjectRow( $obj, $fieldFilters );
        $obj->beforePersistentStore( $fieldFilters );
        try
        {
            return self::storeObjectRow( $obj, $fieldFilters );
        }
        finally
        {
            $obj->afterPersistentStore( $fieldFilters );
        }
    }

    /**
     * Writes the row of an object (storeObject() without the hooks of expPersistentStoreHooks).
     *
     * @param eZPersistentObject $obj
     * @param array|null $fieldFilters
     * @return mixed
     */
    protected static function storeObjectRow( $obj, $fieldFilters = null )
    {
        $def = $obj->definition();
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
            return self::onConnection( $db, function () use ( $obj, $fieldFilters ) {
                return self::storeObjectRow( $obj, $fieldFilters );
            } );
        $useFieldFilters = ( isset( $fieldFilters ) && is_array( $fieldFilters ) && $fieldFilters );

        $fields = $def["fields"];
        $keys = $def["keys"];
        $table = $def["name"];
        $relations = isset( $def["relations"] ) ? $def["relations"] : null;
        $insert_object = false;
        $exclude_fields = array();
        foreach ( $keys as $key )
        {
            $value = $obj->attribute( $key );
            if ( $value === null )
            {
                $insert_object = true;
                $exclude_fields[] = $key;
            }
        }

        if ( $useFieldFilters )
            $insert_object = false;

        $use_fields = array_diff( array_keys( $fields ), $exclude_fields );
        // If we filter out some of the fields we need to intersect it with $use_fields
        if ( is_array( $fieldFilters ) )
            $use_fields = array_intersect( $use_fields, $fieldFilters );
        $doNotEscapeFields = array();
        $changedValueFields = array();
        $numericDataTypes = array( 'integer', 'float', 'double' );

        foreach ( $use_fields as $field_name  )
        {
            $field_def = $fields[$field_name];
            $value = $obj->attribute( $field_name );

            if ( $value === null )
            {
                if ( ! is_array( $field_def ) )
                {
                    $exclude_fields[] = $field_name;
                }
                else
                {
                    if ( array_key_exists( 'default', $field_def ) &&
                         ( $field_def['default'] !== null ||
                          ( $field_name == 'data_int' &&
                            array_key_exists( 'required', $field_def ) &&
                            $field_def[ 'required' ] == false ) ) )
                    {
                        $obj->setAttribute( $field_name, $field_def[ 'default' ] );
                    }
                    else
                    {
                        //if ( in_array( $field_def['datatype'], $numericDataTypes )
                        $exclude_fields[] = $field_name;
                    }
                }
            }

            if ( strlen( (string) $value ) == 0 &&
                is_array( $field_def ) &&
                in_array( $field_def['datatype'], $numericDataTypes  ) &&
                array_key_exists( 'default', $field_def ) &&
                ( $field_def[ 'default' ] === null || is_numeric( $field_def[ 'default' ] ) ) )
            {
                $obj->setAttribute( $field_name, $field_def[ 'default' ] );
            }

            if ( $value !== null                                &&
                 $field_def['datatype'] === 'string'            &&
                 array_key_exists( 'max_length', $field_def )   &&
                 $field_def['max_length'] > 0 )
            {
                $obj->setAttribute( $field_name, $db->truncateString( $value, $field_def['max_length'], $field_name ) );
            }
            $bindDataTypes = array( 'text' );
            if ( $db->bindingType() != eZDBInterface::BINDING_NO &&
                 $db->countStringSize( $value ) > 2000 &&
                 is_array( $field_def ) &&
                 in_array( $field_def['datatype'], $bindDataTypes  )
                 )
            {
                $boundValue = $db->bindVariable( $value, $field_def );
//                $obj->setAttribute( $field_name, $value );
                $doNotEscapeFields[] = $field_name;
                $changedValueFields[$field_name] = $boundValue;
            }

        }
        $key_conds = array();
        foreach ( $keys as $key )
        {
            $value = $obj->attribute( $key );
            $key_conds[$key] = $value;
        }
        unset( $value );

        $important_keys = $keys;
        if ( is_array( $relations ) )
        {
//            $important_keys = array();
            foreach( $relations as $relation => $relation_data )
            {
                if ( !in_array( $relation, $keys ) )
                    $important_keys[] = $relation;
            }
        }
        if ( count( $important_keys ) == 0 && !$useFieldFilters )
        {
            $insert_object = true;
        }
        else if ( !$insert_object )
        {
            $rows = eZPersistentObject::fetchObjectList( $def, $keys, $key_conds,
                                                          array(), null, false,
                                                          null, null );
            if ( count( $rows ) == 0 )
            {
                /* If we only want to update some fields in a record
                 * and that records does not exist, then we should do nothing, only return.
                 */
                if ( $useFieldFilters )
                    return;

                $insert_object = true;
            }
        }

        // MongoDB: bypass SQL path — use native insert / upsert
        if ( $db->databaseName() === 'mongo' )
        {
            // Build a typed PHP document from the object's current attributes.
            // $fieldFilters names the only columns the caller wants written;
            // ignoring it wrote every field of the object, so a stale value
            // held in memory overwrote a column somebody else had just
            // changed. The keys stay in regardless, because the filter for the
            // upsert is built from them.
            $doc = array();
            $allFields = array_diff( array_keys( $fields ), $exclude_fields );
            if ( $useFieldFilters )
                $allFields = array_intersect( $allFields, array_merge( $fieldFilters, $keys ) );
            foreach ( $allFields as $fname )
            {
                $fdef = $fields[$fname];
                $val  = $obj->attribute( $fname );
                $dtype = is_array( $fdef ) ? $fdef['datatype'] : $fdef;
                if ( $dtype === 'integer' || $dtype === 'int' )
                    $doc[$fname] = $val === null ? null : (int) $val;
                elseif ( $dtype === 'float' || $dtype === 'double' )
                    $doc[$fname] = $val === null ? null : (float) $val;
                else
                    $doc[$fname] = $val === null ? null : (string) $val;
            }

            if ( $insert_object )
            {
                // Assign a new sequential ID if the increment_key is missing / zero
                if ( isset( $def['increment_key'] ) && is_string( $def['increment_key'] ) )
                {
                    $inc = $def['increment_key'];
                    if ( !( $obj->attribute( $inc ) > 0 ) )
                    {
                        $newID = self::mongoNextID( $db, $table, $inc );
                        $doc[$inc] = $newID;
                        $obj->setAttribute( $inc, $newID );
                    }
                }
                // A document missing its primary key cannot be found again,
                // and joins multiply a row for every copy of it. Refusing the
                // write names the caller instead of leaving the wreckage for a
                // later read to trip over.
                $autoField = method_exists( $db, 'autoIncrementField' )
                    ? $db->autoIncrementField( $table ) : false;
                foreach ( $keys as $key )
                {
                    if ( $key === $autoField )
                        continue;
                    if ( !array_key_exists( $key, $doc ) || $doc[$key] === null )
                    {
                        eZDebug::writeError(
                            "Refusing to insert into '$table' with no value for its key '$key': "
                            . self::mongoCallerTrace(), __METHOD__ );
                        return;
                    }
                }

                $db->insert( $table, $doc );
            }
            else
            {
                // Build filter from primary keys with proper types
                $filter = array();
                foreach ( $keys as $k )
                {
                    $kval  = $obj->attribute( $k );
                    $kdtype = is_array( $fields[$k] ) ? $fields[$k]['datatype'] : $fields[$k];
                    if ( $kdtype === 'integer' || $kdtype === 'int' )
                        $filter[$k] = (int) $kval;
                    elseif ( $kdtype === 'float' || $kdtype === 'double' )
                        $filter[$k] = (float) $kval;
                    else
                        $filter[$k] = (string) $kval;

                    if ( $kval === null )
                    {
                        eZDebug::writeError(
                            "Refusing to upsert into '$table' with a null key '$k', which would "
                            . 'invent a row rather than update one: ' . self::mongoCallerTrace(),
                            __METHOD__ );
                        return;
                    }
                }
                $db->upsert( $table, $filter, $doc );
            }
            // as after the SQL statement below: a sync() without a further change writes nothing
            $obj->setHasDirtyData( false );
            return;
        }

        if ( $insert_object )
        {
            // Note: When inserting we cannot hone the $fieldFilters parameters

            // SQLite numbers a serial column only when it is the table's single INTEGER PRIMARY KEY;
            // in a Platform schema the id is part of a two column key and NOT NULL, and the insert
            // must give it a value (see eZSQLite3DB::serialIDNeedsValue()). The maximum + 1 is taken
            // and used inside one transaction, which holds the write lock from its start. ClickHouse
            // makes no ids at all: its driver takes the maximum + 1 the same way (expClickHouseDB), and so do
            // the databases of the PostgreSQL wire protocol without sequences (QuestDB, Materialize, RisingWave,
            // CrateDB; expPostgreSQLWireDB).
            $serialTransaction = false;
            if ( ( $db->DatabaseName() == 'sqlite' || $db->DatabaseName() == 'clickhouse' || $db instanceof expPostgreSQLWireDB ) &&
                 isset( $def["increment_key"] ) && is_string( $def["increment_key"] ) &&
                 in_array( $def["increment_key"], $exclude_fields ) &&
                 method_exists( $db, 'serialIDNeedsValue' ) &&
                 $db->serialIDNeedsValue( $table, $def["increment_key"] ) )
            {
                $db->begin();
                $serialTransaction = true;
                $obj->setAttribute( $def["increment_key"], $db->nextSerialID( $table, $def["increment_key"] ) );
                $exclude_fields = array_values( array_diff( $exclude_fields, array( $def["increment_key"] ) ) );
            }

            $use_fields = array_diff( array_keys( $fields ), $exclude_fields );
            $use_field_names = $use_fields;
            if ( $db->useShortNames() )
            {
                $use_short_field_names = $use_field_names;
                eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $use_short_field_names );
                $field_text = implode( ', ', $use_short_field_names );
                unset( $use_short_field_names );
            }
            else
                $field_text = implode( ', ', $use_field_names );

            $use_values_hash = array();
            $escapeFields = array_diff( $use_fields, $doNotEscapeFields );

            foreach ( $escapeFields as $key )
            {
                $value = $obj->attribute( $key );
                $field_def = $fields[$key];

                if ( $field_def['datatype'] == 'float' || $field_def['datatype'] == 'double' )
                {
                    if ( $value === null )
                    {
                        $use_values_hash[$key] = 'NULL';
                    }
                    else
                    {
                        $use_values_hash[$key] = sprintf( '%F', $value );
                    }
                }
                else if ( $field_def['datatype'] == 'int' || $field_def['datatype'] == 'integer' )
                {
                    if ( $value === null )
                    {
                        $use_values_hash[$key] = 'NULL';
                    }
                    else
                    {
                        $use_values_hash[$key] = sprintf( '%d', $value );
                    }
                }
                else
                {
                    // Note: for more colherence, we might use NULL for sql strings if the php value is NULL and not an empty sring
                    //       but to keep compatibility with ez db, where most string columns are "not null default ''",
                    //       and code feeding us a php null value without meaning it, we do not.
                    $use_values_hash[$key] = "'" . $db->escapeString( $value ) . "'";
                }
            }
            foreach ( $doNotEscapeFields as $key )
            {
                $use_values_hash[$key] = $changedValueFields[$key];
            }
            $use_values = array();
            foreach ( $use_field_names as $field )
                $use_values[] = $use_values_hash[$field];
            unset( $use_values_hash );
            $value_text = implode( ", ", $use_values );

            // On SQLite REPLACE only where it can replace nothing but the row of these keys: a table
            // keyed by a part of them (ezcontentobject_attribute by id alone in a Platform schema)
            // lost the row of the published version to the copy for a new one.
            if ( $db->DatabaseName() == 'sqlite' &&
                 ( !method_exists( $db, 'insertOrReplaceIsSafe' ) || $db->insertOrReplaceIsSafe( $table, $keys ) ) )
            {
                $sql = "INSERT OR REPLACE INTO $table ($field_text) VALUES($value_text)";
            }
            else
            {
                $sql = "INSERT INTO $table ($field_text) VALUES($value_text)";
            }
            $db->query( $sql );
            if ( $serialTransaction )
                $db->commit();

            if ( isset( $def["increment_key"] ) &&
                 is_string( $def["increment_key"] ) &&
                 !( $obj->attribute( $def["increment_key"] ) > 0 ) )
            {
                $inc = $def["increment_key"];
                $id = $db->lastSerialID( $table, $inc );
                if ( $id !== false )
                    $obj->setAttribute( $inc, $id );
            }
        }
        else
        {
            $use_fields = array_diff( array_keys( $fields ), array_merge( $keys, $exclude_fields ) );
            if ( count( $use_fields ) > 0 )
            {
                // If we filter out some of the fields we need to intersect it with $use_fields
                if ( is_array( $fieldFilters ) )
                    $use_fields = array_intersect( $use_fields, $fieldFilters );
                $use_field_names = array();
                foreach ( $use_fields as $key )
                {
                    if ( $db->useShortNames() && is_array( $fields[$key] ) && array_key_exists( 'short_name', $fields[$key] ) && strlen( $fields[$key]['short_name'] ) > 0 )
                        $use_field_names[$key] = $fields[$key]['short_name'];
                    else
                        $use_field_names[$key] = $key;
                }

                $field_text = "";
                $field_text_len = 0;
                $i = 0;


                foreach ( $use_fields as $key )
                {
                    $value = $obj->attribute( $key );

                    if ( $fields[$key]['datatype'] == 'float' || $fields[$key]['datatype'] == 'double' )
                    {
                        if ( $value === null )
                            $field_text_entry = $use_field_names[$key] . '=NULL';
                        else
                            $field_text_entry = $use_field_names[$key] . "=" . sprintf( '%F', $value );
                    }
                    else if ($fields[$key]['datatype'] == 'int' || $fields[$key]['datatype'] == 'integer' )
                    {
                        if ( $value === null )
                            $field_text_entry = $use_field_names[$key] . '=NULL';
                        else
                            $field_text_entry = $use_field_names[$key] . "=" . sprintf( '%d', $value );
                    }
                    else if ( in_array( $key, $doNotEscapeFields ) )
                    {
                        $field_text_entry = $use_field_names[$key] . "=" .  $changedValueFields[$key];
                    }
                    else
                    {
                        $field_text_entry = $use_field_names[$key] . "='" . $db->escapeString( $value ) . "'";
                    }

                    $field_text_len += strlen( $field_text_entry );
                    $needNewline = false;
                    if ( $field_text_len > 60 )
                    {
                        $needNewline = true;
                        $field_text_len = 0;
                    }
                    if ( $i > 0 )
                        $field_text .= "," . ($needNewline ? "\n    " : ' ');
                    $field_text .= $field_text_entry;
                    ++$i;
                }
                // The condition names the keys as the table does: by their short names where the database uses them
                // (Oracle), as the field list above and the lookup of the row do
                $update_conds = $key_conds;
                eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $update_conds );
                $cond_text = eZPersistentObject::conditionText( $update_conds );
                $sql = "UPDATE $table SET $field_text$cond_text";
                $db->query( $sql );
            }
        }
        $obj->setHasDirtyData( false );
    }

    /**
     * Calls conditionTextByRow with an empty row and $conditions.
     *
     * @param array $conditions
     * @return string
     */
    public static function conditionText( $conditions )
    {
        return eZPersistentObject::conditionTextByRow( $conditions, null );
    }

    /**
     * Generates an SQL sentence from the conditions \a $conditions and
     * row data $row.
     *
     * If $row is empty (or null) it uses the condition data instead of row data.
     *
     * @param array $conditions
     * @param array|null $row
     * @return string
     */
    public static function conditionTextByRow( $conditions, $row )
    {
        // escaped for the connection of the class being read or written (onConnection()), else the site's database
        $db = self::$connectionDB ?: eZDB::instance();

        $where_text = "";
        if ( is_array( $conditions ) and
             count( $conditions ) > 0 )
        {
            $where_text = " WHERE  ";
            $i = 0;
            foreach ( $conditions as $id => $cond )
            {
                if ( $i > 0 )
                    $where_text .= " AND ";
                // the left side is a column name, never SQL: a condition on anything else matches no row (a dropped
                // condition would match more rows than asked for, and remove() would remove them)
                $column = is_array( $row ) ? $cond : $id;
                if ( !self::isConditionColumn( $column ) )
                {
                    eZDebug::writeError( 'Condition refused, not a column name: ' . var_export( $column, true ), __METHOD__ );
                    $where_text .= "1=0";
                    ++$i;
                    continue;
                }
                if ( is_array( $row ) )
                {
                    $where_text .= $cond . "='" . $db->escapeString( $row[$cond] ) . "'";
                }
                else
                {
                    if ( is_array( $cond ) )
                    {
                        if ( is_array( $cond[0] ) )
                        {
                            $where_text .= $id . ' IN ( ';
                            $j = 0;
                            foreach ( $cond[0] as $value )
                            {
                                if ( $j > 0 )
                                    $where_text .= ", ";
                                $where_text .= "'" . $db->escapeString( $value ) . "'";
                                ++$j;
                            }
                            $where_text .= ' ) ';
                        }
                        else if ( is_array( $cond[1] ) )
                        {
                            $range = $cond[1];
                            $where_text .= "$id BETWEEN '" . $db->escapeString( $range[0] ) . "' AND '" . $db->escapeString( $range[1] ) . "'";
                        }
                        else
                        {
                          switch ( $cond[0] )
                          {
                              case '>=':
                              case '<=':
                              case '<':
                              case '>':
                              case '=':
                              case '<>':
                              case '!=':
                              case 'like':
                                  {
                                      $where_text .= $db->escapeString( $id ) . " " . $cond[0] . " '" . $db->escapeString( $cond[1] ) . "'";
                                  } break;
                              default:
                                  {
                                      eZDebug::writeError( "Conditional operator '$cond[0]' is not supported.", __METHOD__ );
                                  } break;
                          }

                        }
                    }
                    else
                        $where_text .= $db->escapeString( $id ) . "='" . $db->escapeString( $cond ) . "'";
                }
                ++$i;
            }
        }
        return $where_text;
    }

    /**
     * Creates an SQL query out of the different parameters and returns an array with the result.
     *
     * A full example:
     * <code>
     * $filter = array( 'id', 'name' );
     * $conds = array( 'type' => 5,
     *                 'size' => array( false, array( 200, 500 ) ) );
     * $sorts = array( 'name' => 'asc' );
     * $limit = array( 'offset' => 50, 'length' => 10 );
     * eZPersistentObject::fetchObjectList( $def, $filter, $conds, $sorts, $limit, true, false, null )
     * </code>
     *
     * Counting number of elements.
     * <code>
     * $custom = array( array( 'operation' => 'count( id )',
     *                         'name' => 'count' ) );
     * // Here $field_filters is set to an empty array, that way only count is used in fields
     * $rows = eZPersistentObject::fetchObjectList( $def, array(), null, null, null, false, false, $custom );
     * return $rows[0]['count'];
     * </code>
     *
     * Counting elements per type using grouping
     * <code>
     * $custom = array( array( 'operation' => 'count( id )',
     *                         'name' => 'count' ) );
     * $group = array( 'type' );
     * $rows = eZPersistentObject::fetchObjectList( $def, array(), null, null, null, false, $group, $custom );
     * return $rows[0]['count'];
     * </code>
     *
     * Example to fetch a result with custom conditions. The following example will fetch the attributes to
     * the contentobject with id 1 and add the contentobject.name in each attribute row with the array key
     * contentobject_name.
     * <code>
     * $objectDef = eZContentObject::definition();
     * $objectAttributeDef = eZContentObjectAttribute::definition();
     *
     * $fields = array();
     * $conds = array( $objectDef['name'] . '.id' => 1 );
     * $sorts = array( $objectAttributeDef['name'] . '.sort_key_string' => 'asc' );
     *
     * $limit = null;
     * $asObject = false;
     * $group = false;
     *
     * $customFields = array( $objectAttributeDef['name'] . '.*',
     *                        array( 'operation' => $objectDef['name'] . '.name',
     *                               'name' => 'contentobject_name' ) );
     *
     * $customTables = array( $objectDef['name'] );
     *
     * $languageCode = 'eng-GB';
     * $customConds = ' AND ' . $objectDef['name'] . '.current_version=' . $objectAttributeDef['name'] . '.version' .
     *                ' AND ' . $objectDef['name'] . '.id=' . $objectAttributeDef['name'] . '.contentobject_id' .
     *                ' AND ' . $objectAttributeDef['name'] . '.language_code=\'' . $languageCode . '\'';
     *
     * $rows = eZPersistentObject::fetchObjectList( $objectAttributeDef, $fields, $conds, $sorts, $limit, $asObject,
     *                                              $group, $customFields, $customTables, $customConds );
     * </code>
     *
     * @param array $def                    A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param array|null $field_filters     If defined determines the fields which are extracted (array of field names), if not all fields are fetched
     * @param array|null $conds             null for no special condition or an associative array of fields to filter on.
     *                                      Syntax is FIELD => CONDITION
     *                                      CONDITION can be one of:
     *                                      - Scalar value: Creates a condition where FIELD must match the value, e.g
     *                                      <code>array( 'id' => 5 )</code> generates <code>SQL id = 5</code>
     *                                      - Array with two scalar values: The first value is the match operator, the second is the scalar value
     *                                      <code>array( 'priority' => array( '>', 5 ) )</code> generates SQL <code>priority > 5</code>
     *                                      - Array with range: The first value is <code>false</code>, the second value is an array with start and stop of range in array
     *                                      <code>array( 'type' => array( false, array( 1, 5 ) ) )</code> generates SQL <code>type BETWEEN 1 AND 5</code>
     *                                      - Array with multiple elements: The first value is the field identifier, the second is an array with scalar values
     *                                       <code>array( 'id' => array( array( 1, 5, 7 ) ) )</code> generates SQL <code>id IN ( 1, 5, 7 )</code>
     * @param array|null|bool $sorts        An associative array of sorting conditions, if set to false ignores settings in $def, if set to null uses settingss in $def.
     *                                      Syntax is FIELD => DIRECTION.
     *                                      DIRECTION must either be 'asc' for ascending or 'desc' for descending.
     * @param array|null $limit             An associative array with limitiations, can contain
     *                                      - 'offset': Numerical value defining the start offset for the fetch
     *                                      - 'length': Numerical value defining the max number of items to return
     * @param bool $asObject                If true then it will return an array with objects, objects are created from class defined in $def.
     *                                      If falseit will just return the rows fetch from database.
     * @param array|null|bool $grouping     An array of fields to group by or null to use grouping in defintion $def.
     * @param null $custom_fields           Array of FIELD elements to add to SQL, can be used to perform custom fetches, e.g counts.
     *                                      FIELD is an associative array containing:
     *                                      - 'operation': A text field which is included in the field list
     *                                      - 'name': If present it adds <code>AS name</code> to the operation.
     * @param array|null $custom_tables     Array of additional tables
     * @param string|null $custom_conds     String with sql conditions for 'WHERE' clause.
     * @return eZPersistentObject[]|array|null                   An array of objects or rows, null on error
     */
    public static function fetchObjectList( $def,
                              $field_filters = null,
                              $conds = [],
                              $sorts = null,
                              $limit = null,
                              $asObject = true,
                              $grouping = false,
                              $custom_fields = null,
                              $custom_tables = null,
                              $custom_conds = null )
    {
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
            return self::onConnection( $db, function () use ( $def, $field_filters, $conds, $sorts, $limit, $asObject, $grouping, $custom_fields, $custom_tables, $custom_conds ) {
                return self::fetchObjectList( $def, $field_filters, $conds, $sorts, $limit, $asObject, $grouping, $custom_fields, $custom_tables, $custom_conds );
            } );
        $fields = $def["fields"];
        $tables = $def["name"];
        $class_name = $def["class_name"];

        // if ( is_null( $conds ) )
        // {
        //     $conds = array();
        //     debug_print_backtrace();
        //     die('final');
        // }
        //var_dump($conds); die();
    //     echo "<pre>";
    //     debug_print_backtrace();
    //   echo "</pre>";
    //   die('final');

        // On MongoDB a fetch with tables or conditions of its own (SQL text) takes the SQL path, which the adapter
        // answers with its SQL fallback: the pipeline below knows neither, and used to return every row of the
        // class's table instead (Setup > Unactivated users listed enabled accounts).
        $mongoNeedsSQL = $db->databaseName() === 'mongo'
            && ( ( is_array( $custom_tables ) && count( $custom_tables ) > 0 ) || ( is_string( $custom_conds ) && trim( $custom_conds ) !== '' ) );
        if ( $db->databaseName() !== 'mongo' || $mongoNeedsSQL )
        {
            if ( is_array( $custom_tables ) )
            {
                foreach( $custom_tables as $custom_table )
                    $tables .= ', ' . $db->escapeString( $custom_table );
            }
            eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $conds );
            if ( is_array( $field_filters ) )
                $field_array = array_unique( array_intersect(
                                                $field_filters, array_keys( $fields ) ) );
            else
                $field_array = array_keys( $fields );
            if ( $custom_fields !== null and is_array( $custom_fields ) )
            {
                foreach( $custom_fields as $custom_field )
                {
                    if ( is_array( $custom_field ) )
                    {
                        $custom_text = $custom_field["operation"];
                        if ( isset( $custom_field["name"] ) )
                        {
                            $field_name = $custom_field["name"];
                            // the operation is SQL by design (code only); its name is a plain alias
                            if ( !self::isPlainIdentifier( $field_name ) || strpos( $field_name, '.' ) !== false )
                            {
                                eZDebug::writeError( 'Custom field refused, its name is not an identifier: ' . var_export( $field_name, true ), __METHOD__ );
                                continue;
                            }
                            $custom_text .= " AS $field_name";
                        }
                    }
                    else
                    {
                        $custom_text = $custom_field;
                    }
                    $field_array[] = $custom_text;
                }
            }
            eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $field_array );
            $field_text = '';
            $i = 0;
            foreach ( $field_array as $field_item )
            {
                if ( ( $i % 7 ) == 0 and
                    $i > 0 )
                    $field_text .= ",       ";
                else if ( $i > 0 )
                    $field_text .= ', ';
                $field_text .= $field_item;
                ++$i;
            }

            $where_text = eZPersistentObject::conditionText( $conds );
            if ( $custom_conds )
                $where_text .= $custom_conds;

            $sort_text = "";
            if ( $sorts !== false and ( isset( $def["sort"] ) or is_array( $sorts ) ) )
            {
                $sort_list = array();
                if ( is_array( $sorts ) )
                {
                    $sort_list = $sorts;
                }
                else if ( isset( $def['sort'] ) )
                {
                    $sort_list = $def["sort"];
                }
                eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $sort_list );
                // only fields and plain column names, never SQL text (sortText())
                if ( is_array( $sort_list ) && count( $sort_list ) > 0 )
                {
                    $sort_text = eZPersistentObject::sortText( $sort_list, $fields );
                }
            }

            $grouping_text = "";
            if ( isset( $def["grouping"] ) or ( is_array( $grouping ) and count( $grouping ) > 0 ) )
            {
                $grouping_list = isset( $def["grouping"] ) ? $def["grouping"] : array();
                if ( is_array( $grouping ) )
                    $grouping_list = $grouping;
                eZPersistentObject::replaceFieldsWithShortNames( $db, $fields, $grouping_list );
                // only fields and plain column names, never SQL text (groupingText())
                if ( is_array( $grouping_list ) && count( $grouping_list ) > 0 )
                {
                    $grouping_text = eZPersistentObject::groupingText( $grouping_list, $fields );
                }
            }

            $db_params = array();
            if ( is_array( $limit ) )
            {
                if ( isset( $limit["offset"] ) )
                {
                    $db_params["offset"] = $limit["offset"];
                }
                if ( isset( $limit['limit'] ) )
                {
                    $db_params["limit"] = $limit["limit"];
                }
                else if ( isset( $limit['length'] ) )
                {
                    $db_params["limit"] = $limit["length"];
                }
            }

            $sqlText = "SELECT $field_text
                        FROM   $tables" .
                        $where_text .
                        $grouping_text .
                        $sort_text;
            $rows = $db->arrayQuery( $sqlText,
                                    $db_params );
        }
        // begin 7x mongodb prototype here!
        elseif ( $db->databaseName() == 'mongo' )
        {
            $pipeline = [];

            // Match stage
            $mongoFilter = [];
            $mongoExpressions = [];
            if ( !empty( $conds ) && is_array( $conds ) )
            {
                foreach ( $conds as $field => $value )
                {
                    // 'LOWER( login )' => 'admin' (eZUser::fetchByName(), fetchByEmail()): the field name would
                    // be taken literally and match nothing; the text function runs in the server instead
                    if ( !is_array( $value ) && is_string( $field )
                         && preg_match( '/^\s*(LOWER|UPPER)\s*\(\s*([A-Za-z_][A-Za-z0-9_]*)\s*\)\s*$/i', $field, $function ) )
                    {
                        $mongoExpressions[] = [ '$eq' => [ [ strtoupper( $function[1] ) === 'LOWER' ? '$toLower' : '$toUpper' => '$' . $function[2] ],
                                                           (string)$value ] ];
                        continue;
                    }
                    // Cast values to the correct type based on the field definition
                    $dtype = isset( $fields[$field] )
                        ? ( is_array( $fields[$field] ) ? ( isset( $fields[$field]['datatype'] ) ? $fields[$field]['datatype'] : null ) : $fields[$field] )
                        : null;
                    if ( is_array( $value ) )
                        $mongoFilter[$field] = self::mongoCondition( $value, $dtype );
                    else
                        $mongoFilter[$field] = self::mongoValue( $value, $dtype );
                }
            }
            if ( $mongoExpressions )
                $mongoFilter['$expr'] = count( $mongoExpressions ) === 1 ? $mongoExpressions[0] : [ '$and' => $mongoExpressions ];
            if ( !empty( $mongoFilter ) )
                $pipeline[] = [ '$match' => $mongoFilter ];

            // Sort stage
            if ( $sorts !== false && ( isset( $def['sort'] ) || is_array( $sorts ) ) )
            {
                $sortList = is_array( $sorts ) ? $sorts : ( isset( $def['sort'] ) ? $def['sort'] : [] );
                if ( !empty( $sortList ) )
                {
                    $sortStage = [];
                    foreach ( $sortList as $sField => $sDir )
                    {
                        // As the SQL path above, with its loose comparison: "desc" (and true, which equals any
                        // string) sorts descending, false and "asc" ascending. Reading false as descending listed
                        // the order statuses backwards.
                        if ( !self::isPlainIdentifier( $sField, $fields ) )
                        {
                            eZDebug::writeError( 'Sort key refused, not a column name: ' . var_export( $sField, true ), __METHOD__ );
                            continue;
                        }
                        $sortStage[$sField] = ( is_string( $sDir ) ? strtolower( $sDir ) : $sDir ) == "desc" ? -1 : 1;
                    }
                    if ( !empty( $sortStage ) )
                        $pipeline[] = [ '$sort' => $sortStage ];
                }
            }

            // Offset / limit stage
            if ( is_array( $limit ) )
            {
                $mongoOffset = isset( $limit['offset'] ) ? (int)$limit['offset'] : 0;
                $mongoLimit  = isset( $limit['limit'] )  ? (int)$limit['limit']
                             : ( isset( $limit['length'] ) ? (int)$limit['length'] : 0 );
                if ( $mongoOffset > 0 )
                    $pipeline[] = [ '$skip' => $mongoOffset ];
                if ( $mongoLimit > 0 )
                    $pipeline[] = [ '$limit' => $mongoLimit ];
            }

            // Handle $custom_fields — detect count(*) / COUNT(*) aggregations
            $isCountQuery   = false;
            $countFieldName = 'count';
            if ( is_array( $custom_fields ) )
            {
                foreach ( $custom_fields as $cf )
                {
                    if ( is_array( $cf ) && isset( $cf['operation'] ) &&
                         preg_match( '/^\s*count\s*\(\s*[\*\w]+\s*\)\s*$/i', $cf['operation'] ) )
                    {
                        $isCountQuery   = true;
                        $countFieldName = $cf['name'] ?? 'count';
                        break;
                    }
                }
            }

            // Field projection / count stage
            if ( $isCountQuery )
            {
                // $count returns a single document { fieldName: N }
                $pipeline[] = [ '$count' => $countFieldName ];
            }
            elseif ( is_array( $field_filters ) && count( $field_filters ) > 0 )
            {
                $proj = [ '_id' => 0 ];
                foreach ( $field_filters as $f )
                    $proj[$f] = 1;
                $pipeline[] = [ '$project' => $proj ];
            }
            else
            {
                $pipeline[] = [ '$project' => [ '_id' => 0 ] ];
            }

            if ( empty( $pipeline ) )
                $rows = $db->find( $tables, [] );
            else
                $rows = $db->aggregate( $tables, $pipeline );

            // MongoDB $count returns [] when count is 0; normalize to [{fieldName => 0}]
            if ( $isCountQuery && is_array( $rows ) && empty( $rows ) )
                $rows = [ [ $countFieldName => 0 ] ];

            if ( $rows === false )
                $rows = [];
        }
        else
        {
            $rows = [];
        }

        // Indicate that a DB error occured.
        if ( $rows === false )
            return null;

            $objectList = eZPersistentObject::handleRows( $rows, $class_name, $asObject );
        return $objectList;
    }

    /**
     * Creates PHP objects out of the database rows $rows.
     *
     * Each object is created from class \$ class_name and is passed
     * as a row array as parameter.
     *
     * @param array $rows
     * @param string $class_name
     * @param bool $asObject If true then objects will be created, if not it just returns $rows as it is.
     * @return eZPersistentObject[]|array
     */
    public static function handleRows( $rows, $class_name, $asObject )
    {
        $objectDefinition = $class_name::definition();

        if ( is_array( $rows ) )
        {
            $db = self::$connectionDB ?: self::dbFor( $objectDefinition );
            foreach( $rows as &$row )
            {
                self::replaceFieldsWithLongNames( $db, $objectDefinition['fields'], $row );
            }
            unset( $row );
        }

        if ( $asObject )
        {
            // var_dump($rows);
            $objects = array();
            if ( is_array( $rows ) )
            {
                foreach ( $rows as $row )
                {
                    $objects[] = new $class_name( is_array( $row ) ? $row : $row->getArrayCopy() );
                }
            }

            return $objects;
        }
        else
            return $rows;
    }

    /**
     * Sets row id $id2 to have the placement of row id $id1.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param string $table
     * @param array $keys
     * @param int $order_id
     * @param array $rows
     * @param int $id1
     * @param int $id2
     * @return string
     */
    public static function swapRow( $table, $keys, $order_id, $rows, $id1, $id2 )
    {
        $db = self::$connectionDB ?: eZDB::instance();
        $text = $order_id . "='" . $db->escapeString( $rows[$id1][$order_id] ) . "' WHERE ";
        $i = 0;
        foreach ( $keys as $key )
        {
            if ( $i > 0 )
                $text .= " AND ";
            $text .= $key . "='" . $db->escapeString( $rows[$id2][$key] ) . "'";
            ++$i;
        }
        return "UPDATE $table SET $text";
    }

    /**
     * Returns an order value which can be used for new items in table,
     * for instance placement.
     *
     * Uses $def, $orderField and $conditions to figure out the currently maximum
     * order value and returns one that is larger.
     *
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param string $orderField
     * @param array $conditions
     * @return int
     */
    public static function newObjectOrder( $def, $orderField, $conditions )
    {
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
            return self::onConnection( $db, function () use ( $def, $orderField, $conditions ) {
                return self::newObjectOrder( $def, $orderField, $conditions );
            } );
        $table = $def["name"];
        $keys = $def["keys"];
        if ( !self::isPlainIdentifier( $orderField, $def['fields'] ) )
        {
            eZDebug::writeError( 'Order field refused, not a column name: ' . var_export( $orderField, true ), __METHOD__ );
            return 1;
        }

        if ( $db->databaseName() === 'mongo' )
        {
            $mongoFilter = [];
            foreach ( $conditions as $field => $value )
                $mongoFilter[$field] = is_numeric( $value ) ? (int)$value : $value;
            $rows = $db->aggregate( $table, [
                [ '$match'  => $mongoFilter ],
                [ '$group'  => [ '_id' => null, 'maxVal' => [ '$max' => '$' . $orderField ] ] ],
            ] );
            if ( !empty( $rows ) && isset( $rows[0]['maxVal'] ) )
                return (int)$rows[0]['maxVal'] + 1;
            return 1;
        }

        // Columns by their short names where the database uses them (Oracle), as in fetchObjectList()
        eZPersistentObject::replaceFieldsWithShortNames( $db, $def['fields'], $conditions );
        $orderColumn = eZPersistentObject::getShortAttributeName( $db, $def, $orderField );
        $cond_text = eZPersistentObject::conditionText( $conditions );
        $rows = $db->arrayQuery( "SELECT MAX($orderColumn) AS $orderColumn FROM $table $cond_text" );
        if ( count( $rows ) > 0 and isset( $rows[0][$orderColumn] ) )
            return (int)$rows[0][$orderColumn] + 1;
        else
            return 1;
    }

    /**
     * Moves a row in a database table.
     *
     * Uses $orderField to determine the order of objects in a table, usually this
     * is a placement of some kind. It uses this order field to figure out how move
     * the row, the row is either swapped with another row which is either above or
     * below according to whether $down is true or false, or it is swapped
     * with the first item or the last item depending on whether this row
     * is first or last.
     * Uses $conditions to figure out unique rows.
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param array $orderField Associative array with one element, the key is the order id and values is order value.
     * @param array $conditions
     * @param bool $down
     * @return void
     */
    public static function reorderObject( $def, $orderField, $conditions, $down = true )
    {
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
        {
            self::onConnection( $db, function () use ( $def, $orderField, $conditions, $down ) {
                self::reorderObject( $def, $orderField, $conditions, $down );
            } );
            return;
        }
        $table = $def["name"];
        $keys = $def["keys"];

        reset( $orderField );
        $order_id = key( $orderField );
        $order_val = $orderField[$order_id];
        if ( !self::isPlainIdentifier( $order_id, $def['fields'] ) )
        {
            eZDebug::writeError( 'Order field refused, not a column name: ' . var_export( $order_id, true ), __METHOD__ );
            return;
        }
        if ( $down )
        {
            $order_operator = ">=";
            $order_type = "asc";
            $order_add = -1;
        }
        else
        {
            $order_operator = "<=";
            $order_type = "desc";
            $order_add = 1;
        }
        $fields = array_merge( $keys, array( $order_id ) );
        $rows = eZPersistentObject::fetchObjectList( $def,
                                                      $fields,
                                                      array_merge( $conditions,
                                                                   array( $order_id => array( $order_operator,
                                                                                              $order_val ) ) ),
                                                      array( $order_id => $order_type ),
                                                      array( "length" => 2 ),
                                                      false );
        // The rows come back with the long names; the UPDATEs below name the columns as the table does, by their
        // short names where the database uses them (Oracle)
        $columnKeys = $keys;
        $columnRows = $rows;
        if ( $db->useShortNames() && is_array( $columnRows ) )
        {
            eZPersistentObject::replaceFieldsWithShortNames( $db, $def['fields'], $columnKeys );
            foreach ( $columnRows as &$columnRow )
            {
                eZPersistentObject::replaceFieldsWithShortNames( $db, $def['fields'], $columnRow );
            }
            unset( $columnRow );
        }
        $orderColumn = eZPersistentObject::getShortAttributeName( $db, $def, $order_id );
        if ( count( $rows ) == 2 )
        {
            $swapSQL1 = eZPersistentObject::swapRow( $table, $columnKeys, $orderColumn, $columnRows, 1, 0 );
            $swapSQL2 = eZPersistentObject::swapRow( $table, $columnKeys, $orderColumn, $columnRows, 0, 1 );
            $db->begin();
            try
            {
                try
                {
                    $db->query( $swapSQL1 );
                    $db->query( $swapSQL2 );
                }
                catch ( Throwable $e )
                {
                    // nothing of a transaction that failed half way is committed by a later commit()
                    if ( $db->transactionCounter() > 0 )
                        $db->rollback();
                    throw $e;
                }
            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
        }
        else
        {
            $tmp = eZPersistentObject::fetchObjectList( $def,
                                                         $fields,
                                                         $conditions,
                                                         array( $order_id => $order_type ),
                                                         array( "length" => 1 ),
                                                         false );
            $where_text = eZPersistentObject::conditionTextByRow( $columnKeys, $columnRows[0] );
            $db->query( "UPDATE $table SET $orderColumn='" . ( $tmp[0][$order_id] + $order_add ) .
                        "'$where_text"  );
        }
    }

    /**
     * Returns the definition for the object, the default implementation
     * is to return an empty array. It's upto each inheriting class
     * to return a proper definition array.
     *
     * The definition array is an associative array consists of these keys:
     * - fields:    an associative array of fields which defines which database
     *              field (the key) is to fetched and how they map to object
     *              member variables (the value).
     * - keys:      an array of fields which is used for uniquely identifying
     *              the object in the table.
     * - function_attributes:   an associative array of attributes which maps
     *                          to member functions, used for fetching
     *                          data with functions.
     *
     * - set_functions: an associative array of attributes which maps to member
     *                  functions, used for setting data with functions.
     * - increment_key: the field which is incremented on table inserts.
     * - class_name:    the classname which is used for instantiating new objecs
     *                  when fetching from the database.
     * - sort:  an associative array which defines the default sorting of lists,
     *          the key is the table field while the value is the sorting method
     *          which is either 'asc' or 'desc'.
     * - name:  the name of the database table
     *
     * Example:
     * <code>
     * public static function definition()
     * {
     *     return array(    "fields" => array( "id" => "ID",
     *                                         "version" => "Version",
     *                                         "name" => "Name" ),
     *                      "keys" => array( "id", "version" ),
     *                      "function_attributes" => array( "current" => "currentVersion",
     *                                                      "class_name" => "className" ),
     *                      "increment_key" => "id",
     *                      "class_name" => "eZContentClass",
     *                      "sort" => array( "id" => "asc" ),
     *                      "name" => "ezcontentclass" );
     * }
     * </code>
     *
     * @return array
     */
    public static function definition()
    {
        return array();
    }

    /**
     * The database a definition reads and writes: the named connection it declares ('connection' => '<identifier>',
     * or datatable.ini [ClassSettings] Connection[<class>]), else the site's database (doc/eng-us/features/6.0/data-tables.md,
     * "Persistent classes on a connection"). The site's path costs two isset() calls and one lookup.
     *
     * @param array $def
     * @return eZDBInterface
     */
    public static function dbFor( $def )
    {
        if ( is_array( $def ) && class_exists( 'expDataConnections' )
             && ( !empty( $def['connection'] ) || ( isset( $def['class_name'] ) && expDataConnections::classHasConnection( (string)$def['class_name'] ) ) ) )
            return expDataConnections::dbFor( $def );
        return eZDB::instance();
    }

    /**
     * Whether a call must run on another connection than the one in use: a class on its own connection, or a class of
     * the site's database read while another connection's class is being read (a function attribute, a relation).
     *
     * @param eZDBInterface $db
     * @return bool
     */
    protected static function needsConnectionSwitch( $db )
    {
        return $db !== self::$connectionDB && ( self::$connectionDB !== null || $db !== eZDB::instance() );
    }

    /**
     * Runs a call with $db as the connection in use: conditionText(), escapeArray(), swapRow() and handleRows() escape
     * and map for it, not for the site's database (MySQL and SQLite escape a quote differently).
     *
     * @param eZDBInterface $db
     * @param callable $call
     * @return mixed what the call returns
     */
    protected static function onConnection( $db, $call )
    {
        $previous = self::$connectionDB;
        self::$connectionDB = $db;
        try
        {
            return $call();
        }
        finally
        {
            self::$connectionDB = $previous;
        }
    }

    /**
     * Escapes strings in an array with the help of {@link eZDBInterface::escapeString()}
     *
     * @param array $array
     * @return array
     */
    public static function escapeArray( $array )
    {
        $db = self::$connectionDB ?: eZDB::instance();
        $out = array();
        foreach( $array as $key => $value )
        {
            if ( is_array( $value ) )
            {
                $tmp = array();
                foreach( $value as $valueItem )
                {
                    $tmp[] = $db->escapeString( $valueItem );
                }
                $out[$key] = $tmp;
                unset( $tmp );
            }
            else
                $out[$key] = $db->escapeString( $value );
        }
        return $out;
    }

    /**
     * Updates rows matching the given parameters
     *
     * Note: Transaction unsafe. If you call several transaction unsafe methods
     * you must enclose the calls within a db transaction; thus within db->begin
     * and db->commit.
     *
     * @param array $parameters
     * @return void
     */
    public static function updateObjectList( $parameters )
    {
        $def = $parameters['definition'];
        $db = self::dbFor( $def );
        if ( self::needsConnectionSwitch( $db ) )
        {
            self::onConnection( $db, function () use ( $parameters ) {
                self::updateObjectList( $parameters );
            } );
            return;
        }
        $table = $def['name'];
        $fields = $def['fields'];
        $keys = $def['keys'];

        $updateFields = $parameters['update_fields'];
        $conditions = $parameters['conditions'];

        $query = "UPDATE $table SET ";
        $i = 0;
        $valueBound = false;

        foreach( $updateFields as $field => $value )
        {
            $fieldDef = $fields[ $field ];
            // The column by its short name where the database uses them (Oracle), as in fetchObjectList()
            $column = eZPersistentObject::getShortAttributeName( $db, $def, $field );
            $numericDataTypes = array( 'integer', 'float', 'double' );
            if ( strlen( $value ) == 0 &&
                 is_array( $fieldDef ) &&
                 in_array( $fieldDef['datatype'], $numericDataTypes  ) &&
                 array_key_exists( 'default', $fieldDef ) &&
                 $fieldDef[ 'default' ] !== null )
            {
                $value = $fieldDef[ 'default' ];
            }

            $bindDataTypes = array( 'text' );
            if ( $db->bindingType() != eZDBInterface::BINDING_NO &&
                 $db->countStringSize( $value ) > 2000 &&
                 is_array( $fieldDef ) &&
                 in_array( $fieldDef['datatype'], $bindDataTypes  )
                 )
            {
                $value = $db->bindVariable( $value, $fieldDef );
                $valueBound = true;
            }
            else
                $valueBound = false;

            if ( $i > 0 )
                $query .= ', ';
            if ( $valueBound )
                $query .= $column . "=" . $value;
            else
                $query .= $column . "='" . $db->escapeString( $value ) . "'";
            ++$i;
        }
        $query .= ' WHERE ';
        $i = 0;
        foreach( $conditions as $conditionKey => $condition )
        {
            $conditionColumn = eZPersistentObject::getShortAttributeName( $db, $def, $conditionKey );
            if ( $i > 0 )
                $query .= ' AND ';
            if ( is_array( $condition ) )
            {
                $query .= $conditionColumn . ' IN (';
                $j = 0;
                foreach( $condition as $conditionValue )
                {
                    if ( $j > 0 )
                        $query .= ', ';
                    $query .= "'" . $db->escapeString( $conditionValue ) . "'";
                    ++$j;
                }
                $query .= ')';
            }
            else
                $query .= $conditionColumn . "='" . $db->escapeString( $condition ) . "'";
            ++$i;
        }
        $db->query( $query );
    }

    /**
     * Returns the attributes for this object, taken from the definition fields
     * and function attributes.
     *
     * @see eZPersistentObject::definition()
     *
     * @return array
     */
    public function attributes()
    {
        $def = $this->definition();
        $attrs = array_keys( $def["fields"] );
        if ( isset( $def["function_attributes"] ) )
            $attrs = array_unique( array_merge( $attrs, array_keys( $def["function_attributes"] ) ) );
        if ( isset( $def["functions"] ) )
            $attrs = array_unique( array_merge( $attrs, array_keys( $def["functions"] ) ) );
        return $attrs;
    }

    /**
     * Checks if $attr is part of the definition fields or function attributes.
     *
     * @param string $attr
     * @return bool
     */
    public function hasAttribute( $attr )
    {
        $def = $this->definition();
        $has_attr = isset( $def["fields"][$attr] );
        if ( !$has_attr and isset( $def["function_attributes"] ) )
            $has_attr = isset( $def["function_attributes"][$attr] );
        if ( !$has_attr and isset( $def["functions"] ) )
            $has_attr = isset( $def["functions"][$attr] );
        return $has_attr;
    }

    /**
     * Returns the attribute data for $attr, this is either returned from the
     * member variables or a member function depending on whether the definition
     * field or function attributes matched.
     *
     * @param string $attr
     * @param bool $noFunction
     * @return mixed
     */
    public function attribute( $attr, $noFunction = false )
    {
        $def = $this->definition();
        $attrFunctions = isset( $def["function_attributes"] ) ? $def["function_attributes"] : null;
        if ( $noFunction === false && isset( $attrFunctions[$attr] ) )
        {
            $functionName = $attrFunctions[$attr];
            if ( method_exists( $this, $functionName ) )
            {
                return $this->$functionName();
            }

            eZDebug::writeError( 'Could not find function : "' . get_class( $this ) . '::' . $functionName . '()".', __METHOD__ );
            return null;
        }

        $fields = $def["fields"];
        if ( isset( $fields[$attr] ) )
        {
            $attrName = $fields[$attr];
            if ( isset( $attrName['name'] ) )
            {
                $attrName = $attrName['name'];
            }
            return $this->$attrName;
        }

        if ( isset( $def["functions"][$attr] ) )
        {
            return $this->{$def["functions"][$attr]}();
        }

        eZDebug::writeError( "Attribute '$attr' does not exist", $def['class_name'] . '::attribute' );
        return null;
    }

    /**
     * Sets the attribute $attr to the value $val.
     *
     * The attribute must be present in the objects definition fields or set functions.
     *
     * @param string $attr
     * @param mixed $val
     * @return void
     */
    public function setAttribute( $attr, $val )
    {
        $def = $this->definition();
        $fields = $def["fields"];
        $functions = isset( $def["set_functions"] ) ? $def["set_functions"] : null;
        if ( isset( $fields[$attr] ) )
        {
            $attrName = $fields[$attr];
            if ( is_array( $attrName ) )
            {
                $attrName = $attrName['name'];
            }

            $oldValue = null;
            if ( isset( $this->$attrName ) )
                $oldValue = $this->$attrName;
            $this->$attrName = $val;
            if ( $oldValue === null ||
                 $oldValue !== $val )
                $this->setHasDirtyData( true );
        }
        else if ( isset( $functions[$attr] ) )
        {
            $functionName = $functions[$attr];
            $oldValue = $this->$functionName( $val );
            if ( $oldValue === null or $oldValue !== $val )
                $this->setHasDirtyData( true );
        }
        else
        {
            eZDebug::writeError( "Undefined attribute '$attr', cannot set",
                                 $def['class_name'] );
        }
    }

    /**
     * Returns true if the data is considered dirty and needs to be stored.
     *
     * @return bool
     */
    public function hasDirtyData()
    {
        return $this->PersistentDataDirty;
    }

    /**
     * Sets whether the object has dirty data or not.
     *
     * @param bool $hasDirtyData
     * @return void
     */
    public function setHasDirtyData( $hasDirtyData )
    {
        $this->PersistentDataDirty = $hasDirtyData;
    }

    /**
     * Returns the short attribute name (alias) if it's defined, given attribute name otherwise
     *
     * @param eZDBInterface $db
     * @param array $def A definition array of all fields, table name and sorting (see {@link eZPersistentObject::definition()} for more info)
     * @param string $attrName
     * @return string
     */
    public static function getShortAttributeName( $db, $def, $attrName )
    {
        $fields = $def['fields'];

        if ( $db->useShortNames() && isset( $fields[$attrName] ) && is_array( $fields[$attrName] ) && array_key_exists( 'short_name', $fields[$attrName] ) && $fields[$attrName]['short_name'] )
            return $fields[$attrName]['short_name'];

        return $attrName;
    }

    public $ID;
    public $ContentObjectID;
    public $SectionID;
    public $OwnerID;
    public $ClassID;
    public $Published;
    public $Modified;
    public $CurrentVersion;
    public $Status;
    public $RemoteID;
    public $LanguageMask;
    public $InitialLanguageID;
    public $NodeID;
    public $ParentNodeID;
    public $MainNodeID;
    public $ContentObjectVersion;
    public $ContentObjectIsPublished;
    public $Depth;
    public $SortField;
    public $SortOrder;
    public $Priority;
    public $ModifiedSubNode;
    public $PathString;
    public $PathIdentificationString;
    public $IsHidden;
    public $IsInvisible;
    public $UserID;
    public $Name;
    public $Locale;
    public $Identifier;
    public $NavigationPartIdentifier;
    public $SerializedDescriptionList;
    public $URLAliasName;
    public $AlwaysAvailable;
    public $CanTranslate;
    public $DataInt1;
    public $DataInt2;
    public $DataInt3;
    public $DataInt4;
    public $DataFloat1;
    public $DataFloat2;
    public $DataFloat3;
    public $DataFloat4;
    public $DataText1;
    public $DataText2;
    public $DataText3;
    public $DataText4;
    public $DataText5;
    public $SerializedDataText;
    public $Category;
    public $PolicyID;
    public $Values;
    public $Created;
    public $CurrencyCode;
    public $ProductCollectionID;
    public $ItemCount;
    public $Price;
    public $IsVATIncluded;
    public $VATValue;
    public $DiscountValue;
    public $Email;
    public $IsTemporary;
    public $IsArchived;
    public $IsActive;
    public $OrderID;
    public $ModifierID;
    public $Code;
    public $Symbol;
    public $AutoRateValue;
    public $CustomRateValue;
    public $RateFactor;
    public $Main;
    public $MementoKey;
    public $MainKey;
    public $WorkflowEventPos;
    public $LanguageID;
    public $ContentObjectStateGroupID;
}

?>
