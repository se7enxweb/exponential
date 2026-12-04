<?php
/**
 * The two tables of the stored user notifications and the upgrade step that creates them: the step's id and tables,
 * its place before the kernel-tables step, the columns and indexes in the kernel schema, Oracle's name limit, and
 * the MySQL schema and the hand-written update SQL against the schema file.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expUpgradeStepUserNotificationTablesTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private static $root;

    private static $columns = array(
        'expusernotif' => array( 'browser_pending', 'contentobject_id', 'created', 'data', 'event_key', 'id', 'is_pending',
                                 'listed', 'owner_id', 'read_at', 'reference', 'source', 'type' ),
        'expusernotif_delivery' => array( 'attempts', 'channel', 'created', 'id', 'modified', 'notification_id', 'payload',
                                          'reason', 'reference', 'siteaccess', 'source', 'state', 'transport', 'type' ),
    );

    private static $indexes = array(
        'expusernotif' => array(
            'expusernotif_owner' => array( 'owner_id', 'listed', 'is_pending', 'created' ),
            'expusernotif_event' => array( 'owner_id', 'type', 'event_key' ),
            'expusernotif_created' => array( 'created' ),
            'expusernotif_object' => array( 'contentobject_id' ),
            'expusernotif_ref' => array( 'source', 'reference' ),
        ),
        'expusernotif_delivery' => array(
            'expusernotif_dlv_state' => array( 'state', 'siteaccess', 'created' ),
            'expusernotif_dlv_notif' => array( 'notification_id' ),
        ),
    );

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 5 );
        if ( !class_exists( 'expUpgradeStepUserNotificationTables' ) )
            require_once self::$root . '/kernel/classes/upgrade/steps/expupgradestepusernotificationtables.php';
        expKernelTableSchema::reset();
    }

    public function testIdAndTables()
    {
        $step = new expUpgradeStepUserNotificationTables();
        $this->assertSame( '6.0.15-user-notification-tables', $step->id() );
        $this->assertSame( array( 'expusernotif', 'expusernotif_delivery' ), $step->tables() );
        $this->assertSame( 'database', $step->stage() );
        $this->assertStringContainsString( 'expusernotif_delivery', $step->description() );
        $this->assertStringContainsString( 'expusernotif ', $step->description() );
    }

    public function testListedBeforeKernelTables()
    {
        $list = $this->stepList();
        $mine = array_search( 'expUpgradeStepUserNotificationTables', $list, true );
        $kernel = array_search( 'expUpgradeStepKernelTables', $list, true );
        $this->assertNotFalse( $mine, 'the step is listed in settings/upgrade.ini' );
        $this->assertNotFalse( $kernel );
        $this->assertLessThan( $kernel, $mine );
    }

    public function testTablesInKernelSchema()
    {
        $schema = expKernelTableSchema::read( self::$root . '/share/db_schema.dba' );
        foreach ( self::$columns as $table => $columns )
        {
            $this->assertArrayHasKey( $table, $schema );
            $fields = array_keys( $schema[$table]['fields'] );
            sort( $fields );
            $this->assertSame( $columns, $fields, "columns of $table" );
            $this->assertSame( 'auto_increment', $schema[$table]['fields']['id']['type'] );
            foreach ( $schema[$table]['fields'] as $name => $def )
            {
                if ( $def['type'] === 'longtext' )
                    $this->assertContains( $name, array( 'data', 'payload' ) );
                elseif ( $def['type'] !== 'auto_increment' )
                    $this->assertSame( $def['type'] === 'int' ? 0 : '', $def['default'], "default of $table.$name" );
            }
            $indexes = array();
            foreach ( $schema[$table]['indexes'] as $name => $def )
                if ( $name !== 'PRIMARY' )
                    $indexes[$name] = $def['fields'];
            ksort( $indexes );
            $expected = self::$indexes[$table];
            ksort( $expected );
            $this->assertSame( $expected, $indexes, "indexes of $table" );
            $this->assertSame( array( 'id' ), $schema[$table]['indexes']['PRIMARY']['fields'] );
        }
    }

    public function testIndexNamesFitOracle()
    {
        $schema = expKernelTableSchema::read( self::$root . '/share/db_schema.dba' );
        foreach ( array_keys( self::$columns ) as $table )
            foreach ( array_keys( $schema[$table]['indexes'] ) as $name )
                $this->assertLessThanOrEqual( 30, strlen( $name ), "index $name" );
    }

    public function testMysqlSchemaMatchesDba()
    {
        $schema = expKernelTableSchema::read( self::$root . '/share/db_schema.dba' );
        $sql = file_get_contents( self::$root . '/kernel/sql/mysql/kernel_schema.sql' );
        foreach ( array_keys( self::$columns ) as $table )
        {
            $this->assertSame( 1, preg_match( '/CREATE TABLE ' . $table . ' \((.*?)\n\) ENGINE/s', $sql, $m ), $table );
            $this->assertSame( $this->mysqlColumns( $m[1] ), $this->sorted( array_keys( $schema[$table]['fields'] ) ) );
        }
    }

    public function testUpdateSqlAndOtherSchemasContainBothTables()
    {
        $files = array(
            'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql' => 'mysql',
            'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' => 'other',
            'update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' => 'other',
            'kernel/sql/mysql/kernel_schema.sql' => 'mysql',
            'kernel/sql/postgresql/kernel_schema.sql' => 'other',
            'kernel/sql/sqlite/schema.sql' => 'other',
        );
        foreach ( $files as $file => $kind )
        {
            $sql = file_get_contents( self::$root . '/' . $file );
            foreach ( self::$columns as $table => $columns )
            {
                $this->assertSame( 1, preg_match( '/CREATE TABLE (?:IF NOT EXISTS )?' . $table . ' \((.*?)\n\s*\)(?:;| ENGINE)/s', $sql, $m ), "$file $table" );
                $found = array();
                foreach ( explode( "\n", $m[1] ) as $line )
                {
                    if ( !preg_match( '/^\s+(\w+) (?!\()/', $line, $c ) || in_array( $c[1], array( 'PRIMARY', 'KEY', 'UNIQUE' ), true ) )
                        continue;
                    $found[] = $c[1];
                    if ( in_array( $c[1], array( 'data', 'payload' ), true ) )
                        $this->assertDoesNotMatchRegularExpression( '/NOT NULL/', $line, "$file $table.$c[1] is nullable" );
                }
                $this->assertSame( $this->sorted( $columns ), $this->sorted( $found ), "$file $table columns" );
                foreach ( self::$indexes[$table] as $index => $cols )
                {
                    $list = preg_quote( implode( ', ', $cols ), '/' );
                    $pattern = $kind === 'mysql'
                        ? '/^\s+KEY ' . $index . ' \(\s?' . $list . '\s?\)/m'
                        : '/CREATE INDEX (?:IF NOT EXISTS )?' . $index . ' ON ' . $table . ' (?:USING btree )?\(\s?' . $list . '\s?\)/';
                    $this->assertMatchesRegularExpression( $pattern, $sql, "$file $table index $index" );
                    if ( $kind === 'mysql' )
                        $this->assertMatchesRegularExpression( $pattern, $m[1] . "\n", "$file $index inside $table" );
                }
            }
        }
        foreach ( array( 'setval.sql' => "SELECT setval('%1\$s_id_seq',max(id)+1) FROM %1\$s;",
                         'sequence.sql.template' => "SELECT setval('%1\$s_id_seq', max(id)) , '%1\$s' as tablename FROM %1\$s;" ) as $file => $line )
        {
            $text = file_get_contents( self::$root . '/kernel/sql/postgresql/' . $file );
            foreach ( array_keys( self::$columns ) as $table )
                $this->assertStringContainsString( sprintf( $line, $table ), $text );
        }
        $pg = file_get_contents( self::$root . '/update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' );
        foreach ( array_keys( self::$columns ) as $table )
            $this->assertStringContainsString( "table_name = '$table'", $pg, 'the PostgreSQL update block is guarded' );
    }

    private function stepList()
    {
        $list = array();
        foreach ( file( self::$root . '/settings/upgrade.ini' ) as $line )
            if ( preg_match( '/^StepList\[\]=(\w+)/', $line, $m ) )
                $list[] = $m[1];
        return $list;
    }

    private function sorted( array $names )
    {
        sort( $names );
        return $names;
    }

    private function mysqlColumns( $body )
    {
        $names = array();
        foreach ( explode( "\n", $body ) as $line )
            if ( preg_match( '/^  (\w+) (?!\()/', $line, $m ) && !in_array( $m[1], array( 'PRIMARY', 'KEY', 'UNIQUE' ), true ) )
                $names[] = $m[1];
        return $this->sorted( $names );
    }
}
