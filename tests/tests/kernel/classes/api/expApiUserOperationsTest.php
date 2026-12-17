<?php
/**
 * The set users (doc/eng-us/headless/users.md) without a database: valid descriptors that only read and name their
 * problems, the set registered and off, only user/hygiene and never a public request, the filters of the page with
 * e-mail addresses only for role/assign, the shapes, no password, hash or account key read, the field rule applied,
 * and the bridged group roles deprecated in favour of the set.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiUserTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiUserOperationsTest extends PHPUnit\Framework\TestCase
{
    const ALL = array( 'users.get', 'users.groups', 'users.list' );

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiUserOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'users.' ) === 0; } ) );
        sort( $ids );
        return $ids;
    }

    /** An account as expUserHygiene::enrich() makes it */
    protected static function account()
    {
        return array( 'id' => 42, 'login' => 'jane', 'email' => 'jane@example.com', 'name' => 'Jane Doe', 'enabled' => true, 'has_key' => false,
                      'failed_attempts' => 0, 'locked' => false, 'login_count' => 7, 'last_visit' => gmmktime( 10, 0, 0, 12, 5, 2026 ), 'object' => 'published',
                      'node_id' => 61, 'groups' => array( array( 'node_id' => 12, 'name' => 'Editors' ) ), 'roles' => array( 'Editor' ),
                      'shared_email' => 2, 'shared_login' => 1, 'idle_days' => 0, 'unactivated' => false, 'orphaned' => false, 'states' => array( 'active' ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( self::ALL, self::ids( $catalogue ) );
        $this->assertContains( 'expApiUserOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'users', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'users.' ) !== 0 )
                continue;
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
            $this->assertSame( 'query', $operation['kind'], "$id only reads" );
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'usersGet', $document['paths']['/users/{id}']['get']['operationId'] );
        $this->assertSame( 'usersGroups', $document['paths']['/users/groups']['get']['operationId'] );
        $this->assertSame( 'usersList', $document['paths']['/users']['get']['operationId'] );
    }

    public function testTheGroupsAreNeverTakenForAnId()
    {
        $names = array_keys( expApiOperationRestController::routes( self::catalogue() ) );
        $this->assertLessThan( array_search( 'expApiOperation_users_id', $names, true ), array_search( 'expApiOperation_users_groups', $names, true ) );
    }

    public function testOnlyUserHygieneAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiUserTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiUserTestUser( array( 'content/read' => 'yes', 'content/edit' => 'yes', 'user/login' => 'yes' ) ), false ) ),
                           'an editor without the page Check user accounts' );
        $admin = new expApiUserTestUser( array( 'user/hygiene' => 'yes' ) );
        $this->assertSame( self::ALL, self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ), 'a public read key never' );
    }

    public function testTheFiltersOfThePage()
    {
        $filters = expApiUserOperations::filters( array(), true );
        $this->assertSame( 'all', $filters['filter'] );
        $this->assertSame( 'name', $filters['sort'] );
        $this->assertSame( 'asc', $filters['order'] );
        $this->assertSame( 25, $filters['limit'] );
        $this->assertSame( expUserHygiene::DEFAULT_DAYS, $filters['days'] );

        $filters = expApiUserOperations::filters( array( 'filter' => 'unactivated', 'sort' => 'lastLogin', 'order' => 'desc', 'limit' => 100, 'groupNodeId' => 12,
                                                         'q' => "  jane\x01 ", 'days' => 30 ), false );
        $this->assertSame( 'unactivated', $filters['filter'], 'the console\'s filter, kept' );
        $this->assertSame( 'last_visit', $filters['sort'] );
        $this->assertSame( 'desc', $filters['order'] );
        $this->assertSame( 100, $filters['limit'] );
        $this->assertSame( 12, $filters['group'] );
        $this->assertSame( 'jane', $filters['q'], 'searched as the page searches' );
        $this->assertSame( 30, $filters['days'] );

        $this->assertNull( expApiUserOperations::filters( array( 'filter' => 'duplicate_email' ), false ), 'which accounts share an address is about their addresses' );
        $this->assertNull( expApiUserOperations::filters( array( 'sort' => 'email' ), false ) );
        $this->assertSame( 'email', expApiUserOperations::filters( array( 'sort' => 'email' ), true )['sort'] );
        $this->assertSame( 'duplicate_email', expApiUserOperations::filters( array( 'filter' => 'duplicate_email' ), true )['filter'] );
        foreach ( expApiUserOperations::SORTS as $sort )
            $this->assertArrayHasKey( $sort, expUserHygiene::SORTS, "$sort is an order of the page" );
    }

    public function testShapes()
    {
        $catalogue = self::catalogue();
        $summary = expApiUserOperations::summary( self::account(), true );
        $this->assertSame( 'jane@example.com', $summary['email'] );
        $this->assertSame( 2, $summary['sharedEmail'] );
        $this->assertSame( '2026-12-05T10:00:00Z', $summary['lastLogin'] );
        $this->assertSame( array( array( 'nodeId' => 12, 'name' => 'Editors' ) ), $summary['groups'] );
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/UsersSummary' ) );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $summary ), true ), $schema ) );

        $hidden = expApiUserOperations::summary( self::account(), false );
        $this->assertNull( $hidden['email'], 'no address without role/assign' );
        $this->assertNull( $hidden['sharedEmail'] );

        $never = self::account();
        $never['last_visit'] = false;
        $never['idle_days'] = false;
        $never['node_id'] = 0;
        $never['login_count'] = 0;
        $never['states'] = array( 'never' );
        $never = expApiUserOperations::summary( $never, false );
        $this->assertNull( $never['lastLogin'] );
        $this->assertNull( $never['idleDays'] );
        $this->assertNull( $never['mainNodeId'] );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $never ), true ), $schema ) );

        $this->assertNull( expApiUserOperations::limitation( '', '' ) );
        $this->assertSame( array( 'identifier' => 'Subtree', 'value' => '/1/2/' ), expApiUserOperations::limitation( 'Subtree', '/1/2/' ) );

        $user = $summary + array( 'maxLogin' => null, 'created' => '2026-12-05T10:00:00Z', 'modified' => null,
                                  'roleAssignments' => array( array( 'roleId' => 2, 'name' => 'Editor', 'via' => 'group', 'groupId' => 13, 'groupName' => 'Editors',
                                                                     'limitation' => array( 'identifier' => 'Section', 'value' => '1' ) ),
                                                              array( 'roleId' => 1, 'name' => 'Anonymous', 'via' => 'user', 'groupId' => null, 'groupName' => null, 'limitation' => null ) ),
                                  'fields' => array( array( 'identifier' => 'first_name', 'name' => 'First name', 'datatype' => 'ezstring', 'value' => 'Jane' ) ) );
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/UsersUser' ) );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $user ), true ), $schema ) );
        $user['fields'] = null;
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $user ), true ), $schema ), 'no fields without content/read' );

        foreach ( array( array( 'enabled' => false, 'unactivated' => true, 'locked' => true, 'object' => 'none', 'login_count' => 0 ),
                         array( 'enabled' => false, 'unactivated' => false, 'locked' => false, 'object' => 'draft', 'login_count' => 1 ),
                         array( 'enabled' => true, 'locked' => false, 'object' => 'published', 'orphaned' => true, 'login_count' => 1 ),
                         array( 'enabled' => true, 'locked' => false, 'object' => 'published', 'login_count' => 1 ) ) as $account )
        {
            foreach ( expUserHygiene::states( $account ) as $state )
                $this->assertContains( $state, expApiUserOperations::STATES, "the page's state $state is in the enum" );
        }
    }

    public function testNoPasswordHashOrAccountInternals()
    {
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/classes/api/sets/expapiuseroperations.php' );
        $this->assertDoesNotMatchRegularExpression( '/password_hash|password_hash_type|ezuser_accountkey|hash_key|ezsession|passkey/i',
                                                    preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', $source ), 'no password, hash, account key, session or passkey' );
        $this->assertStringContainsString( '$call->showsField(', $source );
        $this->assertSame( array( 'ezuser', 'ezpassword', 'sevenxauthentication2fa' ), expApiUserOperations::NEVER_DATATYPES, 'the account, a password, the two-factor setup' );
        $this->assertStringContainsString( '->canRead()', $source, 'fields only for a requester who may read the object' );
    }

    public function testTheBridgedGroupRolesAreDeprecatedForTheSet()
    {
        $superseded = ( new expApiEzjscoreBridge( null, array() ) )->superseded();
        $ids = self::ids( self::catalogue() );
        foreach ( $superseded as $function => $operation )
        {
            if ( strpos( $operation, 'users.' ) === 0 )
                $this->assertContains( $operation, $ids, "$function points to an operation of the set" );
        }
        $this->assertSame( 'users.groups', $superseded['expusergroup::rolesOf'] );
        $this->assertArrayNotHasKey( 'expusergroup::tree', $superseded, 'open to every signed-in user: not the same audience' );
        $this->assertArrayNotHasKey( 'expuser::count', $superseded, 'open to every signed-in user: not the same audience' );
    }
}

?>
