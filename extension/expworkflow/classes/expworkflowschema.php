<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The twelve tables of expworkflow in the kernel's generic schema format. share/db_schema.dba, sql/<engine>/schema.sql
 * and sql/mongodb/schema.json are generated from it; ensure() creates what is missing, also columns and indexes of an
 * earlier state. Names stay within 30 characters and are no reserved words. Optional values are stored as ''/0. D:add-workflow-definitions/8
 */
class expWorkflowSchema
{
    /** @return array generic schema (without _info) */
    public static function definition()
    {
        $int = array( 'length' => 11, 'type' => 'int', 'not_null' => '1', 'default' => 0 );
        $varchar = function ( $length, $default = '' )
        {
            return array( 'length' => $length, 'type' => 'varchar', 'not_null' => '1', 'default' => $default );
        };
        $text = array( 'type' => 'longtext', 'default' => false );
        $auto = array( 'type' => 'auto_increment', 'default' => false );
        $index = function ()
        {
            return array( 'type' => 'non-unique', 'fields' => func_get_args() );
        };
        $unique = function ()
        {
            return array( 'type' => 'unique', 'fields' => func_get_args() );
        };
        $primary = array( 'type' => 'primary', 'fields' => array( 'id' ) );
        $tables = array(
            'expwf_definition' => array(
                'id' => $auto, 'identifier' => $varchar( 60 ), 'def_version' => $int, 'status' => $varchar( 16, 'draft' ),
                'name' => $varchar( 255 ), 'body' => $text, 'creator_id' => $int, 'created' => $int, 'modified' => $int,
                '_indexes' => array(
                    'expwf_definition_idver' => $unique( 'identifier', 'def_version' ),
                    'expwf_definition_idstat' => $index( 'identifier', 'status' ),
                ),
            ),
            'expwf_binding' => array(
                'id' => $auto, 'wf_identifier' => $varchar( 60 ), 'class_identifier' => $varchar( 60 ),
                'subtree_path' => $varchar( 255 ), 'section_id' => $int, 'language_code' => $varchar( 20 ),
                'priority' => $int, 'enabled' => array( 'length' => 11, 'type' => 'int', 'not_null' => '1', 'default' => 1 ),
                // operation of a binding or instance; publish for every older row. D:add-workflow-content-change-gates/3
                'operation' => $varchar( 20, 'publish' ),
                // object state a binding starts on; empty = not state-triggered. D:add-workflow-object-state-trigger/11
                'start_state' => $varchar( 100 ),
                '_indexes' => array( 'expwf_binding_class' => $index( 'class_identifier', 'enabled' ) ),
            ),
            'expwf_instance' => array(
                'id' => $auto, 'uuid' => $varchar( 36 ), 'definition_id' => $int, 'object_id' => $int, 'obj_version' => $int,
                'language_code' => $varchar( 20 ), 'stage' => $varchar( 60 ), 'status' => $varchar( 16, 'running' ),
                'process_id' => $int, 'collab_id' => $int, 'wait_job' => $varchar( 36 ),
                // fire token D:add-workflow-runtime/3, drift state D:add-workflow-runtime/8
                'fire_token' => $varchar( 32 ), 'drift_state' => $varchar( 45 ),
                // votes reset marker D:add-workflow-review-options/4, reviewer edit copy D:add-workflow-review-options/6
                'votes_reset' => $int, 'edit_version' => $int,
                // operation of a binding or instance; publish for every older row. D:add-workflow-content-change-gates/3
                'operation' => $varchar( 20, 'publish' ), 'operation_args' => $text,
                // translation round link D:add-workflow-translation-join/3
                'parent_id' => $int, 'parent_entered' => $int,
                'entered' => $int, 'created' => $int, 'modified' => $int,
                '_indexes' => array(
                    'expwf_instance_uuid' => $unique( 'uuid' ),
                    'expwf_instance_object' => $index( 'object_id', 'obj_version', 'status' ),
                    'expwf_instance_stage' => $index( 'status', 'stage' ),
                    'expwf_instance_def' => $index( 'definition_id' ),
                    'expwf_instance_op' => $index( 'object_id', 'operation', 'status' ),
                    'expwf_instance_parent' => $index( 'parent_id', 'parent_entered' ),
                ),
            ),
            'expwf_history' => array(
                'id' => $auto, 'instance_id' => $int, 'from_stage' => $varchar( 60 ), 'to_stage' => $varchar( 60 ),
                'transition' => $varchar( 60 ), 'fired_by' => $varchar( 16 ), 'user_id' => $int, 'note' => $text,
                'job_uuid' => $varchar( 36 ), 'created' => $int,
                // fire, vote or comment D:add-workflow-review-options/3
                'kind' => $varchar( 10, 'fire' ),
                '_indexes' => array( 'expwf_history_inst' => $index( 'instance_id', 'id' ) ),
            ),
            'expwf_timer' => array(
                'id' => $auto, 'instance_id' => $int, 'transition' => $varchar( 60 ), 'due' => $int,
                'job_uuid' => $varchar( 36 ), 'state' => $varchar( 16, 'pending' ), 'kind' => $varchar( 10, 'fire' ),
                '_indexes' => array(
                    'expwf_timer_due' => $index( 'state', 'due' ),
                    'expwf_timer_inst' => $index( 'instance_id' ),
                ),
            ),
            'expwf_vote' => array(
                'id' => $auto, 'instance_id' => $int, 'stage' => $varchar( 60 ), 'transition' => $varchar( 60 ),
                'user_id' => $int, 'note' => $text, 'created' => $int,
                '_indexes' => array( 'expwf_vote_once' => $unique( 'instance_id', 'stage', 'user_id' ) ),
            ),
            'expwf_reviewer' => array(
                'id' => $auto, 'instance_id' => $int, 'stage' => $varchar( 60 ), 'user_id' => $int,
                '_indexes' => array( 'expwf_reviewer_inst' => $index( 'instance_id', 'stage' ) ),
            ),
            'expwf_hook' => array(
                'id' => $auto, 'name' => $varchar( 255 ), 'url' => $varchar( 255 ), 'secret_ref' => $varchar( 60 ),
                'events' => $text, 'payload_tpl' => $text, 'enabled' => $int, 'created' => $int, 'modified' => $int,
                // the name is the key of a hook in actions and the admin D:add-workflow-webhooks-and-importers/6
                '_indexes' => array( 'expwf_hook_name' => $unique( 'name' ) ),
            ),
            'expwf_delivery' => array(
                'id' => $auto, 'hook_id' => $int, 'instance_id' => $int, 'job_uuid' => $varchar( 36 ),
                'status_code' => $int, 'attempt' => $int, 'response_excerpt' => $text, 'created' => $int,
                // sent, failed, off or suppressed D:add-workflow-outward-action-safeguards/8
                'outcome' => $varchar( 20, 'sent' ),
                // the site event of the delivery, '' for a transition D:add-newsletter-subscriber-webhooks/5
                'event' => $varchar( 100 ),
                '_indexes' => array(
                    'expwf_delivery_hook' => $index( 'hook_id', 'id' ),
                    'expwf_delivery_inst' => $index( 'instance_id' ),
                ),
            ),
            // the outward ledger: once per instance, action and recipient D:add-workflow-outward-action-safeguards/4
            'expwf_outward' => array(
                'id' => $auto, 'instance_id' => $int, 'action_ref' => $varchar( 100 ), 'recipient' => $varchar( 255 ),
                'recipient_hash' => $varchar( 40 ), 'state' => $varchar( 10, 'claimed' ), 'job_uuid' => $varchar( 36 ),
                'detail' => $text, 'created' => $int, 'modified' => $int,
                '_indexes' => array( 'expwf_outward_once' => $unique( 'instance_id', 'action_ref', 'recipient_hash' ) ),
            ),
            // the approval links used from a mail: one row per instance, stage entry and approver D:add-workflow-mail-approval-links/11
            'expwf_mail_link' => array(
                'id' => $auto, 'instance_id' => $int, 'entered' => $int, 'user_id' => $int,
                'transition' => $varchar( 60 ), 'history_id' => $int, 'created' => $int,
                '_indexes' => array(
                    'expwf_mail_link_once' => $unique( 'instance_id', 'entered', 'user_id' ),
                    'expwf_mail_link_created' => $index( 'created' ),
                ),
            ),
            // the callback tokens used: one row per instance, transition and stage entry D:add-workflow-inbound-callbacks/8
            'expwf_callback' => array(
                'id' => $auto, 'instance_id' => $int, 'transition' => $varchar( 60 ), 'entered' => $int,
                'request_id' => $varchar( 36 ), 'created' => $int,
                '_indexes' => array(
                    'expwf_callback_once' => $unique( 'instance_id', 'transition', 'entered' ),
                    'expwf_callback_created' => $index( 'created' ),
                ),
            ),
        );
        $out = array();
        foreach ( $tables as $name => $fields )
        {
            $indexes = $fields['_indexes'];
            unset( $fields['_indexes'] );
            ksort( $fields );
            $out[$name] = array( 'name' => $name, 'fields' => $fields, 'indexes' => array_merge( array( 'PRIMARY' => $primary ), $indexes ) );
        }
        return $out;
    }

    /**
     * The collections and indexes on MongoDB (sql/mongodb/schema.json), from the same definition.
     * @return array
     */
    public static function mongoDescription()
    {
        $collections = array();
        foreach ( self::definition() as $table => $def )
        {
            $indexes = array();
            foreach ( $def['indexes'] as $name => $index )
            {
                $keys = array();
                foreach ( $index['fields'] as $field )
                    $keys[$field] = 1;
                $options = array( 'name' => $name );
                if ( $index['type'] === 'primary' || $index['type'] === 'unique' )
                    $options['unique'] = true;
                $indexes[] = array( 'keys' => $keys, 'options' => $options );
            }
            $collections[] = array( 'name' => $table, 'indexes' => $indexes );
        }
        return array(
            'database' => 'expworkflow',
            'comment' => 'expworkflow on MongoDB: the collections and indexes the kernel\'s MongoDB schema handler (expMongoSchema) creates from share/db_schema.dba; bin/php/install-schema.php --install does it in a running installation. ',
            'collections' => $collections,
        );
    }

    public static function tables()
    {
        return array_keys( self::definition() );
    }

    /** @return string the share/db_schema.dba file content */
    public static function dbaText()
    {
        $schema = self::definition();
        ksort( $schema );
        $schema['_info'] = array( 'format' => 'generic' );
        return "<?php\n"
             . "// The database schema of expworkflow (the Exponential workflow engine): generated from expWorkflowSchema::definition() by\n"
             . "// extension/expworkflow/bin/php/install-schema.php --write-files. Do not edit by hand.\n"
             . '$schema = ' . var_export( $schema, true ) . ";\n\n?>\n";
    }

    /**
     * The schema handler for an engine (mysql, postgresql, sqlite, oracle, mongodb).
     * @return eZDBSchemaInterface|null
     */
    public static function handler( $engine, array $schema, $db = null )
    {
        $classes = array( 'mysql' => 'eZMysqlSchema', 'postgresql' => 'eZPgsqlSchema', 'sqlite' => 'eZSQLiteSchema',
                          'oracle' => 'eZOracleSchema', 'mongodb' => 'expMongoSchema' );
        if ( !isset( $classes[$engine] ) )
            return null;
        $class = $classes[$engine];
        if ( !class_exists( $class ) && $engine === 'oracle' )
        {
            $file = eZExtension::baseDirectory() . '/ezoracle/ezdb/dbms-schema/ezoracleschema.php';
            if ( is_file( $file ) )
                require_once $file;
        }
        if ( !class_exists( $class ) )
            return null;
        return new $class( array( 'schema' => $schema, 'instance' => $db, 'type' => $engine ) );
    }

    /** @return string[] SQL statements of the engine for the given tables (all when empty) */
    public static function sqlStatements( $engine, array $tables = array() )
    {
        $schema = self::definition();
        $handler = self::handler( $engine, $schema );
        if ( !$handler )
            return array();
        $local = $schema;
        $local['_info'] = array( 'format' => 'generic' );
        $handler->transformSchema( $local, true );
        unset( $local['_info'] );
        $out = array();
        foreach ( $local as $table => $def )
        {
            if ( $tables && !in_array( $table, $tables, true ) )
                continue;
            foreach ( $handler->generateTableSQLList( $table, $def, array( 'format' => 'local', 'table_type' => $engine === 'mysql' ? 'innodb' : '' ), false ) as $statement )
            {
                $statement = trim( $statement );
                // PL/SQL blocks (Oracle sequences and triggers) end in "END;", which belongs to them
                if ( !preg_match( '/^(BEGIN\b|CREATE OR REPLACE TRIGGER\b)/i', $statement ) )
                    $statement = rtrim( $statement, ';' );
                if ( $statement !== '' )
                    $out[] = $statement;
            }
        }
        return $out;
    }

    /** @return string engine name of a database connection */
    public static function engineOf( eZDBInterface $db )
    {
        $name = strtolower( (string) $db->databaseName() );
        if ( $name === 'postgresql' || $name === 'pgsql' )
            return 'postgresql';
        if ( strpos( $name, 'sqlite' ) === 0 )
            return 'sqlite';
        if ( strpos( $name, 'mongo' ) === 0 )
            return 'mongodb';
        return in_array( $name, array( 'mysql', 'oracle' ), true ) ? $name : $name;
    }

    /** @return string[] the expwf tables missing in the database */
    public static function missingTables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        return array_values( array_diff( self::tables(), self::existingTables( $db ) ) );
    }

    /**
     * The expwf tables that exist. eZTableList() of the drivers lists only tables named ez*, so each engine is
     * asked directly.
     * @return string[]
     */
    public static function existingTables( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $engine = self::engineOf( $db );
        if ( $engine === 'mongodb' && method_exists( $db, 'listCollectionNames' ) )
            $names = $db->listCollectionNames();
        else
        {
            switch ( $engine )
            {
                case 'sqlite':
                    $sql = "SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'expwf%'";
                    break;
                case 'mysql':
                    $sql = "SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'expwf%'";
                    break;
                case 'postgresql':
                    $sql = "SELECT relname AS name FROM pg_class WHERE relkind = 'r' AND relname LIKE 'expwf%'";
                    break;
                case 'oracle':
                    $sql = "SELECT LOWER(table_name) AS name FROM user_tables WHERE table_name LIKE 'EXPWF%'";
                    break;
                default:
                    return array_map( 'strtolower', array_keys( $db->eZTableList() ) );
            }
            $names = array();
            foreach ( (array) $db->arrayQuery( $sql ) as $row )
            {
                $row = array_change_key_case( $row, CASE_LOWER );
                $names[] = isset( $row['name'] ) ? $row['name'] : reset( $row );
            }
        }
        return array_values( array_intersect( self::tables(), array_map( 'strtolower', (array) $names ) ) );
    }

    /**
     * The columns of an expwf table in the database.
     * @return string[]|null lower-case names, null when the engine cannot tell (MongoDB: no fixed columns)
     */
    public static function existingColumns( $table, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $engine = self::engineOf( $db );
        $table = preg_replace( '/[^a-z_]/', '', (string) $table );
        switch ( $engine )
        {
            case 'sqlite':
                $rows = $db->arrayQuery( "PRAGMA table_info($table)" );
                $key = 'name';
                break;
            case 'mysql':
                $rows = $db->arrayQuery( "SELECT column_name AS name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '$table'" );
                $key = 'name';
                break;
            case 'postgresql':
                $rows = $db->arrayQuery( "SELECT column_name AS name FROM information_schema.columns WHERE table_name = '$table'" );
                $key = 'name';
                break;
            case 'oracle':
                $rows = $db->arrayQuery( "SELECT LOWER(column_name) AS name FROM user_tab_columns WHERE table_name = '" . strtoupper( $table ) . "'" );
                $key = 'name';
                break;
            default:
                return null;
        }
        $out = array();
        foreach ( (array) $rows as $row )
        {
            $row = array_change_key_case( $row, CASE_LOWER );
            if ( isset( $row[$key] ) )
                $out[] = strtolower( (string) $row[$key] );
        }
        return $out;
    }

    /** @return string[] the index names of an expwf table in the database (lower case), null when unknown */
    public static function existingIndexes( $table, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $table = preg_replace( '/[^a-z_]/', '', (string) $table );
        switch ( self::engineOf( $db ) )
        {
            case 'sqlite':
                $sql = "SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = '$table'";
                break;
            case 'mysql':
                $sql = "SELECT DISTINCT index_name AS name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = '$table'";
                break;
            case 'postgresql':
                $sql = "SELECT indexname AS name FROM pg_indexes WHERE tablename = '$table'";
                break;
            case 'oracle':
                $sql = "SELECT LOWER(index_name) AS name FROM user_indexes WHERE table_name = '" . strtoupper( $table ) . "'";
                break;
            default:
                return null;
        }
        $out = array();
        foreach ( (array) $db->arrayQuery( $sql ) as $row )
        {
            $row = array_change_key_case( $row, CASE_LOWER );
            $out[] = strtolower( (string) $row['name'] );
        }
        return $out;
    }

    /**
     * The columns and indexes of the existing expwf tables that the database lacks (an installation of an earlier
     * state of expwf).
     * @return array list of "table.column" and "table index name"
     */
    public static function missingColumns( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        $existing = self::existingTables( $db );
        foreach ( self::definition() as $table => $def )
        {
            if ( !in_array( $table, $existing, true ) )
                continue;
            $columns = self::existingColumns( $table, $db );
            if ( $columns !== null )
                foreach ( array_keys( $def['fields'] ) as $field )
                    if ( !in_array( $field, $columns, true ) )
                        $out[] = "$table.$field";
            $indexes = self::existingIndexes( $table, $db );
            if ( $indexes !== null )
                foreach ( $def['indexes'] as $name => $index )
                    if ( $name !== 'PRIMARY' && !in_array( strtolower( $name ), $indexes, true ) )
                        $out[] = "$table index $name";
        }
        return $out;
    }

    /**
     * The statements that add the missing columns and indexes (ALTER TABLE ADD ..., CREATE INDEX ...), generated by
     * the engine's schema handler.
     * @return string[]
     */
    public static function upgradeStatements( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $engine = self::engineOf( $db );
        $schema = self::definition();
        $handler = self::handler( $engine, $schema );
        if ( !$handler )
            return array();
        $local = $schema;
        $local['_info'] = array( 'format' => 'generic' );
        $handler->transformSchema( $local, true );
        $statements = array();
        foreach ( self::missingColumns( $db ) as $missing )
        {
            if ( preg_match( '/^(\w+)\.(\w+)\z/', $missing, $m ) )
                $sql = $handler->generateAddFieldSql( $m[1], $m[2], $local[$m[1]]['fields'][$m[2]], array( 'format' => 'local' ) );
            elseif ( preg_match( '/^(\w+) index (\w+)\z/', $missing, $m ) )
                $sql = $handler->generateAddIndexSql( $m[1], $m[2], $local[$m[1]]['indexes'][$m[2]], array( 'format' => 'local' ) );
            else
                continue;
            foreach ( preg_split( '/;\s*\n/', (string) $sql ) as $statement )
                if ( trim( $statement ) !== '' )
                    $statements[] = rtrim( trim( $statement ), ';' );
            // The new column defaults to 'sent'; old rows with an error status were not. D:add-workflow-outward-action-safeguards/8
            if ( $missing === 'expwf_delivery.outcome' )
                $statements[] = "UPDATE expwf_delivery SET outcome='failed' WHERE status_code IS NULL OR status_code<200 OR status_code>=300";
        }
        return $statements;
    }

    /**
     * Creates the missing expwf tables in the database (idempotent).
     * @return array( string[] created, string[] errors )
     */
    public static function ensure( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $missing = self::missingTables( $db );
        $engine = self::engineOf( $db );
        $created = array();
        $errors = array();
        // the columns and indexes an earlier state lacks
        if ( $engine !== 'mongodb' )
            foreach ( self::upgradeStatements( $db ) as $statement )
            {
                if ( $db->query( $statement ) === false )
                    $errors[] = $engine . ': ' . substr( $statement, 0, 120 );
                else
                    $created[] = 'upgrade: ' . substr( $statement, 0, 120 );
            }
        if ( !$missing )
            return array( $created, $errors );
        if ( $engine === 'mongodb' )
        {
            $schema = array_intersect_key( self::definition(), array_flip( $missing ) );
            $handler = self::handler( 'mongodb', $schema, $db );
            if ( $handler && method_exists( $handler, 'insertSchema' ) && $handler->insertSchema( array( 'schema' => true, 'data' => false ) ) )
                $created = array_merge( $created, $missing );
            else
                $errors[] = 'mongodb: the schema handler could not create ' . implode( ', ', $missing );
            return array( $created, $errors );
        }
        $statements = self::sqlStatements( $engine, $missing );
        if ( !$statements )
            return array( array(), array( "no schema handler for the engine $engine" ) );
        foreach ( $statements as $statement )
        {
            if ( $db->query( $statement ) === false )
                $errors[] = $engine . ': ' . substr( $statement, 0, 80 );
        }
        $remaining = self::missingTables( $db );
        return array( array_merge( $created, array_values( array_diff( $missing, $remaining ) ) ), $errors );
    }
}
