<?php
/**
 * The default states of a new object, in a process that runs while another one adds a state group (an upgrade beside a
 * worker). SQLite in memory with the tables of kernel/sql/sqlite/schema.sql.
 *
 *  DS-01  the first object made after the group exists has its default state, with one more statement per new object
 *  DS-02  an object without a state of the group is refused by a policy limited to a state of it, and allowed once
 *         exp:adddefaultstates --apply has given it the default
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expObjectDefaultStatesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** SQLite that records its statements */
class expObjectDefaultStatesTestDB extends eZSQLite3DB
{
    public $log = array();

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->log[] = $sql;
        return parent::arrayQuery( $sql, $params, $server );
    }
}

/** may edit content that is not held */
class expObjectDefaultStatesTestUser extends eZUser
{
    function hasAccessTo( $module, $function = false )
    {
        return array( 'accessWord' => 'limited', 'policies' => array( 'p_1' => array( 'StateGroup_review_hold' => array( 21 ) ) ) );
    }

    function isAnonymous()
    {
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expObjectDefaultStatesTest extends PHPUnit\Framework\TestCase
{
    /** @var expObjectDefaultStatesTestDB */
    private $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( !extension_loaded( 'sqlite3' ) )
            $this->markTestSkipped( 'SQLite3 extension is not loaded' );
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $GLOBALS['eZUserGlobalInstance_'] = new expObjectDefaultStatesTestUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) );
        $this->db = new expObjectDefaultStatesTestDB( array(
            'server' => '', 'port' => '', 'user' => '', 'password' => '', 'database' => ':memory:',
            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '',
            'slave_database' => '', 'socket' => false, 'charset' => 'utf-8', 'is_internal_charset' => true,
            'builtin_encoding' => false, 'connect_retries' => 0, 'use_persistent_connection' => 'disabled' ) );
        foreach ( explode( ";\n", (string)file_get_contents( 'kernel/sql/sqlite/schema.sql' ) ) as $sql )
            if ( preg_match( '/^\s*CREATE /im', $sql ) )
                $this->db->query( $sql );
        eZDB::setInstance( $this->db );
        $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 2, 'eng-US', 'eng-US', 0 )" );
        $name = serialize( array( 'eng-US' => 'Page', 'always-available' => 'eng-US' ) );
        $this->db->query( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name, initial_language_id, language_mask, serialized_name_list ) VALUES ( 90, 0, 'page', '<title>', 2, 3, '$name' )" );
        $this->db->query( "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, placement, can_translate, serialized_name_list )
                           VALUES ( 501, 0, 90, 'title', 'ezstring', 1, 1, '$name' )" );
        $this->group( 2, 'ez_lock', array( 11 => 'not_locked', 12 => 'locked' ) );
        eZContentLanguage::expireCache();
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-US' ) );
        eZContentLanguage::fetchList();
    }

    protected function tearDown(): void
    {
        // the list of languages is in a file too, which the next test would read
        eZContentLanguage::expireCache();
    }

    /** A state group as another process stores it: this one is not told */
    private function group( $id, $identifier, array $states )
    {
        $this->db->query( "INSERT INTO ezcobj_state_group ( id, identifier, default_language_id, language_mask ) VALUES ( $id, '$identifier', 2, 3 )" );
        $priority = 0;
        foreach ( $states as $stateID => $state )
        {
            $this->db->query( "INSERT INTO ezcobj_state ( id, group_id, identifier, default_language_id, language_mask, priority ) VALUES ( $stateID, $id, '$state', 2, 3, $priority )" );
            $priority++;
        }
    }

    private function create()
    {
        return (int)eZContentClass::fetch( 90 )->instantiateIn( 'eng-US', 14, 1 )->attribute( 'id' );
    }

    private function states( $objectID )
    {
        $rows = $this->db->arrayQuery( "SELECT contentobject_state_id AS id FROM ezcobj_state_link WHERE contentobject_id = $objectID ORDER BY contentobject_state_id" );
        return array_map( 'intval', array_column( $rows, 'id' ) );
    }

    /** DS-01 */
    public function testAnObjectMadeAfterTheGroupHasItsDefaultState()
    {
        $this->assertSame( array( 11 ), $this->states( $this->create() ) );
        $this->group( 3, 'review_hold', array( 21 => 'not_held', 22 => 'held' ) );
        $this->db->log = array();
        $id = $this->create();
        $this->assertCount( 1, preg_grep( '/FROM\s+ezcobj_state\b/', $this->db->log ), 'the default states are read once for a new object' );
        $this->assertSame( array( 11, 21 ), $this->states( $id ) );
    }

    /** DS-02 */
    public function testAnObjectWithoutAStateIsRefusedUntilItHasTheDefault()
    {
        $id = $this->create();
        $this->group( 3, 'review_hold', array( 21 => 'not_held', 22 => 'held' ) );
        $edit = function () use ( $id ) {
            eZContentObject::clearCache();
            return (int)eZContentObject::fetch( $id )->checkAccess( 'edit' );
        };
        $this->assertSame( array( 11 ), $this->states( $id ) );
        $this->assertSame( 0, $edit(), 'no state of the group: the policy for content that is not held does not allow it' );

        $command = '\\Exponential\\Command\\Kernel\\Adddefaultstates';
        $command::apply( $this->db, $command::plan( $this->db ) );
        $this->assertSame( array( 11, 21 ), $this->states( $id ) );
        $this->assertSame( 1, $edit() );
    }
}
