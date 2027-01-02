<?php
/**
 * eZPersistentObject::fetchUndefinedColumns() on a connection that translates the names of columns, without a database.
 * Its rows have a renamed column under both names. The name the definition does not have is no unknown column: written
 * back, it would overwrite the field.
 *
 *  TC-01 a renamed version and a renamed id are left out, a column of the other system is kept
 *  TC-02 a row with renamed columns only has nothing to keep
 *  TC-03 a column "status" on a connection that translates nothing is kept
 *  TC-04 nothing is kept when the connection does not answer the question for the names
 *  TC-05 a table without other columns costs one query
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** Opens the protected helper to the test. */
class eZPersistentObjectTranslatedColumnsTestObject extends eZPersistentObject
{
    public static function unknown( array $fields )
    {
        $def = array( 'name' => 'eztranslated', 'fields' => array_fill_keys( $fields, array( 'datatype' => 'integer' ) ) );
        return array_column( self::fetchUndefinedColumns( $def, array( 'id' => 7 ) ), 'unknown' );
    }
}

/** A connection with one row per entry of $rows; $names (new name => name of the field) is added to every row it returns. */
class eZPersistentObjectTranslatedColumnsTestDB extends eZNullDB
{
    public $rows = array();
    public $names = array();
    public $answers = true;
    public $queries = array();

    public function __construct()
    {
    }

    public function databaseName()
    {
        return 'sqlite';
    }

    public function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->queries[] = $sql;
        $rows = $this->rows;
        if ( strpos( $sql, 'SELECT *' ) !== 0 )
        {
            if ( !$this->answers )
                return false;
            preg_match_all( '/(\d+) AS (\w+)/', substr( $sql, 0, strpos( $sql, ' FROM ' ) ), $m );
            $rows = array( array_combine( $m[2], $m[1] ) );
        }
        foreach ( $rows as $index => $row )
            foreach ( $this->names as $new => $old )
                if ( array_key_exists( $new, $row ) && !array_key_exists( $old, $row ) )
                    $rows[$index][$old] = $row[$new];
        return $rows;
    }
}

class eZPersistentObjectTranslatedColumnsTest extends PHPUnit\Framework\TestCase
{
    const FIELDS = array( 'id', 'version', 'contentclass_id' );
    const NAMES = array( 'content_type_id' => 'contentclass_id', 'status' => 'version' );

    private $before;
    private $db;

    protected function setUp(): void
    {
        $this->before = $GLOBALS['eZDBGlobalInstance'] ?? null;
        $this->db = new eZPersistentObjectTranslatedColumnsTestDB();
        eZDB::setInstance( $this->db );
    }

    protected function tearDown(): void
    {
        $GLOBALS['eZDBGlobalInstance'] = $this->before;
    }

    /** TC-01 */
    public function testARenamedFieldIsNoUnknownColumn()
    {
        $this->db->names = self::NAMES;
        $this->db->rows = array( array( 'id' => 7, 'status' => 1, 'content_type_id' => 3, 'is_thumbnail' => 1 ),
                                 array( 'id' => 8, 'status' => 0, 'content_type_id' => 3, 'is_thumbnail' => null ) );
        $this->assertSame( array( array( 'is_thumbnail' => 1 ), array( 'is_thumbnail' => null ) ),
                           eZPersistentObjectTranslatedColumnsTestObject::unknown( self::FIELDS ) );
    }

    /** TC-02 */
    public function testOnlyRenamedFields()
    {
        $this->db->names = self::NAMES;
        $this->db->rows = array( array( 'id' => 7, 'status' => 1, 'content_type_id' => 3 ) );
        $this->assertSame( array(), eZPersistentObjectTranslatedColumnsTestObject::unknown( self::FIELDS ) );
    }

    /** TC-03 */
    public function testTheSameNameWithoutTranslation()
    {
        $this->db->rows = array( array( 'id' => 7, 'version' => 1, 'contentclass_id' => 3, 'status' => 1 ) );
        $this->assertSame( array( array( 'status' => 1 ) ), eZPersistentObjectTranslatedColumnsTestObject::unknown( self::FIELDS ) );
    }

    /** TC-04 */
    public function testNoAnswer()
    {
        $this->db->names = self::NAMES;
        $this->db->answers = false;
        $this->db->rows = array( array( 'id' => 7, 'status' => 1, 'content_type_id' => 3, 'is_thumbnail' => 1 ) );
        $this->assertSame( array(), eZPersistentObjectTranslatedColumnsTestObject::unknown( self::FIELDS ) );
    }

    /** TC-05 */
    public function testNoOtherColumns()
    {
        $this->db->rows = array( array( 'id' => 7, 'version' => 1, 'contentclass_id' => 3 ) );
        $this->assertSame( array(), eZPersistentObjectTranslatedColumnsTestObject::unknown( self::FIELDS ) );
        $this->assertCount( 1, $this->db->queries );
    }
}
