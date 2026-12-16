<?php
/**
 * The tables of the encryption system (exp_encryption_key, exp_encryption_setting, exp_encryption_audit) in every place
 * a new or upgraded installation gets them from, without a database: share/db_schema.dba, the persistent objects, the
 * kernel schema of every engine, the PostgreSQL sequences, the 6.0.0 to 6.0.15 update files (guarded) and the upgrade
 * step; and the module of the policies.
 *
 *  ET-01 - Each table's columns are the same in the .dba and its persistent object; index names fit Oracle (30)
 *  ET-02 - Each engine's kernel schema creates each table with every column (MySQL/MariaDB, PostgreSQL, SQLite, Db2,
 *          Informix, DuckDB, MonetDB, SQL Server, SAP HANA, SAP ASE, Firebird; Oracle and MongoDB build from the .dba)
 *  ET-03 - The update files create them only when missing; PostgreSQL's sequences are set; the upgrade step lists them
 *  ET-04 - The module encryption: its four functions, decrypt with Class, Section and Subtree; module.ini lists it;
 *          encryption.ini names the sodium driver; the console aliases
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionTablesTest extends PHPUnit\Framework\TestCase
{
    const TABLES = array(
        'exp_encryption_key' => array( 'expEncryptionKeyRecord', array( 'algorithm', 'created', 'creator_id', 'driver', 'fingerprint', 'id', 'key_id',
                                                                         'kind', 'label', 'modified', 'owner', 'public_key', 'secret_name', 'status' ) ),
        'exp_encryption_setting' => array( 'expEncryptionSetting', array( 'id', 'modified', 'modifier_id', 'ref_id', 'scope', 'settings', 'version' ) ),
        'exp_encryption_audit' => array( 'expEncryptionAuditRecord', array( 'context', 'created', 'details', 'driver', 'id', 'ip_hash', 'item_count',
                                                                             'key_id', 'object_id', 'operation', 'result', 'siteaccess', 'user_id' ) ),
    );

    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    private static function read( $file )
    {
        return (string)file_get_contents( self::root() . '/' . $file );
    }

    /** ET-01 */
    public function testDbaAndPersistentObjects()
    {
        $schema = expKernelTableSchema::read( self::root() . '/share/db_schema.dba' );
        foreach ( self::TABLES as $table => $spec )
        {
            $this->assertArrayHasKey( $table, $schema );
            $fields = array_keys( $schema[$table]['fields'] );
            sort( $fields );
            $this->assertSame( $spec[1], $fields, $table );
            $definition = array_keys( call_user_func( array( $spec[0], 'definition' ) )['fields'] );
            sort( $definition );
            $this->assertSame( $spec[1], $definition, "$table: {$spec[0]}" );
            $this->assertSame( $table, call_user_func( array( $spec[0], 'definition' ) )['name'] );
            $this->assertSame( array( 'id' ), $schema[$table]['indexes']['PRIMARY']['fields'] );
            foreach ( array_keys( $schema[$table]['indexes'] ) as $index )
                $this->assertLessThanOrEqual( 30, strlen( $index ), "Oracle names: $index" );
        }
        $this->assertSame( array( 'type' => 'unique', 'fields' => array( 'key_id' ) ), $schema['exp_encryption_key']['indexes']['exp_encryption_key_key_id'] );
        $this->assertSame( array( 'type' => 'unique', 'fields' => array( 'scope', 'ref_id', 'version' ) ),
                           $schema['exp_encryption_setting']['indexes']['exp_encryption_setting_ref'] );
    }

    public static function engineFiles()
    {
        $files = array();
        foreach ( array( 'mysql/kernel_schema.sql', 'postgresql/kernel_schema.sql', 'sqlite/schema.sql', 'db2/kernel_schema.sql', 'informix/kernel_schema.sql',
                         'duckdb/kernel_schema.sql', 'monetdb/kernel_schema.sql', 'sqlserver/kernel_schema.sql', 'hana/kernel_schema.sql',
                         'ase/kernel_schema.sql', 'firebird/kernel_schema.sql' ) as $file )
            $files[$file] = array( 'kernel/sql/' . $file );
        foreach ( array( 'mysql', 'postgresql', 'sqlite' ) as $engine )
            $files["update $engine"] = array( "update/database/$engine/6.0/dbupdate-6.0.0-6.0.15.sql" );
        return $files;
    }

    /** ET-02 */
    #[\PHPUnit\Framework\Attributes\DataProvider('engineFiles')]
    public function testEveryEngineCreatesTheTables( $file )
    {
        $sql = self::read( $file );
        foreach ( self::TABLES as $table => $spec )
        {
            $this->assertSame( 1, preg_match( '/CREATE (?:COLUMN )?TABLE (?:IF NOT EXISTS )?[`"]?' . $table . '[`"]? \((.*?)\n\s*\)/s', $sql, $m ), "$file $table" );
            foreach ( $spec[1] as $column )
                $this->assertMatchesRegularExpression( '/^\s*,?\s*[`"]?' . $column . '[`"]? /m', $m[1], "$file $table $column" );
        }
        $this->assertMatchesRegularExpression( '/exp_encryption_key_key_id/i', $sql );
        $this->assertMatchesRegularExpression( '/exp_encryption_setting_ref/i', $sql );
    }

    /** ET-03 */
    public function testUpdateFilesSequencesAndUpgradeStep()
    {
        $this->assertSame( 3, substr_count( self::read( 'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql' ), 'CREATE TABLE IF NOT EXISTS exp_encryption_' ) );
        $this->assertSame( 3, substr_count( self::read( 'update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' ), 'CREATE TABLE IF NOT EXISTS exp_encryption_' ) );
        $pg = self::read( 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' );
        foreach ( array_keys( self::TABLES ) as $table )
        {
            $this->assertStringContainsString( "table_name = '$table'", $pg, 'guarded' );
            $this->assertStringContainsString( "SELECT setval('{$table}_id_seq',max(id)+1) FROM $table;", self::read( 'kernel/sql/postgresql/setval.sql' ) );
            $this->assertStringContainsString( "SELECT setval('{$table}_id_seq', max(id)) , '$table' as tablename FROM $table;",
                                               self::read( 'kernel/sql/postgresql/sequence.sql.template' ) );
        }
        $step = new expUpgradeStepEncryptionTables();
        $this->assertSame( '6.0.15-encryption-tables', $step->id() );
        $this->assertSame( array_keys( self::TABLES ), $step->tables() );
        preg_match_all( '/^StepList\[\]=(\w+)/m', self::read( 'settings/upgrade.ini' ), $list );
        $mine = array_search( 'expUpgradeStepEncryptionTables', $list[1], true );
        $this->assertNotFalse( $mine );
        $this->assertLessThan( array_search( 'expUpgradeStepKernelTables', $list[1], true ), $mine );
    }

    /** ET-04 */
    public function testModuleSettingsAndCommands()
    {
        $FunctionList = $ViewList = $Module = null;
        include self::root() . '/kernel/encryption/module.php';
        $this->assertSame( 'Encryption', $Module['name'] );
        $this->assertSame( array( 'decrypt', 'manage', 'userkeys', 'audit' ), array_keys( $FunctionList ) );
        $this->assertSame( array( 'Class', 'Section', 'Subtree', 'SiteAccess' ), array_keys( $FunctionList['decrypt'] ) );
        $this->assertSame( array( 'setup', 'shop', 'userkeys', 'audit' ), array_keys( $ViewList ) );
        $this->assertSame( array( 'userkeys' ), $ViewList['userkeys']['functions'] );
        $this->assertSame( array( 'manage' ), $ViewList['setup']['functions'] );
        $this->assertSame( array( 'audit' ), $ViewList['audit']['functions'] );
        $this->assertSame( array( 'operation' => 'Operation', 'offset' => 'Offset' ), $ViewList['audit']['unordered_params'], 'view parameters, never GET' );
        foreach ( array( 'setup' => 'Setup', 'shop' => 'Shop', 'userkeys' => 'UserKeys', 'audit' => 'Audit' ) as $view => $class )
        {
            $this->assertFileExists( self::root() . "/kernel/encryption/$view.php" );
            $this->assertTrue( class_exists( 'Exponential\\View\\Kernel\\Encryption\\' . $class ) );
            foreach ( array( 'admin', 'admin4' ) as $design )
            {
                $tpl = self::read( "design/$design/templates/encryption/$view.tpl" );
                $this->assertStringNotContainsString( 'style=', $tpl );
                $this->assertStringNotContainsString( '<style', $tpl );
            }
        }
        $menu = self::read( 'settings/menu.ini' );
        $this->assertStringContainsString( "Links[encryption]=encryption/setup\n", $menu );
        $this->assertStringContainsString( "PolicyList_encryption[]=encryption/manage\n", $menu );
        $this->assertMatchesRegularExpression( '/^ModuleList\[\]=encryption$/m', self::read( 'settings/module.ini' ) );
        $ini = self::read( 'settings/encryption.ini' );
        $this->assertStringContainsString( 'DriverClass[sodium]=expEncryptionSodiumDriver', $ini );
        $this->assertStringContainsString( 'CacheMode=never', $ini );
        $this->assertStringContainsString( 'DecryptMode=server', $ini );
        $bin = self::read( 'bin/php/expencryption.php' );
        foreach ( array( 'status', 'selftest', 'keys:list', 'keys:generate', 'keys:import', 'keys:export', 'keys:rotate', 'keys:recover', 'encrypt', 'decrypt', 'reencrypt', 'shop:reencrypt', 'shop:anonymize', 'shop:export' ) as $action )
        {
            $this->assertStringContainsString( "@alias exp:encryption:$action\n", $bin );
            $this->assertContains( $action, \Exponential\Command\Kernel\Expencryption::ACTIONS );
        }
        $this->assertSame( array( 'expEncryption', 'resetRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['encryption'] );
    }
}

?>
