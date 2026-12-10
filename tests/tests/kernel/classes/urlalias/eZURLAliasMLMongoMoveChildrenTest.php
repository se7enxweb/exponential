<?php
/**
 * File containing the eZURLAliasMLMongoMoveChildrenTest class
 *
 * eZURLAliasML::storePath() on the MongoDB driver moves the rows below the old entries of an action with the same
 * collision rules as for the SQL drivers: a placeholder that gives way hands the rows below it on, and an old ID that
 * a live entry of another action shares keeps its rows. The driver is an in-memory stand-in that keeps the table as an
 * array, answers the $match operators storePath() uses, and enforces the (parent, text_md5) key: an update that would
 * create a duplicate returns false. There is no database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZURLAliasMLMongoMoveChildrenTestDB extends eZDBInterface
{
    /** @var array[] the rows of ezurlalias_ml */
    public $rows = array();

    /** @var string[] the methods called, in order */
    public $called = array();

    /** @var bool make the next mongoUpdateMany() that moves rows fail */
    public $failNextUpdate = false;

    private $lastID = 1000;

    public function __construct()
    {
        // No connection; the parent constructor would read connection parameters
        $this->IsConnected = true;
    }

    function databaseName() { return 'mongo'; }
    function escapeString( $str ) { return addslashes( (string)$str ); }
    function begin() { return true; }
    function commit() { return true; }
    function rollback() { return true; }
    function transactionCounter() { return 0; }

    function arrayQuery( $sql, $params = array(), $server = false ) { $this->called[] = __FUNCTION__; return array(); }
    function query( $sql, $server = false ) { $this->called[] = __FUNCTION__; return true; }
    function bitAnd( $arg1, $arg2 ) { $this->called[] = __FUNCTION__; return "($arg1 & $arg2)"; }
    function bitOr( $arg1, $arg2 ) { $this->called[] = __FUNCTION__; return "($arg1 | $arg2)"; }

    function nextAtomicID( $counterName, $seedTable = null, $seedColumn = 'id' ) { return ++$this->lastID; }
    function nextSeqID( $table, $column ) { return ++$this->lastID; }

    function insert( $table, $doc )
    {
        if ( $this->find( $doc['parent'], $doc['text_md5'] ) !== null )
            return false;
        $this->rows[] = $doc;
        return true;
    }

    function upsert( $table, $filter, $doc )
    {
        foreach ( $this->rows as $index => $row )
        {
            if ( $this->matches( $row, $filter ) )
            {
                $this->rows[$index] = array_merge( $row, $doc );
                return true;
            }
        }
        return $this->insert( $table, $doc );
    }

    function mongoUpdateOne( $table, $filter, $update )
    {
        return $this->update( $filter, $update, true );
    }

    function mongoUpdateMany( $table, $filter, $update )
    {
        if ( $this->failNextUpdate and isset( $update['$set']['parent'] ) )
        {
            $this->failNextUpdate = false;
            return false;
        }
        return $this->update( $filter, $update, false );
    }

    function deleteWhere( $table, $filter )
    {
        foreach ( $this->rows as $index => $row )
        {
            if ( $this->matches( $row, $filter ) )
                unset( $this->rows[$index] );
        }
        $this->rows = array_values( $this->rows );
        return true;
    }

    function aggregate( $table, $pipeline = array() )
    {
        $rows = $this->rows;
        foreach ( $pipeline as $stage )
        {
            if ( isset( $stage['$match'] ) )
            {
                $filter = $stage['$match'];
                $rows = array_values( array_filter( $rows, function ( $row ) use ( $filter ) { return $this->matches( $row, $filter ); } ) );
            }
            elseif ( isset( $stage['$sort'] ) )
            {
                $sort = $stage['$sort'];
                usort( $rows, function ( $a, $b ) use ( $sort )
                {
                    foreach ( $sort as $field => $direction )
                    {
                        $cmp = $a[$field] <=> $b[$field];
                        if ( $cmp !== 0 ) return $cmp * $direction;
                    }
                    return 0;
                } );
            }
            elseif ( isset( $stage['$limit'] ) )
            {
                $rows = array_slice( $rows, 0, (int)$stage['$limit'] );
            }
            elseif ( isset( $stage['$project'] ) )
            {
                $fields = array_keys( array_filter( $stage['$project'], function ( $on ) { return $on; } ) );
                $rows = array_map( function ( $row ) use ( $fields )
                {
                    return array_intersect_key( $row, array_flip( $fields ) );
                }, $rows );
            }
            else
            {
                throw new Exception( 'aggregate(): unsupported stage ' . implode( ',', array_keys( $stage ) ) );
            }
        }
        return $rows;
    }

    public function methods()
    {
        return $this->called;
    }

    /**
     * The row with the key, or null
     */
    public function find( $parent, $textMD5 )
    {
        foreach ( $this->rows as $row )
        {
            if ( (int)$row['parent'] === (int)$parent and (string)$row['text_md5'] === (string)$textMD5 )
                return $row;
        }
        return null;
    }

    private function update( $filter, $update, $onlyOne )
    {
        foreach ( array_keys( $this->rows ) as $index )
        {
            if ( !$this->matches( $this->rows[$index], $filter ) )
                continue;
            $changed = array_merge( $this->rows[$index], $update['$set'] );
            // The key (parent, text_md5) is unique
            foreach ( $this->rows as $other => $row )
            {
                if ( $other !== $index and (int)$row['parent'] === (int)$changed['parent'] and (string)$row['text_md5'] === (string)$changed['text_md5'] )
                    return false;
            }
            $this->rows[$index] = $changed;
            if ( $onlyOne )
                break;
        }
        return true;
    }

    private function matches( array $row, array $filter )
    {
        foreach ( $filter as $field => $condition )
        {
            if ( $field === '$or' )
            {
                $any = false;
                foreach ( $condition as $alternative )
                    $any = $any || $this->matches( $row, $alternative );
                if ( !$any ) return false;
                continue;
            }
            $value = $row[$field] ?? null;
            if ( is_array( $condition ) and array_key_exists( '$ne', $condition ) )
            {
                if ( (string)$value === (string)$condition['$ne'] ) return false;
            }
            elseif ( is_array( $condition ) and array_key_exists( '$in', $condition ) )
            {
                if ( !in_array( (string)$value, array_map( 'strval', $condition['$in'] ), true ) ) return false;
            }
            elseif ( is_array( $condition ) and array_key_exists( '$nin', $condition ) )
            {
                if ( in_array( (string)$value, array_map( 'strval', $condition['$nin'] ), true ) ) return false;
            }
            elseif ( is_array( $condition ) and array_key_exists( '$bitsAnySet', $condition ) )
            {
                if ( ( (int)$value & (int)$condition['$bitsAnySet'] ) === 0 ) return false;
            }
            elseif ( is_array( $condition ) )
            {
                throw new Exception( 'match: unsupported condition on ' . $field );
            }
            elseif ( (string)$value !== (string)$condition )
            {
                return false;
            }
        }
        return true;
    }
}

class eZURLAliasMLMongoMoveChildrenTest extends PHPUnit\Framework\TestCase
{
    private $previousDB;
    private $charset;
    private $db;
    private $eng;
    private $nor;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        $this->charset = $GLOBALS['eZTextCodecInternalCharsetReal'] ?? null;
        $GLOBALS['eZTextCodecInternalCharsetReal'] = 'utf-8';
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'WordSeparator', 'dash' );
        ezpINIHelper::setINISetting( 'site.ini', 'URLTranslator', 'TransformationGroup', 'urlalias' );
        unset( $GLOBALS['eZCharTransform_wordSeparator'] );
        $this->previousDB = $GLOBALS['eZDBGlobalInstance'] ?? null;
        $this->db = new eZURLAliasMLMongoMoveChildrenTestDB();
        eZDB::setInstance( $this->db );
        $this->eng = new eZContentLanguage( array( 'id' => 2, 'locale' => 'eng-GB', 'name' => 'English', 'disabled' => 0 ) );
        $this->nor = new eZContentLanguage( array( 'id' => 4, 'locale' => 'nor-NO', 'name' => 'Norsk', 'disabled' => 0 ) );
    }

    protected function tearDown(): void
    {
        $GLOBALS['eZDBGlobalInstance'] = $this->previousDB;
        $GLOBALS['eZTextCodecInternalCharsetReal'] = $this->charset;
        ezpINIHelper::restoreINISettings();
        unset( $GLOBALS['eZCharTransform_wordSeparator'] );
        parent::tearDown();
    }

    public function testRenameOntoAPlaceholderPathKeepsTheAliasesBelowIt()
    {
        $this->alias( 'b/c/x', 'eznode:3', $this->eng );
        $node = $this->stored( 'a', 'eznode:1', $this->eng );
        $this->stored( 'c', 'eznode:2', $this->eng, $node );

        $this->assertTrue( $this->store( 'b', 'eznode:1', $this->eng )['status'] );

        $this->assertPlaceholderPathIsReplaced();
    }

    public function testMoveUnderAPlaceholderPathKeepsTheAliasesBelowIt()
    {
        $this->alias( 'b/c/x', 'eznode:4', $this->eng );
        $parent = $this->stored( 'q', 'eznode:1', $this->eng );
        $node = $this->stored( 'b', 'eznode:2', $this->eng, $parent );
        $this->stored( 'c', 'eznode:3', $this->eng, $node );

        $this->assertTrue( $this->store( 'b', 'eznode:2', $this->eng )['status'] );

        $this->assertSame( 1, $this->rowCount( 'eznode:4' ), 'the custom alias is still there' );
        $this->assertPlaceholderPathIsReplaced( 'eznode:2', 'eznode:3', 'eznode:4' );
    }

    public function testHistoryIDTakenOverByAnotherActionKeepsItsRows()
    {
        $target = $this->stored( 't', 'eznode:1', $this->eng );

        // The node's current entry below the target; its old entry (history, ID 10) in the first language is
        // shared with the live entry of another action in the second language, a row hangs below that ID.
        $this->row( 50, 50, $target, 6, 'x', 'eznode:2' );
        $this->row( 10, 50, 0, 2, 'n-first', 'eznode:2' );
        $this->row( 10, 10, 0, 4, 'n-second', 'eznode:3' );
        $this->row( 11, 11, 10, 4, 'child', 'eznode:4' );

        $this->assertTrue( $this->store( 'x-new', 'eznode:2', $this->nor, $target )['status'] );

        $this->assertSame( 10, $this->parentOf( 'eznode:4' ), 'the row below the other action stays' );
    }

    public function testFailedMoveReturnsADatabaseError()
    {
        $node = $this->stored( 'a', 'eznode:1', $this->eng );
        $this->stored( 'c', 'eznode:2', $this->eng, $node );
        $other = $this->stored( 'q', 'eznode:3', $this->eng );

        $this->db->failNextUpdate = true;
        $result = $this->store( 'z', 'eznode:1', $this->eng, $other );

        $this->assertSame( eZURLAliasML::DB_ERROR, $result['status'] );
    }

    /**
     * After the node took the path b: no placeholder is left, the child is below the node and the custom alias
     * below the child, and no SQL went to the driver.
     */
    private function assertPlaceholderPathIsReplaced( $nodeAction = 'eznode:1', $childAction = 'eznode:2', $aliasAction = 'eznode:3' )
    {
        $this->assertSame( 0, $this->rowCount( 'nop:' ), 'no placeholder is left' );
        $nodeRows = $this->rowsOf( $nodeAction, true );
        $this->assertCount( 1, $nodeRows );
        $node = $nodeRows[0];
        $this->assertSame( 0, (int)$node['parent'] );
        $this->assertSame( md5( 'b' ), $node['text_md5'] );

        $child = $this->rowsOf( $childAction, true );
        $this->assertCount( 1, $child );
        $this->assertSame( (int)$node['id'], (int)$child[0]['parent'], 'the child is below the node' );

        $alias = $this->rowsOf( $aliasAction, true );
        $this->assertCount( 1, $alias );
        $this->assertSame( (int)$child[0]['id'], (int)$alias[0]['parent'], 'the custom alias is below the child' );

        foreach ( array( 'arrayQuery', 'query', 'bitAnd', 'bitOr' ) as $sql )
            $this->assertNotContains( $sql, $this->db->methods(), "no $sql() on MongoDB" );
    }

    private function store( $path, $action, $language, $rootID = false )
    {
        return eZURLAliasML::storePath( $path, $action, $language, false, false, $rootID );
    }

    private function stored( $path, $action, $language, $rootID = false )
    {
        $this->assertTrue( $this->store( $path, $action, $language, $rootID )['status'] );
        $rows = $this->rowsOf( $action, true, (int)$language->attribute( 'id' ) );
        $this->assertCount( 1, $rows, "'$action' has one entry in the language" );
        return (int)$rows[0]['id'];
    }

    /**
     * Stores a custom alias without redirect and returns the ID of its row.
     */
    private function alias( $path, $action, $language )
    {
        $result = eZURLAliasML::storePath( $path, $action, $language, true, false, false, true, false, true, false );
        $this->assertTrue( $result['status'] );
        return (int)$result['element']->attribute( 'id' );
    }

    private function row( $id, $link, $parent, $langMask, $text, $action )
    {
        $this->db->rows[] = array( 'id' => $id, 'link' => $link, 'parent' => $parent, 'lang_mask' => $langMask,
                                   'text' => $text, 'text_md5' => md5( $text ), 'action' => $action,
                                   'action_type' => 'eznode', 'is_alias' => 0, 'is_original' => $id === $link ? 1 : 0,
                                   'alias_redirects' => 1 );
    }

    private function rowsOf( $action, $current, $languageID = null )
    {
        return array_values( array_filter( $this->db->rows, function ( $row ) use ( $action, $current, $languageID )
        {
            return $row['action'] === $action
                and ( !$current or (int)$row['is_original'] === 1 )
                and ( $languageID === null or ( (int)$row['lang_mask'] & $languageID ) !== 0 );
        } ) );
    }

    private function rowCount( $action )
    {
        return count( $this->rowsOf( $action, false ) );
    }

    private function parentOf( $action )
    {
        $rows = $this->rowsOf( $action, false );
        $this->assertCount( 1, $rows );
        return (int)$rows[0]['parent'];
    }
}
