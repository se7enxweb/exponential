<?php
/**
 * LIKE ... ESCAPE '!' (the like/not_like attribute filters, eZContentObjectTreeNode::likeFilterPattern()) on the
 * engines whose LIKE differs: SQL Server and ASE read [...] as a set of characters, MS Access has no ESCAPE clause,
 * SQL++ (Couchbase) escapes with a backslash only. The pattern rewrites of expDBSQLHelpers and where each driver
 * applies them; SQLite runs the patterns for real. No server.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class expDBLikeEscapeTest extends PHPUnit\Framework\TestCase
{
    public function testPatternParts()
    {
        $this->assertSame( array( array( 'lit', 'a' ), array( 'wild', '%' ), array( 'lit', '%' ), array( 'wild', '_' ),
                                  array( 'lit', '!' ), array( 'lit', '[' ), array( 'lit', '!' ) ),
                           expDBSQLHelpers::likePatternParts( 'a%!%_!![!', '!' ) );
    }

    public static function rewriteProvider()
    {
        // pattern with ESCAPE '!', backslash form, bracket form (Access), SQL Server form
        return array(
            'plain' => array( 'abc', 'abc', 'abc', 'abc' ),
            'wildcards' => array( 'a%b_c', 'a%b_c', 'a%b_c', 'a%b_c' ),
            'literal percent and underscore' => array( 'a!%b!_c', 'a\\%b\\_c', 'a[%]b[_]c', 'a!%b!_c' ),
            'literal escape character' => array( 'a!!b', 'a!b', 'a!b', 'a!!b' ),
            'bracket' => array( 'a[b]%', 'a[b]%', 'a[[]b]%', 'a![b]%' ),
            'backslash' => array( 'a\\b%', 'a\\\\b%', 'a\\b%', 'a\\b%' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('rewriteProvider')]
    public function testRewrites( $pattern, $backslash, $brackets, $sqlServer )
    {
        $this->assertSame( $backslash, expDBSQLHelpers::likePatternWithBackslash( $pattern, '!' ) );
        $this->assertSame( $brackets, expDBSQLHelpers::likePatternWithBrackets( $pattern, '!' ) );
        $this->assertSame( $sqlServer, expDBSQLHelpers::likePatternEscapingBrackets( $pattern, '!' ) );
    }

    public function testSqlServerEscapesBracketsOfAnEscapedPattern()
    {
        $this->assertSame( "SELECT id FROM t WHERE name LIKE N'a![b!%%' ESCAPE '!'",
                           expSQLServerDialect::likeEscapeBrackets( "SELECT id FROM t WHERE name LIKE 'a[b!%%' ESCAPE '!'" ) );
        // ASE: the same, with its own literal form
        $this->assertSame( "SELECT id FROM t WHERE name LIKE 'a![b%' ESCAPE '!'",
                           expASEDialect::likeEscapeBrackets( "SELECT id FROM t WHERE name LIKE 'a[b%' ESCAPE '!'" ) );
        // without ESCAPE, or without a bracket, nothing changes
        $sql = "SELECT id FROM t WHERE name LIKE 'a[b%'";
        $this->assertSame( $sql, expSQLServerDialect::likeEscapeBrackets( $sql ) );
        $sql = "SELECT id FROM t WHERE name LIKE 'ab!%' ESCAPE '!' AND x = '[y]'";
        $this->assertSame( $sql, expSQLServerDialect::likeEscapeBrackets( $sql ) );
    }

    public function testMSAccessWritesBracketsAndDropsTheClause()
    {
        $this->assertSame( "SELECT id FROM t WHERE name LIKE 'it''s [%] [[]x]%' AND id > 1",
                           expMSAccessDialect::translate( "SELECT id FROM t WHERE name LIKE 'it''s !% [x]%' ESCAPE '!' AND id > 1" ) );
        $this->assertSame( "SELECT id FROM t WHERE name NOT LIKE 'a%'",
                           expMSAccessDialect::translate( "SELECT id FROM t WHERE name NOT LIKE 'a%' ESCAPE '!'" ) );
    }

    public function testCouchbaseRewritesToBackslash()
    {
        $tokens = expCouchSQLLexer::tokenize( "name LIKE 'a!%b%' ESCAPE '!'", false );
        $rewritten = expCouchbaseDialect::likeEscapeToBackslash( $tokens );
        $strings = array();
        foreach ( $rewritten as $token )
            if ( $token[0] === 'str' )
                $strings[] = $token[2];
        $this->assertSame( array( 'a\\%b%', '\\' ), $strings );
    }

    public function testLikeFilterPatternsMatchOnSQLite()
    {
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $db = new SQLite3( ':memory:' );
        $db->exec( "CREATE TABLE t ( name TEXT )" );
        foreach ( array( 'a[b]c', '50% off', 'snake_case', 'snakeXcase', 'wow!', "it's" ) as $name )
            $db->exec( "INSERT INTO t VALUES ( '" . SQLite3::escapeString( $name ) . "' )" );
        $match = function ( $value ) use ( $db )
        {
            $pattern = SQLite3::escapeString( eZContentObjectTreeNode::likeFilterPattern( $value ) );
            $result = $db->query( "SELECT name FROM t WHERE name LIKE '$pattern' ESCAPE '!' ORDER BY name" );
            $names = array();
            while ( $row = $result->fetchArray( SQLITE3_ASSOC ) )
                $names[] = $row['name'];
            return $names;
        };
        $this->assertSame( array( 'a[b]c' ), $match( 'a[b]*' ) );
        $this->assertSame( array( '50% off' ), $match( '50%*' ) );
        $this->assertSame( array( 'snakeXcase', 'snake_case' ), $match( 'snake_case' ) );
        $this->assertSame( array( 'snake_case' ), $match( 'snake\\_case' ) );
        $this->assertSame( array( 'wow!' ), $match( '*!' ) );
        $this->assertSame( array( "it's" ), $match( "it's" ) );
    }
}
