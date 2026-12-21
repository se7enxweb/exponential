<?php
/**
 * The OpenID Connect columns (ezprest_authcode.oidc_nonce and oidc_auth_time, ezprest_token.oidc_auth_time) are the
 * same everywhere the tables are written: the persistent object maps and models, share/db_schema.dba (every engine,
 * Oracle and MongoDB included), the kernel schema of every engine, the 6.0.0 to 6.0.15 update files and the upgrade
 * step 6.0.15-oauth-openid-connect. The SQLite update statements are run on tables made as 6.0.0 made them, in a
 * database in var/tmp. Needs no installation.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthOpenIDConnectSchemaTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthOpenIDConnectSchemaTest extends PHPUnit\Framework\TestCase
{
    private static $columns = array( 'ezprest_authcode' => array( 'oidc_auth_time', 'oidc_nonce' ),
                                     'ezprest_token' => array( 'oidc_auth_time' ) );

    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    public function testMapsModelsAndSchemaDefinition()
    {
        $schema = null;
        include self::root() . '/share/db_schema.dba';
        foreach ( array( 'ezprest_authcode' => 'ezprestauthcode', 'ezprest_token' => 'ezpresttoken' ) as $table => $map )
        {
            $source = (string)file_get_contents( self::root() . "/kernel/private/rest/classes/po_maps/$map.php" );
            $model = (string)file_get_contents( self::root() . "/kernel/private/rest/classes/models/$table.php" );
            foreach ( self::$columns[$table] as $column )
            {
                $this->assertStringContainsString( "->columnName   = '$column';", $source, $table );
                $this->assertStringContainsString( "'$column' => ", $model, $table );
                $this->assertArrayHasKey( $column, $schema[$table]['fields'], $table );
            }
        }
        $this->assertSame( 'bigint', $schema['ezprest_token']['fields']['oidc_auth_time']['type'] );
        $this->assertSame( '1', $schema['ezprest_token']['fields']['oidc_auth_time']['not_null'] );
        $this->assertSame( 255, $schema['ezprest_authcode']['fields']['oidc_nonce']['length'] );
        $this->assertArrayNotHasKey( 'not_null', $schema['ezprest_authcode']['fields']['oidc_nonce'] );
    }

    public function testEveryKernelSchema()
    {
        $files = glob( self::root() . '/kernel/sql/*/kernel_schema.sql' );
        $files[] = self::root() . '/kernel/sql/sqlite/schema.sql';
        $this->assertGreaterThan( 5, count( $files ) );
        foreach ( $files as $file )
        {
            $sql = (string)file_get_contents( $file );
            foreach ( self::$columns as $table => $columns )
            {
                $this->assertSame( 1, preg_match( '/CREATE (?:COLUMN )?TABLE (?:IF NOT EXISTS )?[`"\[]?' . $table . '[`"\]]? \((.*?)\n\)/s', $sql, $m ), "$file $table" );
                foreach ( $columns as $column )
                    $this->assertMatchesRegularExpression( '/^[\s,]*[`"\[]?' . $column . '[`"\]]? /m', $m[1], "$file $table.$column" );
            }
        }
    }

    public function testUpdateFilesAndUpgradeStep()
    {
        foreach ( array( 'mysql', 'postgresql', 'sqlite' ) as $engine )
        {
            $sql = (string)file_get_contents( self::root() . "/update/database/$engine/6.0/dbupdate-6.0.0-6.0.15.sql" );
            foreach ( self::$columns as $table => $columns )
                foreach ( $columns as $column )
                    $this->assertMatchesRegularExpression( '/ALTER TABLE ' . $table . '\s.*ADD COLUMN (IF NOT EXISTS )?' . $column . ' /', $sql, "$engine $table.$column" );
        }
        $step = (string)file_get_contents( self::root() . '/kernel/classes/upgrade/steps/expupgradestepoauthopenidconnect.php' );
        $this->assertStringContainsString( "'ezprest_authcode' => array( 'oidc_auth_time', 'oidc_nonce' )", $step );
        $this->assertStringContainsString( "'ezprest_token' => array( 'oidc_auth_time' )", $step );
        $this->assertStringContainsString( 'StepList[]=expUpgradeStepOAuthOpenIDConnect', (string)file_get_contents( self::root() . '/settings/upgrade.ini' ) );
    }

    public function testSqliteUpdateAddsTheColumnsToA600Token()
    {
        if ( !in_array( 'sqlite', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'no pdo_sqlite' );
        $dir = self::root() . '/var/tmp';
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0777, true );
        $file = $dir . '/oidc-token-update-test-' . getmypid() . '.db';
        $pdo = new PDO( 'sqlite:' . $file );
        $pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
        $pdo->exec( "CREATE TABLE ezprest_token ( client_id varchar(200) NOT NULL DEFAULT '', expirytime integer NOT NULL DEFAULT '0',
                     id varchar(200) NOT NULL DEFAULT '', refresh_token varchar(200) NOT NULL DEFAULT '', scope varchar(200) DEFAULT NULL,
                     user_id integer NOT NULL DEFAULT '0', PRIMARY KEY (id) )" );
        $pdo->exec( "INSERT INTO ezprest_token ( client_id, expirytime, id, refresh_token, user_id ) VALUES ( 'c', 1, 'old', 'r', 14 )" );
        $sql = (string)file_get_contents( self::root() . '/update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' );
        preg_match_all( '/^ALTER TABLE ezprest_token [^;]+;/m', $sql, $statements );
        $this->assertCount( 1, $statements[0] );
        $pdo->exec( $statements[0][0] );
        $this->assertSame( array( 'oidc_auth_time' => '0' ), array_map( 'strval', $pdo->query( "SELECT oidc_auth_time FROM ezprest_token WHERE id = 'old'" )->fetch( PDO::FETCH_ASSOC ) ) );
        $pdo = null;
        @unlink( $file );
    }
}
