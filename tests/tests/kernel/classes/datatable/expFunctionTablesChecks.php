<?php
/**
 * The functions that are off without their table, on a real database: run on SQLite in the process
 * (expFunctionTablesTest) and on SQL Server and DuckDB in their own jobs (expSQLServerFunctionTablesLiveTest,
 * expDuckDBFunctionTablesLiveTest). The database must be empty.
 *
 *  FT-1 - The tables are missing, install() makes them, and the functions see them in the same request
 *  FT-2 - API keys: one is stored, found by its prefix, its secret fits, and it goes with the account
 *  FT-3 - Passkeys: one is stored and found by its credential
 *  FT-4 - Security activity: two records are written, a repeated one is not, the page reads them
 *  FT-5 - LIKE with an underscore and a percent sign: the image file of an attribute, the filter and the search of the
 *         audit find the one row and not its neighbor
 *  FT-6 - Every other table of the kernel schema is found by has() as by exists()
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

trait expFunctionTablesChecks
{
    /**
     * Calls the checks with the database as the one of the kernel, and puts back what was there.
     */
    private function checkFunctionTables( $db )
    {
        $had = array_key_exists( 'eZDBGlobalInstance', $GLOBALS );
        $before = $had ? $GLOBALS['eZDBGlobalInstance'] : null;
        $dir = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        eZDB::setInstance( $db );
        expKernelTableSchema::reset();
        expUserAudit::reset();
        try
        {
            $this->checkInstall( $db );
            $this->checkApiKeys();
            $this->checkPasskeys();
            $this->checkSecurityActivity();
            $this->checkLike( $db );
            $this->checkHas( $db );
        }
        finally
        {
            expUserAudit::reset();
            expKernelTableSchema::reset();
            if ( $had )
                $GLOBALS['eZDBGlobalInstance'] = $before;
            else
                unset( $GLOBALS['eZDBGlobalInstance'] );
            chdir( $dir );
        }
    }

    /** FT-1 */
    private function checkInstall( $db )
    {
        foreach ( array( 'expPasskeySchema', 'expApiKeySchema', 'expUserAudit', 'expBookmarkView', 'expKernelTransferRunSchema' ) as $class )
        {
            $messages = array();
            $this->assertFalse( $class::exists( $db ), "$class: not there yet" );
            $this->assertTrue( $class::install( $db, $messages ), "$class: " . implode( '; ', $messages ) );
            $this->assertTrue( $class::exists( $db ), "$class: seen in the same request" );
            $messages = array();
            $this->assertTrue( $class::install( $db, $messages ), $class );
            $this->assertStringContainsString( 'exists already', implode( '; ', $messages ), "$class: nothing to do the second time" );
        }
        $messages = array();
        $this->assertTrue( expHelpContentTables::install( $db, false, $messages ), implode( '; ', $messages ) );
        foreach ( expHelpContentTables::tables() as $table )
            $this->assertTrue( expHelpContentTables::exists( $table, $db ), $table );
        $this->assertTrue( expUserSecurityActivity::available() );
    }

    /** FT-2 */
    private function checkApiKeys()
    {
        $made = expApiKey::create( 14, 'Schlüssel', array( 'content:read' ), 0, 14 );
        list( $prefix, $secret ) = expApiKey::parseToken( $made['token'] );
        $key = expApiKey::fetchByPrefix( $prefix );
        $this->assertInstanceOf( 'expApiKey', $key );
        $this->assertSame( 'Schlüssel', $key->attribute( 'name' ) );
        $this->assertTrue( $key->verifySecret( $secret ) );
        $this->assertFalse( $key->verifySecret( strrev( $secret ) . 'x' ) );
        $this->assertCount( 1, expApiKey::fetchListForUser( 14 ) );
        expApiKey::removeForUser( 14 );
        $this->assertCount( 0, expApiKey::fetchListForUser( 14 ), 'the keys of a removed account are removed' );
    }

    /** FT-3 */
    private function checkPasskeys()
    {
        $credential = random_bytes( 32 );
        $row = expPasskey::create( 14, array( 'credential_id' => $credential, 'public_key' => random_bytes( 77 ), 'alg' => -7, 'sign_count' => 3,
                                              'aaguid' => '00000000-0000-0000-0000-000000000000', 'backup_eligible' => true, 'backup_state' => false ),
                                   'Phone', expPasskey::userHandleFor( 14 ), array( 'internal' ) );
        $this->assertInstanceOf( 'expPasskey', $row );
        $found = expPasskey::fetchByCredential( $credential );
        $this->assertInstanceOf( 'expPasskey', $found );
        $this->assertSame( (int)$row->attribute( 'id' ), (int)$found->attribute( 'id' ) );
        $this->assertSame( 3, (int)$found->attribute( 'sign_count' ) );
        $this->assertSame( 1, expPasskey::countByUser( 14 ) );
        $this->assertNull( expPasskey::fetchByCredential( random_bytes( 32 ) ) );
    }

    /** FT-4 */
    private function checkSecurityActivity()
    {
        $records = array();
        foreach ( array( 'access.session.login.failed' => 200, 'access.user.password.change' => 100 ) as $name => $ago )
            $records[] = array( 'id' => substr( md5( $name ), 0, 26 ), 'name' => $name, 'result' => 'success',
                                'time' => gmdate( 'Y-m-d\TH:i:s.123\Z', time() - $ago ),
                                'object' => array( 'type' => 'user', 'id' => 14, 'login' => 'admin' ),
                                'actor' => array( 'id' => 14, 'login' => 'admin' ) );
        $this->assertSame( 2, expUserAudit::storeRecords( $records ) );
        $this->assertSame( 2, expUserAudit::storeRecords( $records ), 'handled again' );
        $this->assertSame( 2, expUserSecurityActivity::count( 14 ), 'and not stored twice' );
        $this->assertSame( array( 'password_change', 'signin_failed' ), array_column( expUserSecurityActivity::fetch( 14, 'all', 0, 5 ), 'kind' ) );
        $this->assertSame( 0, expUserSecurityActivity::count( 15 ) );
    }

    /** FT-5 */
    private function checkLike( $db )
    {
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array( 'ezcontentobject_attribute' ), $db, null, $messages ), implode( '; ', $messages ) );
        foreach ( array( 1 => 'var/a_b 100%/x!.png', 2 => 'var/aXb 100%/x!.png', 3 => 'var/a_b 1000/x!.png' ) as $version => $path )
            $this->assertNotFalse( $db->query( "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, language_code, language_id, data_text, data_type_string )
                                                VALUES ( 7, $version, 5, 6, 'eng-GB', 2, '" . $db->escapeString( '<ezimage url="' . $path . '" />' ) . "', 'ezimage' )" ), (string)$db->errorMessage() );
        $rows = eZImageFile::fetchImageAttributesByFilepath( 'var/a_b 100%/x!.png', 7 );
        $this->assertSame( array( 1 ), array_map( 'intval', array_column( $rows, 'version' ) ) );

        $this->assertNotFalse( $db->query( 'CREATE TABLE exp_like_check ( id INTEGER, name VARCHAR(100), search_text VARCHAR(200) )' ), (string)$db->errorMessage() );
        foreach ( array( 1 => array( 'access.session_x.y', 'save 50% of_it\\now' ), 2 => array( 'access.sessionAx.y', 'save 50 of it now' ) ) as $id => $row )
            $db->query( "INSERT INTO exp_like_check ( id, name, search_text ) VALUES ( $id, '$row[0]', '" . $db->escapeString( $row[1] ) . "' )" );
        $query = new expAuditQuery( $db, false );
        $ids = function ( $where ) use ( $db ) { return array_map( 'intval', array_column( $db->arrayQuery( "SELECT id FROM exp_like_check WHERE $where" ), 'id' ) ); };
        $this->assertSame( array( 1 ), $ids( $query->where( array( 'name' => 'access.session_x.*' ) ) ), 'the filter of the audit' );
        foreach ( array( '50%', 'of_it', 'it\\now' ) as $text )
            $this->assertSame( array( 1 ), $ids( "search_text LIKE '%" . $db->escapeString( expDBSQLHelpers::likeLiteral( $text ) ) . "%' ESCAPE '!'" ), $text );
        $db->query( 'DROP TABLE exp_like_check' );
    }

    /** FT-6 */
    private function checkHas( $db )
    {
        expKernelTableSchema::reset();
        foreach ( array( 'ezcontentobject_attribute', 'expapikey', 'ezcontentobject', 'exp_no_such_table' ) as $table )
            $this->assertSame( expKernelTableSchema::exists( $table, $db, true ), expKernelTableSchema::has( $table, $db ), $table );
        $this->assertTrue( expKernelTableSchema::has( 'expapikey', $db ) );
        $this->assertFalse( expKernelTableSchema::has( 'exp_no_such_table', $db ) );
    }
}
