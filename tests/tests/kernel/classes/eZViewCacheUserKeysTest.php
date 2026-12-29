<?php
/**
 * The parts of a view cache key that come from the user: each user gets the page a fresh rendering gives, whoever
 * asked first, and users whose policies do not depend on who they are keep the keys they had.
 *
 * Runs on a SQLite database of its own with the clean data and a temporary VarDir below the system temp directory.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
class eZViewCacheUserKeysTest extends PHPUnit\Framework\TestCase
{
    const ADMIN = 14;

    private $db;
    private $dir;
    private $number = 0;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 4 );
        $this->dir = sys_get_temp_dir() . '/view-cache-keys-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir . '/var/cache', 0777, true );
        eZINI::instance()->setVariable( 'FileSettings', 'VarDir', $this->dir . '/var' );
        eZINI::instance()->setVariable( 'FileSettings', 'CacheDir', 'cache' );
        eZINI::instance()->setVariable( 'FileSettings', 'CacheVarDir', '' );
        eZINI::instance()->setVariable( 'FileSettings', 'ExpiryDir', '' );
        $this->assertStringStartsWith( realpath( sys_get_temp_dir() ), realpath( $this->dir . '/var/cache' ) );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => eZSiteAccess::TYPE_DEFAULT );
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'the clean data loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        eZRole::expireCache();
        $this->signIn( self::ADMIN );
    }

    protected function tearDown(): void
    {
        expGraphQLEventListener::reset();
        if ( $this->db )
            $this->db->close();
        if ( $this->dir !== null && strpos( $this->dir, sys_get_temp_dir() ) === 0 )
            eZDir::recursiveDelete( $this->dir );
        parent::tearDown();
    }

    private function signIn( $userID )
    {
        eZContentObject::clearCache();
        foreach ( array_keys( $GLOBALS ) as $name )
            if ( strpos( $name, 'eZUserGlobalInstance_' ) === 0 )
                unset( $GLOBALS[$name] );
        $user = eZUser::fetch( $userID );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::setCurrentlyLoggedInUser( $user, $userID, eZUser::NO_SESSION_REGENERATE );
        return $user;
    }

    /** @return eZContentObject */
    private function publish( $class, $parentNodeID, $ownerID = self::ADMIN )
    {
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => $parentNodeID, 'class_identifier' => $class,
                      'creator_id' => $ownerID, 'section_id' => 1,
                      'attributes' => array( $class === 'user' ? 'first_name' : 'name' => $class . ++$this->number ) ) );
        $this->assertInstanceOf( 'eZContentObject', $object );
        return $object;
    }

    private function user( $groupNodeID )
    {
        $id = (int)$this->publish( 'user', $groupNodeID )->attribute( 'id' );
        $this->db->query( "DELETE FROM ezuser WHERE contentobject_id = $id" );
        $this->db->query( "DELETE FROM ezuser_setting WHERE user_id = $id" );
        $this->db->query( "INSERT INTO ezuser ( contentobject_id, email, login, password_hash, password_hash_type ) VALUES ( $id, 'u$id@example.com', 'u$id', '', 2 )" );
        $this->db->query( "INSERT INTO ezuser_setting ( user_id, is_enabled, max_login ) VALUES ( $id, 1, 0 )" );
        return $id;
    }

    /** A role with one read policy of these limitations */
    private function role( array $limitation )
    {
        $role = eZRole::create( 'role' . ++$this->number );
        $role->store();
        $role->appendPolicy( 'content', 'read', $limitation );
        return $role;
    }

    private function viewKeys( $userID, $nodeID, $tweak = 'ignore_discountlist' )
    {
        return eZNodeviewfunctions::generateViewCacheFile( $this->signIn( $userID ), $nodeID, 0, false, 'eng-GB', 'full', false, false, $tweak );
    }

    /** What the user gets: 'page' or 'refused'; with $fresh rendered without a cache */
    private function see( $userID, $nodeID, $fresh = false, $tweak = 'ignore_discountlist' )
    {
        $file = $this->viewKeys( $userID, $nodeID, $tweak );
        $tpl = $this->createStub( 'eZTemplate' );
        $tpl->method( 'fetch' )->willReturn( 'page' );
        $tpl->method( 'variable' )->willReturn( false );
        $tpl->method( 'hasVariable' )->willReturn( false );
        $module = $this->createStub( 'eZModule' );
        $module->method( 'handleError' )->willReturn( array( 'content' => 'refused' ) );
        $args = array( 'NodeID' => $nodeID, 'Module' => $module, 'tpl' => $tpl, 'LanguageCode' => false, 'ViewMode' => 'full', 'Offset' => 0,
                       'ini' => eZINI::instance(), 'viewParameters' => array(), 'collectionAttributes' => false, 'validation' => array() );
        if ( $fresh )
        {
            $result = eZNodeviewfunctions::contentViewGenerate( false, $args );
            return $result['content']['content'];
        }
        $result = eZClusterFileHandler::instance( $file['cache_path'] )->processCache( array( 'eZNodeviewfunctions', 'contentViewRetrieve' ),
                                                                                      array( 'eZNodeviewfunctions', 'contentViewGenerate' ), null, null, $args );
        $this->assertFileExists( $file['cache_path'], 'the page is in the cache' );
        return $result['content'];
    }

    /** @return array( who may read, who may not, the node, the user's own profile ) */
    private function set( $case )
    {
        $base = (int)$this->publish( 'user_group', 5 )->attribute( 'main_node_id' );
        $a = $this->publish( 'user_group', $base );
        $b = $this->publish( 'user_group', $base );
        $may = $this->user( (int)$a->attribute( 'main_node_id' ) );
        $other = $this->user( (int)( $case === 'own profile' || $case === 'Owner' ? $a : $b )->attribute( 'main_node_id' ) );
        $baseID = (int)eZContentObjectTreeNode::fetch( $base )->attribute( 'contentobject_id' );
        $owner = $case === 'Group' ? $this->user( (int)$a->attribute( 'main_node_id' ) ) : ( $case === 'assignments' ? self::ADMIN : $may );
        $nodeID = $case === 'own profile' ? (int)eZContentObject::fetch( $may )->attribute( 'main_node_id' )
                                          : (int)$this->publish( 'folder', 2, $owner )->attribute( 'main_node_id' );
        if ( $case === 'assignments' )
        {
            // the same two roles and the same limit, but on the other role; the assignment without a limit comes first
            // for both, so that the lists of the limits are the same
            $folders = $this->role( array( 'Class' => array( 1 ) ) );
            $users = $this->role( array( 'Class' => array( 4 ) ) );
            $folders->assignToUser( $may );
            $users->assignToUser( $may, 'subtree', 5 );
            $users->assignToUser( $other );
            $folders->assignToUser( $other, 'subtree', 5 );
        }
        else
            $this->role( array( $case === 'Owner' ? 'Owner' : 'Group' => array( 1 ) ) )->assignToUser( $baseID );
        eZRole::expireCache();
        eZUser::cleanupCache();
        return array( $may, $other, $nodeID );
    }

    public static function cases()
    {
        $cases = array();
        foreach ( array( 'Group', 'Owner', 'own profile', 'assignments' ) as $case )
            foreach ( array( 'reader first' => true, 'reader last' => false ) as $order => $readerFirst )
                foreach ( array( 'true', 'false' ) as $rightsCache )
                    $cases["$case, $order, rights cache $rightsCache"] = array( $case, $readerFirst, $rightsCache );
        return $cases;
    }

    #[DataProvider( 'cases' )]
    public function testEachUserGetsTheirPage( $case, $readerFirst, $rightsCache )
    {
        eZINI::instance()->setVariable( 'RoleSettings', 'EnableCaching', $rightsCache );
        list( $may, $other, $nodeID ) = $this->set( $case );
        $this->assertSame( 'page', $this->see( $may, $nodeID, true ), 'the first user may read' );
        $this->assertSame( 'refused', $this->see( $other, $nodeID, true ), 'the second may not' );
        $tweak = getenv( 'VIEW_CACHE_TWEAK' ) ?: 'ignore_discountlist';
        $got = array();
        foreach ( $readerFirst ? array( $may, $other ) : array( $other, $may ) as $id )
            $got[$id === $may ? 'may' : 'other'] = $this->see( $id, $nodeID, false, $tweak );
        ksort( $got );
        $this->assertSame( array( 'may' => 'page', 'other' => 'refused' ), $got );
        $anonymous = (int)eZUser::anonymousId();
        $this->assertSame( $this->see( $anonymous, $nodeID, true ), $this->see( $anonymous, $nodeID, false, $tweak ), 'the anonymous user' );
    }

    /** A policy without the limitations Owner and Group, and one with them beside a policy that allows everything */
    public static function unchangedCases()
    {
        return array(
            'unlimited' => array( array( array() ), '' ),
            'section' => array( array( array( 'Section' => array( 1 ) ) ), '' ),
            'assignment below a node' => array( array( array( 'Class' => array( 1 ) ) ), 'subtree' ),
            'owner beside unlimited' => array( array( array( 'Owner' => array( 1 ) ), array() ), '' ),
            'group beside unlimited' => array( array( array( 'Group' => array( 1 ) ), array() ), '' ),
        );
    }

    #[DataProvider( 'unchangedCases' )]
    public function testOtherUsersKeepTheirKeys( array $policies, $limit )
    {
        $id = $this->user( (int)$this->publish( 'user_group', 5 )->attribute( 'main_node_id' ) );
        $roles = array();
        foreach ( $policies as $policy )
        {
            $role = $this->role( $policy );
            $role->assignToUser( $id, $limit, $limit === '' ? '' : 2 );
            $roles[] = (string)$role->attribute( 'id' );
        }
        eZRole::expireCache();
        foreach ( array( 'true', 'false' ) as $rightsCache )
        {
            eZINI::instance()->setVariable( 'RoleSettings', 'EnableCaching', $rightsCache );
            eZUser::cleanupCache();
            $file = $this->viewKeys( $id, 2 );
            $keys = array( 2, 'full', 'eng-GB', 0, false, implode( '.', $roles ), $limit === '' ? '' : '/1/2/', eZSys::indexFile() );
            $this->assertSame( md5( implode( '-', $keys ) ), $file['cache_hash'], "rights cache $rightsCache" );
            $keys = array( 2, 'full', 'eng-GB', 0, false, eZSys::indexFile() );
            $file = $this->viewKeys( $id, 2, 'ignore_userroles;ignore_userlimitedlist;ignore_discountlist' );
            $this->assertSame( md5( implode( '-', $keys ) ), $file['cache_hash'], "without roles and assignments, rights cache $rightsCache" );
        }
    }

    public function testTheUserStaysInTheKeyWithEachTweak()
    {
        list( $may, $other, $nodeID ) = $this->set( 'Group' );
        foreach ( array( '', 'ignore_userroles', 'ignore_userlimitedlist', 'ignore_userroles;ignore_userlimitedlist' ) as $tweak )
        {
            $tweak .= ';ignore_discountlist';
            $this->assertNotSame( $this->viewKeys( $may, $nodeID, $tweak )['cache_hash'], $this->viewKeys( $other, $nodeID, $tweak )['cache_hash'], $tweak );
        }
    }

    public function testAnotherGroupGivesAnotherKey()
    {
        list( $may, $other, $nodeID ) = $this->set( 'Group' );
        $this->assertSame( 'page', $this->see( $may, $nodeID ) );
        $from = (int)eZContentObject::fetch( $may )->attribute( 'main_node' )->attribute( 'parent_node_id' );
        $to = (int)eZContentObject::fetch( $other )->attribute( 'main_node' )->attribute( 'parent_node_id' );
        $this->db->query( "UPDATE ezcontentobject_tree SET parent_node_id = $to WHERE contentobject_id = $may AND parent_node_id = $from" );
        eZUser::purgeUserCacheByUserId( $may );
        $this->assertSame( 'refused', $this->see( $may, $nodeID ) );
    }

    public function testAPolicyForEmbeddingCounts()
    {
        $base = $this->publish( 'user_group', 5 );
        $ids = array( $this->user( (int)$base->attribute( 'main_node_id' ) ), $this->user( (int)$base->attribute( 'main_node_id' ) ) );
        $role = $this->role( array( 'Section' => array( 1 ) ) );
        $role->appendPolicy( 'content', 'view_embed', array( 'Owner' => array( 1 ) ) );
        $role->assignToUser( (int)$base->attribute( 'id' ) );
        eZRole::expireCache();
        $this->assertNotSame( $this->viewKeys( $ids[0], 2 )['cache_hash'], $this->viewKeys( $ids[1], 2 )['cache_hash'] );
    }

    /** Two users, a page both may read and a folder beside it that only the first may read */
    private function menuSet()
    {
        $shared = $this->publish( 'folder', 2 );
        $page = $this->publish( 'folder', (int)$shared->attribute( 'main_node_id' ) );
        $hidden = $this->publish( 'folder', 2 );
        $id = $this->user( (int)$this->publish( 'user_group', 5 )->attribute( 'main_node_id' ) );
        $this->role( array( 'Node' => array( 2 ) ) )->assignToUser( $id );
        $this->role( array( 'Subtree' => array( $shared->attribute( 'main_node' )->attribute( 'path_string' ) ) ) )->assignToUser( $id );
        eZRole::expireCache();
        eZUser::cleanupCache();
        return array( $id, (int)$page->attribute( 'main_node_id' ), $shared->attribute( 'name' ), $hidden->attribute( 'name' ) );
    }

    public static function menuTemplates()
    {
        return array( 'simplified tree menu' => array( 'standard', 'design:simplified_treemenu/simplified_treemenu.tpl' ),
                      'plain page layout' => array( 'plain', 'design:pagelayout.tpl' ) );
    }

    #[DataProvider( 'menuTemplates' )]
    public function testMenusShowWhatTheUserMayRead( $design, $template )
    {
        eZINI::instance()->setVariable( 'DesignSettings', 'SiteDesign', $design );
        eZINI::instance()->setVariable( 'TemplateSettings', 'TemplateCache', 'enabled' );
        list( $id, $nodeID, $shared, $hidden ) = $this->menuSet();
        foreach ( array( self::ADMIN => true, $id => false ) as $userID => $seesAll )
        {
            $this->signIn( $userID );
            eZTemplate::resetInstance();
            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'node', false );
            $tpl->setVariable( 'uri_string', 'content/view/full/' . $nodeID );
            $tpl->setVariable( 'module_result', array( 'node_id' => $nodeID, 'content' => '', 'path' => array(), 'uri' => '/content/view/full/' . $nodeID ) );
            $tpl->setVariable( 'site', array( 'http_equiv' => array( 'Content-language' => 'en-GB' ), 'title' => 'Site', 'meta' => array(), 'page_title' => '', 'redirect' => false, 'design' => $design ) );
            $html = $tpl->fetch( $template );
            $this->assertStringContainsString( $shared, $html, "user $userID sees the shared folder" );
            if ( $seesAll )
                $this->assertStringContainsString( $hidden, $html );
            else
                $this->assertStringNotContainsString( $hidden, $html );
        }
    }

    public function testAnOwnerInAnotherGroup()
    {
        list( $may, $other, $nodeID ) = $this->set( 'Group' );
        $owner = eZContentObject::fetch( (int)eZContentObjectTreeNode::fetch( $nodeID )->attribute( 'object' )->attribute( 'owner_id' ) );
        $groupB = (int)eZContentObject::fetch( $other )->attribute( 'main_node' )->attribute( 'parent_node_id' );
        $this->assertSame( array( 'page', 'refused' ), array( $this->see( $may, $nodeID ), $this->see( $other, $nodeID ) ) );
        $this->signIn( self::ADMIN );
        sleep( 1 );
        $this->assertTrue( eZContentObjectTreeNodeOperations::move( (int)$owner->attribute( 'main_node_id' ), $groupB ) );
        $this->assertSame( array( 'refused', 'page' ), array( $this->see( $may, $nodeID ), $this->see( $other, $nodeID ) ) );
    }
}
