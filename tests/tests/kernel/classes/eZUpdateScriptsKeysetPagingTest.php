<?php
/**
 * The batch loops of the update scripts under update/ read every row once: each batch continues behind the highest
 * key of the batch before, so rows that fall out of the selection while they are processed are not skipped.
 *
 * The scripts run as soon as they are included, so the test takes the batch function out of the source and defines
 * it under a name of its own.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZUpdateScriptsKeysetPagingTest extends ezpDatabaseTestCase
{
    private static function defineFunction( $relativeFile, $functionName )
    {
        $name = 'eZUpdateScriptsKeysetPagingTest_' . $functionName;
        if ( function_exists( $name ) )
            return $name;
        $file = dirname( __DIR__, 4 ) . '/' . $relativeFile;
        $tokens = token_get_all( file_get_contents( $file ) );
        $source = '';
        $depth = 0;
        $inside = false;
        foreach ( $tokens as $i => $token )
        {
            $text = is_array( $token ) ? $token[1] : $token;
            if ( !$inside && is_array( $token ) && $token[0] === T_FUNCTION )
            {
                $j = $i + 1;
                while ( is_array( $tokens[$j] ) && $tokens[$j][0] === T_WHITESPACE )
                    ++$j;
                if ( is_array( $tokens[$j] ) && $tokens[$j][1] === $functionName )
                    $inside = true;
            }
            if ( !$inside )
                continue;
            $source .= $text;
            if ( $text === '{' || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) )
                ++$depth;
            else if ( $text === '}' && --$depth === 0 )
                break;
        }
        if ( $source === '' )
            self::fail( $functionName . '() not found in ' . $file );
        eval( preg_replace( '/function\s+' . preg_quote( $functionName, '/' ) . '\b/', 'function ' . $name, $source, 1 ) );
        return $name;
    }

    private static function recordingCli()
    {
        return new eZUpdateScriptsKeysetPagingTestCli();
    }

    public function testEveryNodeAssignmentIsFilledInOneRun()
    {
        $function = self::defineFunction(
            'update/common/scripts/5.3/updatenodeassignmentparentremoteids.php',
            'updateNodeAssignmentParentRemoteIdBatches'
        );
        $db = eZDB::instance();
        $db->begin();
        try
        {
            for ( $i = 1; $i <= 250; ++$i )
            {
                $remoteId = $i % 2 ? '' : 'remote' . $i;
                $db->query(
                    "INSERT INTO eznode_assignment ( contentobject_id, contentobject_version, parent_node, op_code, remote_id, parent_remote_id ) " .
                    "VALUES ( 900000, " . $i . ", 2, " . eZNodeAssignment::OP_CODE_CREATE . ", '" . ( $remoteId === '' ? '0' : $remoteId ) . "', '' )"
                );
            }
            $cli = self::recordingCli();
            $updated = $function( $db, $cli, 100, 0 );

            $this->assertSame( 250, $updated );
            $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM eznode_assignment WHERE contentobject_id = 900000 AND parent_remote_id = ''" );
            $this->assertEquals( 0, $rows[0]['c'] );
        }
        finally
        {
            $db->rollback();
        }
    }

    public function testAFailedReadEndsTheNodeAssignmentRunWithAnError()
    {
        $function = self::defineFunction(
            'update/common/scripts/5.3/updatenodeassignmentparentremoteids.php',
            'updateNodeAssignmentParentRemoteIdBatches'
        );
        $db = new eZUpdateScriptsKeysetPagingTestFailingDb();
        $cli = self::recordingCli();

        $this->assertFalse( $function( $db, $cli, 100, 0 ) );
        $this->assertCount( 1, $cli->errors );
        $this->assertStringContainsString( 'read failed', $cli->errors[0] );
    }

    private static function defineNbspRowHandler()
    {
        // The batch function calls the row handler of the script by its own name.
        if ( !function_exists( 'updateEzxmlNonbreakSpaces' ) )
        {
            $name = self::defineFunction( 'update/common/scripts/updatenbxmlcontents.php', 'updateEzxmlNonbreakSpaces' );
            eval( 'function updateEzxmlNonbreakSpaces( $attribute, $dryRun, $verbose ) { return ' . $name . '( $attribute, $dryRun, $verbose ); }' );
        }
    }

    private static function insertNbspRows( $db )
    {
        $ids = array();
        for ( $i = 1; $i <= 6; ++$i )
        {
            // Row 3 has the entity outside a paragraph: the script cannot convert it, so it keeps matching.
            $text = $i === 3 ? '<section>x&amp;nbsp;y</section>' : '<paragraph>a' . $i . '&amp;nbsp;b</paragraph>';
            $db->query(
                "INSERT INTO ezcontentobject_attribute ( contentclassattribute_id, contentobject_id, data_text, data_type_string, language_code, version ) " .
                "VALUES ( 1, 900001, '" . $db->escapeString( $text ) . "', 'ezxmltext', 'eng-GB', " . $i . " )"
            );
            $ids[$i] = (int)$db->lastSerialID( 'ezcontentobject_attribute', 'id' );
        }
        return $ids;
    }

    private static function nbspTexts( $db )
    {
        $texts = array();
        foreach ( $db->arrayQuery( "SELECT version, data_text FROM ezcontentobject_attribute WHERE contentobject_id = 900001 ORDER BY version" ) as $row )
            $texts[(int)$row['version']] = $row['data_text'];
        return $texts;
    }

    public function testEveryNbspRowIsReadOnce()
    {
        self::defineNbspRowHandler();
        $function = self::defineFunction( 'update/common/scripts/updatenbxmlcontents.php', 'updateEzxmlNonbreakSpaceBatches' );
        $db = eZDB::instance();
        $db->begin();
        try
        {
            self::insertNbspRows( $db );
            $handled = $function( $db, self::recordingCli(), 4, 0, false, 0 );

            $this->assertSame( 6, $handled );
            $texts = self::nbspTexts( $db );
            foreach ( array( 1, 2, 4, 5, 6 ) as $version )
            {
                $this->assertStringNotContainsString( '&amp;nbsp;', $texts[$version] );
                $this->assertStringContainsString( "\xC2\xA0", $texts[$version] );
            }
            $this->assertSame( '<section>x&amp;nbsp;y</section>', $texts[3] );
        }
        finally
        {
            $db->rollback();
        }
    }

    public function testADryRunChangesNothing()
    {
        self::defineNbspRowHandler();
        $function = self::defineFunction( 'update/common/scripts/updatenbxmlcontents.php', 'updateEzxmlNonbreakSpaceBatches' );
        $db = eZDB::instance();
        $db->begin();
        try
        {
            self::insertNbspRows( $db );
            $before = self::nbspTexts( $db );
            $handled = $function( $db, self::recordingCli(), 4, 0, true, 0 );

            $this->assertSame( 6, $handled );
            $this->assertSame( $before, self::nbspTexts( $db ) );
        }
        finally
        {
            $db->rollback();
        }
    }

    public function testAFailedReadEndsTheNbspRunWithAnError()
    {
        self::defineNbspRowHandler();
        $function = self::defineFunction( 'update/common/scripts/updatenbxmlcontents.php', 'updateEzxmlNonbreakSpaceBatches' );
        $db = new eZUpdateScriptsKeysetPagingTestFailingDb();
        $cli = self::recordingCli();

        $this->assertFalse( $function( $db, $cli, 100, 0, false, 0 ) );
        $this->assertCount( 1, $cli->errors );
        $this->assertStringContainsString( 'read failed', $cli->errors[0] );
    }

    public function testBothScriptsShutDownWithOneOnFailure()
    {
        foreach ( array(
            'update/common/scripts/5.3/updatenodeassignmentparentremoteids.php',
            'update/common/scripts/updatenbxmlcontents.php',
        ) as $file )
        {
            $this->assertStringContainsString( 'shutdown( 1 )', file_get_contents( dirname( __DIR__, 4 ) . '/' . $file ), $file );
        }
    }
}

class eZUpdateScriptsKeysetPagingTestCli extends eZCLI
{
    public $errors = array();

    public function __construct()
    {
    }

    public function output( $string = false, $addEOL = true )
    {
    }

    public function error( $string = false, $addEOL = true )
    {
        $this->errors[] = (string)$string;
    }

    public function warning( $string = false, $addEOL = true )
    {
    }
}

class eZUpdateScriptsKeysetPagingTestFailingDb
{
    public function arrayQuery( $sql, $params = array(), $server = false )
    {
        return false;
    }

    public function errorMessage()
    {
        return 'read failed';
    }

    public function begin()
    {
    }

    public function commit()
    {
    }
}
