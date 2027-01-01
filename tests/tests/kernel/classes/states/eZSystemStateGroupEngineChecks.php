<?php
/**
 * The state groups of the system: the built-in lock group is found under both of its names, "ez_lock" and "ibexa_lock".
 * The checks run on every engine the same way: SQLite in process (eZSystemStateGroupSqliteTest), MySQL and PostgreSQL
 * (eZSystemStateGroupDatabaseTest), MongoDB (eZSystemStateGroupMongoDBTest). Each gives a connection with the kernel
 * schema and the clean data. Besides the lock group there are two groups of the site: "sg_review" and "ibexa_review".
 *
 *  SG-1 the lock group is the system's, the two others are not; its name is reserved
 *  SG-2 no role limit for it, also when a stored list still has one
 *  SG-3 its states are not in the list of states for a policy
 *  SG-4 nobody assigns its states: with all rights, and with a policy that has a limit
 *  SG-5 the column "Locked" and the status badge say that an object is locked
 *  SG-6 the moderation does not offer its states
 *  SG-7 a policy that is already limited to its states gives the same access under both names: reading, editing, lists
 *  SG-8 the page that edits such a policy shows the limit "ibexa_lock" with its states, and saving keeps it; it goes
 *       when "Any" is chosen, and a policy without it is not offered it
 *  SG-9 the same for its states in the limit "NewState"
 *  SG-10 a migration finds the lock group and its states by either name, limits a role by the name the group has here,
 *        and makes no second lock group
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/migration/expMigrationRunnerEngineChecks.php';

trait eZSystemStateGroupEngineChecks
{
    use expMigrationRunnerEngineChecks;

    public static function lockNames()
    {
        return array( 'ez_lock' => array( 'ez_lock' ), 'ibexa_lock' => array( 'ibexa_lock' ) );
    }

    /** The two groups of the site, with one state each: 9001 and 9002 */
    private function fillGroups()
    {
        foreach ( array( 9001 => 'sg_review', 9002 => 'ibexa_review' ) as $id => $identifier )
        {
            foreach ( array( "INSERT INTO ezcobj_state_group ( id, default_language_id, identifier, language_mask ) VALUES ( $id, 2, '$identifier', 3 )",
                             "INSERT INTO ezcobj_state_group_language ( contentobject_state_group_id, description, language_id, real_language_id, name ) VALUES ( $id, '', 3, 2, 'Group $id' )",
                             "INSERT INTO ezcobj_state ( id, default_language_id, group_id, identifier, language_mask, priority ) VALUES ( $id, 2, $id, 'draft', 3, 0 )",
                             "INSERT INTO ezcobj_state_language ( contentobject_state_id, description, language_id, name ) VALUES ( $id, '', 3, 'State $id' )" ) as $sql )
                $this->assertNotFalse( eZDB::instance()->query( $sql ), $sql );
        }
    }

    /** Gives the lock group of the clean data (2, with the states 1 and 2) this name */
    private function nameLock( $name )
    {
        $this->assertNotFalse( eZDB::instance()->query( "UPDATE ezcobj_state_group SET identifier = '$name' WHERE id = 2" ) );
        $this->forget();
        $group = eZContentObjectStateGroup::fetchByIdentifier( $name );
        $this->assertInstanceOf( 'eZContentObjectStateGroup', $group );
        $this->assertSame( 2, (int)$group->attribute( 'id' ) );
        return $group;
    }

    private function forget()
    {
        $this->cachedLimitations()->setValue( null, null );
        eZContentObject::clearCache();
    }

    private function cachedLimitations()
    {
        $property = new ReflectionProperty( 'eZContentObjectStateGroup', 'limitationsCache' );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        return $property;
    }

    private static function ids( $list )
    {
        $ids = array_map( 'intval', array_values( $list ) );
        sort( $ids );
        return $ids;
    }

    /** SG-1 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testTheLockGroupIsTheSystems( $name )
    {
        $this->assertTrue( $this->nameLock( $name )->isInternal() );
        $this->assertFalse( eZContentObjectStateGroup::fetchByIdentifier( 'sg_review' )->isInternal() );
        $this->assertFalse( eZContentObjectStateGroup::fetchByIdentifier( 'ibexa_review' )->isInternal() );

        foreach ( array( $name => false, 'ibexa_locks' => true ) as $identifier => $valid )
        {
            $group = new eZContentObjectStateGroup( array( 'identifier' => $identifier ) );
            $languages = eZContentLanguage::fetchList();
            $group->translationByLocale( reset( $languages )->attribute( 'locale' ) )->setAttribute( 'name', 'New' );
            $messages = array();
            $this->assertSame( $valid, $group->isValid( $messages ), $identifier . ': ' . implode( ' ', $messages ) );
            if ( !$valid )
                $this->assertStringContainsString( 'reserved', implode( ' ', $messages ) );
        }
    }

    /** SG-2 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testNoRoleLimitForIt( $name )
    {
        $this->nameLock( $name );
        eZExpiryHandler::instance()->setTimestamp( 'state-limitations', time() + 1 );
        $expected = array( 'StateGroup_ibexa_review', 'StateGroup_sg_review' );
        $keys = array_keys( eZContentObjectStateGroup::limitations() );
        sort( $keys );
        $this->assertSame( $expected, $keys );

        // the file as an earlier release stored it, with the lock group in it
        eZExpiryHandler::instance()->setTimestamp( 'state-limitations', time() - 10 );
        $stored = eZContentObjectStateGroup::limitations() + array( "StateGroup_$name" => array( 'name' => "StateGroup_$name", 'values' => array() ) );
        $file = new eZPHPCreator( eZSys::cacheDirectory(), 'statelimitations_' . md5( eZDB::instance()->DB ) . '.php', '', array( 'clustering' => 'statelimitations' ) );
        $file->addVariable( 'state_limitations', $stored );
        $file->store();
        $this->cachedLimitations()->setValue( null, null );
        $keys = array_keys( eZContentObjectStateGroup::limitations() );
        sort( $keys );
        $this->assertSame( $expected, $keys, 'from the stored list' );
    }

    /** SG-3 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testItsStatesAreNotForAPolicy( $name )
    {
        $this->nameLock( $name );
        $this->assertSame( array( 'ibexa_review/draft', 'sg_review/draft' ), array_column( eZContentObjectState::limitationList(), 'name' ) );
    }

    /** SG-4 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testNobodyAssignsItsStates( $name )
    {
        $this->nameLock( $name );
        $object = eZContentObject::fetch( 1 );
        $all = new eZSystemStateGroupTestUser( array( 'accessWord' => 'yes' ) );
        $this->assertSame( array( 9001, 9002 ), self::ids( $object->allowedAssignStateIDList( $all ) ) );

        // with a limited policy the states that the object has now are in the list as well
        $own = self::ids( $object->attribute( 'state_id_array' ) );
        $section = new eZSystemStateGroupTestUser( array( 'accessWord' => 'limited', 'policies' => array( 'p' => array( 'Section' => array( $object->attribute( 'section_id' ) ) ) ) ) );
        $this->assertSame( self::ids( array_unique( array_merge( array( 9001, 9002 ), $own ) ) ), self::ids( $object->allowedAssignStateIDList( $section ) ) );
        $this->assertNotContains( $own === array( 1 ) ? 2 : 1, self::ids( $object->allowedAssignStateIDList( $section ) ) );

        $groups = array_map( function ( $row ) { return $row['group']->attribute( 'identifier' ); }, $object->allowedAssignStateList( $all ) );
        sort( $groups );
        $this->assertSame( array( 'ibexa_review', 'sg_review' ), $groups );
    }

    /** SG-5 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testALockedObjectIsShownAsLocked( $name )
    {
        $this->nameLock( $name );
        $column = ( new ReflectionClass( 'expSubitemsObjectColumn' ) )->newInstanceWithoutConstructor();
        $locked = new ReflectionMethod( 'expSubitemsObjectColumn', 'fieldLocked' );
        if ( PHP_VERSION_ID < 80100 )
            $locked->setAccessible( true );
        foreach ( array( 1 => false, 2 => true ) as $state => $expected )
        {
            $this->assertNotFalse( eZDB::instance()->query( 'DELETE FROM ezcobj_state_link WHERE contentobject_id = 1' ) );
            $this->assertNotFalse( eZDB::instance()->query( "INSERT INTO ezcobj_state_link ( contentobject_id, contentobject_state_id ) VALUES ( 1, $state )" ) );
            eZContentObject::clearCache();
            $node = eZContentObjectTreeNode::fetch( 2 );
            $this->assertSame( array( $name . ( $expected ? '/locked' : '/not_locked' ) ), $node->attribute( 'object' )->stateIdentifierArray() );
            $this->assertSame( $expected, $locked->invoke( $column, $node ) );

            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'node', $node );
            $html = $tpl->fetch( 'file:' . self::runnerRoot() . '/design/standard/templates/subitems/columns/statusbadge.tpl' );
            $this->assertStringContainsString( $expected ? 'exp-subitems-badge-locked' : 'exp-subitems-badge-visible', $html );
        }
    }

    /** SG-6 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testTheModerationDoesNotOfferIt( $name )
    {
        $this->nameLock( $name );
        $groups = array_column( expModerationAdmin::stateChoices(), 'group' );
        sort( $groups );
        $this->assertSame( array( 'Group 9001', 'Group 9002' ), $groups );
    }

    /** Gives object 1, the content root, one state of the lock group: 1 not locked, 2 locked */
    private function setLockState( $state )
    {
        $this->assertNotFalse( eZDB::instance()->query( 'DELETE FROM ezcobj_state_link WHERE contentobject_id = 1' ) );
        $this->assertNotFalse( eZDB::instance()->query( "INSERT INTO ezcobj_state_link ( contentobject_id, contentobject_state_id ) VALUES ( 1, $state )" ) );
        eZContentObject::clearCache();
    }

    /** SG-7 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testALimitedPolicyGivesTheSameAccess( $name )
    {
        $this->nameLock( $name );
        $before = eZUser::currentUser();
        $policies = array( 'p' => array( "StateGroup_$name" => array( '1' ) ) );
        $user = new eZSystemStateGroupTestUser( array( 'accessWord' => 'limited', 'policies' => $policies ) );
        try
        {
            foreach ( array( 1 => 1, 2 => 0 ) as $state => $allowed )
            {
                $this->setLockState( $state );
                eZUser::setCurrentlyLoggedInUser( $user, 14, eZUser::NO_SESSION_REGENERATE );
                foreach ( array( 'read', 'edit' ) as $function )
                    $this->assertSame( $allowed, (int)eZContentObject::fetch( 1 )->checkAccess( $function ), "$function, state $state" );
                $parameters = array( 'Limitation' => $policies, 'Depth' => 1, 'DepthOperator' => 'eq', 'AttributeFilter' => array( array( 'node_id', '=', 2 ) ) );
                $this->assertSame( $allowed, (int)eZContentObjectTreeNode::subTreeCountByNodeID( $parameters, 1 ), "list, state $state" );
            }
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $before, $before->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
    }

    /** The view role/policyedit with these fields sent; the result of the view */
    private function policyEdit( $policyID, array $post = array() )
    {
        $http = eZHTTPTool::instance();
        $saved = $_POST;
        foreach ( $post as $name => $value )
            $http->setPostVariable( $name, $value );
        try
        {
            return eZModule::exists( 'role' )->run( 'policyedit', array( $policyID ) );
        }
        finally
        {
            $_POST = $saved;
        }
    }

    /** The limits of the only policy of a role */
    private function limits( $roleID )
    {
        $limits = array();
        $policies = eZPersistentObject::fetchObjectList( eZPolicy::definition(), null, array( 'role_id' => $roleID, 'original_id' => 0 ) );
        $this->assertCount( 1, $policies );
        foreach ( eZPolicyLimitation::fetchByPolicyID( $policies[0]->attribute( 'id' ) ) as $limitation )
            $limits[$limitation->attribute( 'identifier' )] = self::ids( $limitation->allValues() );
        ksort( $limits );
        return array( (int)$policies[0]->attribute( 'id' ), $limits );
    }

    /** SG-8 */
    public function testEditingAPolicyKeepsTheLimit()
    {
        $this->nameLock( 'ibexa_lock' );
        $role = eZRole::create( 'State groups' );
        $role->store();
        $id = (int)$role->attribute( 'id' );
        $role->appendPolicy( 'content', 'read', array( 'StateGroup_ibexa_lock' => array( 1 ), 'Section' => array( 1 ) ) );
        list( $policyID, $limits ) = $this->limits( $id );
        $expected = array( 'Section' => array( 1 ), 'StateGroup_ibexa_lock' => array( 1 ) );
        $this->assertSame( $expected, $limits );

        $stored = eZPolicyLimitation::fetchByIdentifier( $policyID, 'StateGroup_ibexa_lock' );
        $this->assertSame( array( 'Not locked' ), array_column( $stored->allValuesAsArrayWithNames(), 'Name' ) );

        $page = $this->policyEdit( $policyID );
        $this->assertMatchesRegularExpression( '#name="StateGroup_ibexa_lock\[\]".*?<option value="1"[^>]*selected="selected"[^>]*>\s*Not locked#s', $page['content'] );

        // what the browser sends for the page as it is
        $this->policyEdit( $policyID, array( 'UpdatePolicy' => '1', 'Section' => array( '1' ), 'StateGroup_ibexa_lock' => array( '1' ) ) );
        list( $policyID, $limits ) = $this->limits( $id );
        $this->assertSame( $expected, $limits, 'saved as it was' );

        $this->policyEdit( $policyID, array( 'UpdatePolicy' => '1', 'Section' => array( '1' ), 'StateGroup_ibexa_lock' => array( '-1' ) ) );
        list( $policyID, $limits ) = $this->limits( $id );
        $this->assertSame( array( 'Section' => array( 1 ) ), $limits, '"Any" takes it away' );

        $page = $this->policyEdit( $policyID );
        $this->assertStringContainsString( 'name="Section[]"', $page['content'] );
        $this->assertStringNotContainsString( 'StateGroup_ibexa_lock', $page['content'] );
        $this->assertStringContainsString( 'StateGroup_ibexa_review', $page['content'] );
    }

    public static function newStates()
    {
        return array( 'lock states only' => array( 'ibexa_lock', array( 1, 2 ), array( 1, 2 ) ),
                      'one lock state' => array( 'ibexa_lock', array( 2 ), array( 2 ) ),
                      'a lock state and another' => array( 'ibexa_lock', array( 1, 9001 ), array( 1, 9001 ) ),
                      'no lock state' => array( 'ibexa_lock', array( 9001 ), array( 9001 ) ),
                      'ez_lock: not in the list, as before' => array( 'ez_lock', array( 1, 9001 ), array( 9001 ) ) );
    }

    /** SG-9: the states that a policy allows to assign */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'newStates' )]
    public function testEditingAPolicyKeepsTheNewStates( $name, array $stored, array $kept )
    {
        $this->nameLock( $name );
        // the page saves only what the user could grant
        $before = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        try
        {
            $role = eZRole::create( 'New states' );
            $role->store();
            $id = (int)$role->attribute( 'id' );
            $role->appendPolicy( 'state', 'assign', array( 'NewState' => $stored ) );
            list( $policyID ) = $this->limits( $id );
            $limitation = eZPolicyLimitation::fetchByIdentifier( $policyID, 'NewState' );
            $this->assertSame( $kept, self::ids( array_column( $limitation->allValuesAsArrayWithNames(), 'value' ) ), 'with their names' );

            // the page offers the states of the site and the lock states that the policy has, and those of the policy are chosen
            list( $offered, $chosen ) = $this->newStateOptions( $policyID );
            $this->assertSame( self::ids( array_unique( array_merge( $kept, array( 9001, 9002 ) ) ) ), $offered );
            $this->assertSame( $kept, $chosen );

            // what the browser sends for the page as it is, and a lock state that the policy does not have
            $other = array_diff( array( 1, 2 ), $stored );
            $this->policyEdit( $policyID, array( 'UpdatePolicy' => '1', 'NewState' => array_map( 'strval', array_merge( $chosen, $other ) ) ) );
            $edited = $policyID;
            list( $policyID, $limits ) = $this->limits( $id );
            $this->assertNotSame( $edited, $policyID, 'the page saved the policy: a saved policy has a new id' );
            $this->assertSame( array( 'NewState' => $kept ), $limits, 'saved as it was' );

            $this->policyEdit( $policyID, array( 'UpdatePolicy' => '1', 'NewState' => array( '-1' ) ) );
            list( $policyID, $limits ) = $this->limits( $id );
            $this->assertSame( array(), $limits, '"Any" takes it away' );
            $this->assertSame( array( array( 9001, 9002 ), array() ), $this->newStateOptions( $policyID ) );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $before, $before->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
    }

    /** The states in the list "NewState" of the page of a policy, and the chosen ones (without "Any") */
    private function newStateOptions( $policyID )
    {
        $page = $this->policyEdit( $policyID );
        $this->assertSame( 1, preg_match( '#<select[^>]*name="NewState\[\]".*?</select>#s', $page['content'], $select ) );
        preg_match_all( '#<option value="(\d+)"([^>]*)>#', $select[0], $options, PREG_SET_ORDER );
        $chosen = array_filter( $options, function ( $option ) { return strpos( $option[2], 'selected' ) !== false; } );
        return array( self::ids( array_column( $options, 1 ) ), self::ids( array_column( $chosen, 1 ) ) );
    }

    /** SG-10 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'lockNames' )]
    public function testAMigrationFindsItByEitherName( $name )
    {
        $this->nameLock( $name );
        foreach ( array( 'ez_lock', 'ibexa_lock' ) as $written )
        {
            $this->assertSame( 2, expMigrationIdentifier::find( 'state_group', $written ) );
            $this->assertSame( 1, expMigrationIdentifier::find( 'state', "$written/not_locked" ) );
            $this->assertSame( 2, expMigrationIdentifier::find( 'state', "$written/locked" ) );
            $this->assertSame( array( "StateGroup_$name" => array( 1 ) ), expMigrationStepRole::limitationValues( array( "StateGroup_$written" => 'not_locked' ) ) );
        }
        $this->assertSame( 9002, expMigrationIdentifier::find( 'state_group', 'ibexa_review' ) );
        $this->assertNull( expMigrationIdentifier::find( 'state_group', 'ez_review' ), 'only the lock group has two names' );
        $this->assertSame( array( 'StateGroup_ibexa_review' => array( 9002 ) ), expMigrationStepRole::limitationValues( array( 'StateGroup_ibexa_review' => 'draft' ) ) );

        $number = count( eZContentObjectStateGroup::fetchByOffset( false, false ) );
        $other = eZContentObjectStateGroup::otherLockIdentifier( $name );
        $step = new expMigrationStepObjectStateGroup();
        foreach ( array( 'create', 'ensure' ) as $mode )
        {
            $file = array( 'mode' => $mode, 'identifier' => $other, 'name' => 'Lock', 'states' => array( array( 'identifier' => 'locked', 'name' => 'Locked' ) ) );
            $this->assertNotEmpty( $step->validate( $file ) );
            // the identifier of a step can come from a step before it, which only the run knows
            try
            {
                $step->apply( $file, null );
                $this->fail( "$mode made a second lock group" );
            }
            catch ( RuntimeException $e )
            {
                $this->assertStringContainsString( 'reserved', $e->getMessage() );
            }
        }
        $this->assertCount( $number, eZContentObjectStateGroup::fetchByOffset( false, false ) );
    }
}

/** A user with the access to state/assign that the test gives it */
class eZSystemStateGroupTestUser extends eZUser
{
    /** @var array */
    private $access;

    public function __construct( array $access )
    {
        parent::__construct( array( 'contentobject_id' => 14, 'login' => 'state_group_test' ) );
        $this->access = $access;
    }

    function hasAccessTo( $module, $function = false )
    {
        return $this->access;
    }
}
