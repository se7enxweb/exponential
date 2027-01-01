<?php

class eZSQLiteSchema extends eZDBSchemaInterface
{
    function __construct( $params )
    {
        parent::__construct( $params );
    }

    /*!
     \reimp
    */
    function schema( $params = array() )
    {
        $params = array_merge( array( 'meta_data' => false,
                                      'format' => 'generic' ),
                               $params );
        $schema = array();

        if ( $this->Schema === false )
        {
            $tableArray = $this->DBInstance->arrayQuery( "SELECT name FROM sqlite_master WHERE type='table'" );
            $virtualTables = $this->virtualTableNames();

            foreach( $tableArray as $tableNameArray )
            {
                $table_name = current( $tableNameArray );
                
                // Skip SQLite system tables (sqlite_sequence, sqlite_stat1, etc.)
                // These are automatically managed by SQLite and should not be included in schema comparisons
                if ( strpos( $table_name, 'sqlite_' ) === 0 )
                {
                    continue;
                }

                // A virtual table (the FTS5 full text index of the audit log) and the shadow
                // tables SQLite keeps for it are no part of the schema a .dba file declares.
                if ( isset( $virtualTables[$table_name] ) || $this->isVirtualShadowTable( $table_name, $virtualTables ) )
                {
                    continue;
                }
                
                if ( !isset( $params['table_include'] ) or
                     ( is_array( $params['table_include'] ) and
                       in_array( $table_name, $params['table_include'] ) ) )
                {
                    $schema_table['name'] = $table_name;
                    $schema_table['fields'] = $this->fetchTableFields( $table_name, $params );
                    $schema_table['indexes'] = $this->fetchTableIndexes( $table_name, $params );

                    $schema[$table_name] = $schema_table;
                }
            }
            $this->transformSchema( $schema, $params['format'] == 'local' );
            ksort( $schema );
            $this->Schema = $schema;
        }
        else
        {
            $this->transformSchema( $this->Schema, $params['format'] == 'local' );
            $schema = $this->Schema;
        }
        return $schema;
    }

    /**
     * The virtual tables of the database (CREATE VIRTUAL TABLE), by name.
     *
     * @return array<string,true>
     */
    private function virtualTableNames()
    {
        $names = array();
        $rows = $this->DBInstance->arrayQuery( "SELECT name FROM sqlite_master WHERE type='table' AND sql LIKE 'CREATE VIRTUAL TABLE%'" );
        foreach ( (array)$rows as $row )
            $names[current( $row )] = true;
        return $names;
    }

    /** Whether the table is one of the shadow tables SQLite keeps for a virtual table (FTS5: _config, _data, _docsize, _idx, _content). */
    private function isVirtualShadowTable( $table, array $virtualTables )
    {
        foreach ( $virtualTables as $virtual => $unused )
        {
            if ( strpos( $table, $virtual . '_' ) === 0 &&
                 in_array( substr( $table, strlen( $virtual ) + 1 ), array( 'config', 'data', 'docsize', 'idx', 'content' ), true ) )
                return true;
        }
        return false;
    }

    /*!
     \private

     \param table name
     */
    private function fetchTableFields( $table, $params )
    {
        $fields = array();

        $resultArray = $this->DBInstance->arrayQuery( "PRAGMA table_info($table)" );

        foreach( $resultArray as $row )
        {
            $field = array();
            // SQLite PRAGMA table_info returns type in mixed-case (e.g. INTEGER, bigint)
            $typeRaw = strtolower( trim( $row['type'] ) );
            $field['type'] = $this->parseType( $typeRaw, $field['length'] );
            // SQLite 'integer' maps to the schema type 'int'
            if ( $field['type'] === 'integer' )
                $field['type'] = 'int';
            if ( !$field['length'] )
            {
                unset( $field['length'] );
            }
            // SQLite uses 'notnull' (0/1), not MySQL's 'Null' column ('YES'/'NO')
            $field['not_null'] = 0;
            if ( $row['notnull'] == '1' )
            {
                $field['not_null'] = '1';
            }
            // SQLite stores defaults as SQL text expressions: 'DEFAULT NULL' → "NULL",
            // 'DEFAULT \'0\'' → "'0'", no-default auto_increment → PHP null.
            $dfltValue = $row['dflt_value'];
            if ( $dfltValue === 'NULL' )
            {
                $dfltValue = null; // SQL NULL keyword stored as text → PHP null
            }
            elseif ( is_string( $dfltValue ) && strlen( $dfltValue ) >= 2
                     && $dfltValue[0] === "'" && substr( $dfltValue, -1 ) === "'" )
            {
                $dfltValue = substr( $dfltValue, 1, -1 ); // strip surrounding single quotes
            }
            $field['default'] = false;
            if ( !$field['not_null'] )
            {
                if ( $dfltValue === null )
                    $field['default'] = null;
                else
                    $field['default'] = (string)$dfltValue;
            }
            else
            {
                $field['default'] = (string)$dfltValue;
            }

            $numericTypes = array( 'float', 'int', 'bigint', 'decimal', 'double' );
            $blobTypes = array( 'tinytext', 'text', 'mediumtext', 'longtext' );
            $charTypes = array( 'varchar', 'char' );
            if ( in_array( $field['type'], $charTypes ) )
            {
                if ( !$field['not_null'] )
                {
                    if ( $field['default'] === null )
                    {
                        $field['default'] = null;
                    }
                    else if ( $field['default'] === false )
                    {
                        $field['default'] = '';
                    }
                }
            }
            else if ( in_array( $field['type'], $numericTypes ) )
            {
                if ( $field['default'] === false )
                {
                    if ( $field['not_null'] )
                    {
                        $field['default'] = 0;
                    }
                }
                else if ( $field['type'] === 'int' || $field['type'] === 'bigint' )
                {
                    if ( $field['not_null'] or
                         is_numeric( $field['default'] ) )
                        $field['default'] = (int)$field['default'];
                }
                else if ( $field['type'] === 'float' || $field['type'] === 'decimal'
                          || $field['type'] === 'double' || is_numeric( $field['default'] ) )
                {
                    if ( $field['not_null'] or
                         is_numeric( $field['default'] ) )
                        $field['default'] = (float)$field['default'];
                }
            }
            else if ( in_array( $field['type'], $blobTypes ) )
            {
                // We do not want default for blobs.
                $field['default'] = false;
            }

            // Auto-increment: first PK column is bare INTEGER (no width) with notnull=0.
            // This covers both single-column PKs and composite PKs where id is first member.
            // A key declared "integer NOT NULL PRIMARY KEY AUTOINCREMENT" (the hand-written
            // SQLite schema files of newer tables) is one too: SQLite allows AUTOINCREMENT
            // only on the single INTEGER PRIMARY KEY, so the keyword names this column.
            if ( $row['pk'] == 1
                 && strtolower( trim( $row['type'] ) ) === 'integer'
                 && ( !$row['notnull'] || $this->declaresAutoincrement( $table ) ) )
            {
                unset( $field['length'] );
                $field['not_null'] = 0;
                $field['default'] = false;
                $field['type'] = 'auto_increment';
            }

            if ( !$field['not_null'] )
                unset( $field['not_null'] );

            // SQLite PRAGMA table_info uses 'name', not MySQL's 'Field'
            $fields[$row['name']] = $field;
        }
        ksort( $fields );

        return $fields;
    }

    /**
     * Whether the CREATE TABLE statement of $table uses AUTOINCREMENT.
     *
     * @param string $table
     * @return bool
     */
    private function declaresAutoincrement( $table )
    {
        $rows = $this->DBInstance->arrayQuery( "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = '" .
                                               str_replace( "'", "''", (string)$table ) . "'" );
        return is_array( $rows ) && isset( $rows[0]['sql'] ) && preg_match( '/\bAUTOINCREMENT\b/i', (string)$rows[0]['sql'] ) === 1;
    }

    /**
     * The schema made comparable, for the database consistency check only. SQLite gives a column the
     * affinity of its declared type and stores nothing else of it, so differences that SQLite cannot tell
     * apart are taken out of both sides before they are compared:
     * - text, tinytext, mediumtext and longtext are all "text" (the hand-written SQLite schema files declare
     *   longtext as text); their length and default go (the reader never reports a text default);
     * - an auto_increment key has no length (the display width int(11) means nothing here);
     * - a varchar or char has no length: SQLite does not enforce it (a longer text is stored in full), and it cannot
     *   change the type of an existing column, so the difference would stay listed without a cure;
     * - "no default" is written two ways (no key, and false): one way. A null default stays, so DEFAULT NULL
     *   against DEFAULT 0 is still a difference.
     * Real differences (a missing or extra field or index, another type such as varchar against int or text,
     * NOT NULL against NULL, another default value) stay.
     *
     * The schema the reader returns (schema()) is not changed by this: dumps keep the declared types.
     *
     * @param array $schema A schema array (local or generic)
     * @return array
     */
    static function normalizeForComparison( array $schema )
    {
        $textTypes = array( 'tinytext', 'text', 'mediumtext', 'longtext' );
        foreach ( $schema as $table => $def )
        {
            if ( $table === '_info' || !is_array( $def ) || !isset( $def['fields'] ) || !is_array( $def['fields'] ) )
                continue;
            foreach ( $def['fields'] as $name => $field )
            {
                if ( !is_array( $field ) || !isset( $field['type'] ) )
                    continue;
                if ( in_array( $field['type'], $textTypes, true ) )
                {
                    $field['type'] = 'text';
                    unset( $field['length'], $field['default'] );
                }
                else if ( in_array( $field['type'], array( 'auto_increment', 'varchar', 'char' ), true ) )
                {
                    unset( $field['length'] );
                }
                if ( array_key_exists( 'default', $field ) &&
                     $field['default'] === false )
                {
                    unset( $field['default'] );
                }
                $schema[$table]['fields'][$name] = $field;
            }
        }
        return $schema;
    }

    /*!
     * \private
     */
    private function fetchTableIndexes( $table, $params )
    {
        $indexes = array();

        // Detect primary key columns via PRAGMA table_info (pk > 0 means PK position)
        $tableInfo = $this->DBInstance->arrayQuery( "PRAGMA table_info($table)" );
        $pkColumns = array();
        foreach ( $tableInfo as $row )
        {
            if ( $row['pk'] > 0 )
                $pkColumns[$row['pk']] = $row['name'];
        }
        // Always emit PRIMARY — the distribution .dba defines it for all tables,
        // including auto_increment (where it is implicit in SQLite).
        if ( count( $pkColumns ) > 0 )
        {
            ksort( $pkColumns );
            $indexes['PRIMARY'] = array(
                'type'   => 'primary',
                'fields' => array_values( $pkColumns ),
            );
        }

        // Walk all explicit indexes via PRAGMA index_list
        $indexList = $this->DBInstance->arrayQuery( "PRAGMA index_list($table)" );
        foreach ( $indexList as $idxRow )
        {
            $indexName = $idxRow['name'];
            // Skip SQLite internal autoindex entries created for PK/UNIQUE constraints
            if ( strncmp( $indexName, 'sqlite_autoindex_', 17 ) === 0 )
                continue;

            $isUnique = ( $idxRow['unique'] == 1 );
            $indexFields = array();
            $indexInfo = $this->DBInstance->arrayQuery( "PRAGMA index_info(" . $this->escapeIdentifier( $indexName ) . ")" );
            foreach ( $indexInfo as $colRow )
            {
                $indexFields[$colRow['seqno']] = $colRow['name'];
            }
            ksort( $indexFields );

            $indexes[$indexName] = array(
                'type'   => $isUnique ? 'unique' : 'non-unique',
                'fields' => array_values( $indexFields ),
            );
        }

        ksort( $indexes );

        return $indexes;
    }

    function parseType( $type_info, &$length_info )
    {
        preg_match ( "@([a-z ]*)(\(([0-9]*|[0-9]*,[0-9]*)\))?@", $type_info, $matches );
        if ( isset( $matches[3] ) )
        {
            $length_info = $matches[3];
            if ( is_numeric( $length_info ) )
                $length_info = (int)$length_info;
        }
        return $matches[1];
    }

    /*!
     * \private
     */
    function generateAddIndexSql( $table_name, $index_name, $def, $params, $isEmbedded = false )
    {
        $diffFriendly = isset( $params['diff_friendly'] ) ? $params['diff_friendly'] : false;
        $sql = '';

        // Will be set to true when primary key is inside CREATE TABLE
        if ( !$isEmbedded )
        {
            $sql .= "CREATE ";
            $sql .= " ";
        }

        switch ( $def['type'] )
        {
            case 'primary':
            {
                $sql .= 'PRIMARY KEY';
            } break;

            case 'non-unique':
            {
                $sql .= "INDEX " . self::physicalIndexName( $table_name, $index_name );
            } break;

            case 'unique':
            {
                $sql .= "UNIQUE INDEX " . self::physicalIndexName( $table_name, $index_name );
            } break;
        }

        if ( !$isEmbedded )
        {
            $sql .= " ON $table_name ";
        }

        $sql .= $diffFriendly ? " (\n    " : " ( " ;
        $fields = $def['fields'];
        $i = 0;
        foreach ( $fields as $fieldDef )
        {
            if ( $i > 0 )
            {
                $sql .= $diffFriendly ? ",\n    " : ', ';
            }
            if ( is_array( $fieldDef ) )
            {
                $sql .= $fieldDef['name'];
                if ( isset( $fieldDef['sqlite:length'] ) )
                {
                    if ( $diffFriendly )
                    {
                        $sql .= "(\n";
                        $sql .= "    " . str_repeat( ' ', strlen( $fieldDef['name'] ) );
                    }
                    else
                    {
                        $sql .= "( ";
                    }
                    $sql .= $fieldDef['sqlite:length'];
                    if ( $diffFriendly )
                    {
                        $sql .= ")";
                    }
                    else
                    {
                        $sql .= " )";
                    }
                }
            }
            else
            {
                $sql .= $fieldDef;
            }
            ++$i;
        }
        $sql .= $diffFriendly ? "\n)" : " )";

        if ( !$isEmbedded )
        {
            return $sql . ";\n";
        }
        return $sql;
    }

    /*!
     * \private
     * Generate SQL for dropping an index
     */
    function generateDropIndexSql( $table_name, $index_name, $def, $params )
    {
        // SQLite doesn't support dropping primary keys
        // Only non-unique and unique indexes can be dropped
        if ( $def['type'] == 'primary' )
        {
            // Primary keys cannot be dropped in SQLite without recreating the table
            return false;
        }
        
        // SQLite uses: DROP INDEX [IF EXISTS] index_name. A database made
        // before index names were qualified shows its plain names qualified
        // (transformSchema()), so drop the name the database really has.
        $name = $index_name;
        $prefix = $table_name . '__';
        if ( strpos( $index_name, $prefix ) === 0 && $this->DBInstance instanceof eZDBInterface )
        {
            $plain = substr( $index_name, strlen( $prefix ) );
            $rows = $this->DBInstance->arrayQuery( "SELECT name FROM sqlite_master WHERE type = 'index' AND name = '" .
                                                   $this->DBInstance->escapeString( $plain ) . "' AND tbl_name = '" .
                                                   $this->DBInstance->escapeString( $table_name ) . "'" );
            if ( $rows )
                $name = $plain;
        }
        return "DROP INDEX IF EXISTS " . $this->escapeIdentifier( $name ) . ";\n";
    }

    /**
     * \reimp As the generic transformation, and in the local form an index
     * carries the name SQLite creates it under (physicalIndexName()), so a
     * schema file and a database read back compare name for name. A database
     * made before index names were qualified is reported with the renames
     * that make its names unique.
     */
    function transformSchema( &$schema, $toLocal )
    {
        $ok = parent::transformSchema( $schema, $toLocal );
        if ( $toLocal )
        {
            foreach ( $schema as $table => $def )
            {
                if ( $table === '_info' || !is_array( $def ) || !isset( $def['indexes'] ) || !is_array( $def['indexes'] ) )
                    continue;
                $renamed = array();
                foreach ( $def['indexes'] as $name => $index )
                {
                    $renamed[( isset( $index['type'] ) && $index['type'] == 'primary' ) ? $name : self::physicalIndexName( $table, $name )] = $index;
                }
                ksort( $renamed );
                $schema[$table]['indexes'] = $renamed;
            }
        }
        return $ok;
    }

    /**
     * The name an index is created under. SQLite index names are database-wide,
     * not per table as in MySQL, so the schema files' names (contentobject_id,
     * import_id...) collide between tables and creating a schema stopped at the
     * first repeat. An index is created as "<table>__<name>" unless its name
     * already starts with "<table>_".
     */
    static function physicalIndexName( $table, $index )
    {
        if ( strpos( $index, $table . '_' ) === 0 )
            return $index;
        return $table . '__' . $index;
    }

    /**
     * An identifier (table, index, column) quoted the way SQLite expects:
     * double quotes, with any double quote inside doubled. The database
     * consistency check called this and it did not exist.
     */
    function escapeIdentifier( $name )
    {
        return '"' . str_replace( '"', '""', (string)$name ) . '"';
    }

    /**
     * SQLite has no storage engines (MySQL's TYPE=/ENGINE=): nothing to add.
     */
    function tableStorageTypeName( $type )
    {
        return false;
    }

    /**
     * SQLite has none of MySQL's table options (charset, collation, engine):
     * a table definition that carries them is created without them.
     */
    function generateTableOption( $tableName, $tableDef, $optionType, $optionValue, $params )
    {
        return false;
    }

    /*!
     * \private
     */
    function generateFieldDef( $field_name, $def, &$skip_primary, $params = null, $inCompositeKey = false )
    {
        $diffFriendly = isset( $params['diff_friendly'] ) ? $params['diff_friendly'] : false;

        $sql_def = $field_name . ' ';
        $defaultText = "DEFAULT";

        // SQLite allows AUTOINCREMENT only on a primary key of one column. A
        // table keyed on (id, version) keeps its whole key and id is a plain
        // INTEGER; eZSQLite3DB::lastSerialID() numbers a new row (MAX + 1).
        // Declaring id the key alone made each new version of a class, an
        // attribute or a workflow replace the previous one (INSERT OR REPLACE).
        if ( $def['type'] == 'auto_increment' && $inCompositeKey )
        {
            $skip_primary = false;
            return $field_name . ' INTEGER';
        }

        if ( $def['type'] != 'auto_increment' )
        {
            $defList = array();
            $type = $def['type'];
            if ( $type === 'int' )
            {
                $type = 'INTEGER';
            }
            if ( isset( $def['length'] ) )
            {
                $type .= "({$def['length']})";
            }
            $defList[] = $type;
            if ( $type !== 'int' && isset( $def['not_null'] ) && ( $def['not_null'] ) )
            {
                $defList[] = 'NOT NULL';
            }
            if ( array_key_exists( 'default', $def ) )
            {
                if ( $def['default'] === null )
                {
                    $defList[] = "$defaultText NULL";
                }
                else if ( $def['default'] !== false )
                {
                    $defList[] = "$defaultText '{$def['default']}'";
                }
            }
            else if ( $def['type'] == 'varchar' )
            {
                $defList[] = "$defaultText ''";
            }
            $sql_def .= join( $diffFriendly ? "\n    " : " ", $defList );
            $skip_primary = false;
        }
        else
        {
            $incrementText = "PRIMARY KEY AUTOINCREMENT";
            if ( $diffFriendly )
            {
                $sql_def .= "INTEGER\n    $incrementText";
            }
            else
            {
                $sql_def .= "INTEGER $incrementText";
            }
            $skip_primary = true;
        }
        return $sql_def;
    }

    /**
     * The statement that adds the field $field_name to $table_name. Without it an upgrade file for SQLite left out
     * every added field: the base class generates nothing.
     *
     * @return string
     */
    function generateAddFieldSql( $table_name, $field_name, $def, $params )
    {
        $skipPrimary = false;
        return "ALTER TABLE $table_name ADD COLUMN " . $this->generateFieldDef( $field_name, $def, $skipPrimary, $params ) . ";\n";
    }

    /*!
     \reimp
     \note Calls generateTableSQL() with \a $asArray set to \c false
    */
    function generateTableSchema( $tableName, $table, $params )
    {
        return $this->generateTableSQL( $tableName, $table, $params, false, false );
    }

    /*!
     \reimp
     \note Calls generateTableSQL() with \a $asArray set to \c true
    */
    function generateTableSQLList( $tableName, $table, $params, $separateTypes )
    {
        return $this->generateTableSQL( $tableName, $table, $params, true, $separateTypes );
    }

    /*!
     \private

     \param $asArray If \c true all SQLs are return in an array,
                     if not they are returned as a string.
     \note When returned as array the SQLs will not have a semi-colon to end the statement
    */
    function generateTableSQL( $tableName, $tableDef, $params, $asArray, $separateTypes = false )
    {
        $diffFriendly = isset( $params['diff_friendly'] ) ? $params['diff_friendly'] : false;
        $mysqlCompatible = isset( $params['compatible_sql'] ) ? $params['compatible_sql'] : false;

        if ( $asArray )
        {
            if ( $separateTypes )
            {
                $sqlList = array( 'tables' => array() );
            }
            else
            {
                $sqlList = array();
            }
        }

        $sql = '';
        $skip_pk = false;
        $sql_fields = array();
        $sql .= "CREATE TABLE $tableName (\n";

        $fields = $tableDef['fields'];

        $primaryFields = array();
        foreach ( $tableDef['indexes'] as $index_def )
        {
            if ( $index_def['type'] == 'primary' )
            {
                foreach ( $index_def['fields'] as $f )
                    $primaryFields[] = is_array( $f ) ? $f['name'] : $f;
            }
        }
        $compositeKey = count( $primaryFields ) > 1;

        foreach ( $fields as $field_name => $field_def )
        {
            $sql_fields[] = '  ' . self::generateFieldDef( $field_name, $field_def, $skip_pk_flag, $params,
                                                           $compositeKey && in_array( $field_name, $primaryFields ) );
            if ( $skip_pk_flag )
            {
                $skip_pk = true;
            }
        }

        // Make sure the order is as defined by 'offset'
        $indexes = $tableDef['indexes'];

        // We need to add all keys in table definition (skip table-level primary if the field already declares it)
        if ( !$skip_pk )
        {
            foreach ( $indexes as $index_name => $index_def )
            {
                if ( $index_def['type'] == 'primary' )
                {
                    $sql_fields[] = ( $diffFriendly ? '' : '  ' ) . self::generateAddIndexSql( $tableName, $index_name, $index_def, $params, true );
                }
            }
        }
        $sql .= join( ",\n", $sql_fields );
        $sql .= "\n)";

        // Add some extra table options if they are required
        $extraOptions = array();
        if ( isset( $params['table_type'] ) and $params['table_type'] )
        {
            $typeName = $this->tableStorageTypeName( $params['table_type'] );
            if ( $typeName )
            {
                $extraOptions[] = "TYPE=" . $typeName;
            }
        }

        if ( isset( $tableDef['options'] ) )
        {
            foreach( $tableDef['options'] as $optionType => $optionValue )
            {
                $optionText = $this->generateTableOption( $tableName, $tableDef, $optionType, $optionValue, $params );
                if ( $optionText )
                    $extraOptions[] = $optionText;
            }
        }

        if ( count( $extraOptions ) > 0 )
        {
            $sql .= " " . implode( $diffFriendly ? "\n" : " ", $extraOptions );
        }

        if ( $asArray )
        {
            if ( $separateTypes )
            {
                $sqlList['tables'][] = $sql . ";";
            }
            else
            {
                $sqlList[] = $sql . ";";
            }

            foreach ( $indexes as $index_name => $index_def )
            {
                if ( $index_def['type'] != 'primary' )
                {
                    $sqlList[] = ( $diffFriendly ? '' : '  ' ) . self::generateAddIndexSql( $tableName, $index_name, $index_def, $params, false );
                }
            }
        }
        else
        {
            $sql .= ";\n";

            if ( $mysqlCompatible )
            {
                $sql .= "\n\n\n";
            }

            foreach ( $indexes as $index_name => $index_def )
            {
                if ( $index_def['type'] != 'primary' )
                {
                    $sql .= ( $diffFriendly ? '' : '  ' ) . self::generateAddIndexSql( $tableName, $index_name, $index_def, $params, false ) . "\n\n\n";
                }
            }
        }

        return $asArray ? $sqlList : $sql;
    }

    /*!
     * \private
     */
    function generateDropTable( $table, $params )
    {
        return "DROP TABLE $table;\n";
    }

    /*!
     \reimp
    */
    function isMultiInsertSupported()
    {
        return false;
    }

    /*!
     \reimp
    */
    function escapeSQLString( $value )
    {
        if ( $this->DBInstance instanceof eZDBInterface )
        {
            return $this->DBInstance->escapeString( $value );
        }

        // No connection (an SQL dump made from .dba files): SQLite doubles a
        // quote and reads backslashes as themselves. The value used to be
        // returned as it was, so a name like People's ended the literal early
        // and the dump could not be loaded.
        return str_replace( "'", "''", (string)$value );
    }

    /*!
     \reimp
    */
    function schemaType()
    {
        return 'sqlite';
    }

    /*!
     \reimp
    */
    function schemaName()
    {
        return 'SQLite';
    }
}

?>