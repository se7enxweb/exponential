<?php
/**
 * The set roles (doc/eng-us/headless/roles.md) without a database: valid descriptors that only read and name their
 * problems, the set registered and off, only the policy role/* and never a public request, the shapes of an assignment
 * and a limitation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiRoleTestUser extends eZUser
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
class expApiRoleOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiRoleOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'roles.' ) === 0; } ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'roles.assignments', 'roles.get', 'roles.list' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiRoleOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'roles', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'roles.' ) === 0 )
            {
                $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
                $this->assertSame( 'query', $operation['kind'], "$id only reads" );
            }
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'rolesAssignments', $document['paths']['/roles/{id}/assignments']['get']['operationId'] );
    }

    public function testOnlyTheRoleModuleAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiRoleTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiRoleTestUser( array( 'content/read' => 'yes', 'url/*' => 'yes' ) ), false ) ) );
        $admin = new expApiRoleTestUser( array( 'role/*' => 'yes' ) );
        $this->assertSame( array( 'roles.assignments', 'roles.get', 'roles.list' ), self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ), 'a public read key never' );
    }

    public function testShapes()
    {
        $catalogue = self::catalogue();
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/RolesAssignment' ) );
        $whole = expApiRoleOperations::assignmentShape( eZRole::assignmentRow( 12, 30, '', '', 'Editors' ) );
        $this->assertSame( array( 'id' => 30, 'contentId' => 12, 'name' => 'Editors', 'limitation' => null, 'limitationValue' => null ), $whole );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $whole, $schema ) );
        $subtree = expApiRoleOperations::assignmentShape( eZRole::assignmentRow( 12, 31, 'Subtree', '/1/2/60/', 'Editors' ) );
        $this->assertSame( array( 'Subtree', '/1/2/60/' ), array( $subtree['limitation'], $subtree['limitationValue'] ) );
        $gone = expApiRoleOperations::assignmentShape( eZRole::assignmentRow( 99, 32, '', '', null ) );
        $this->assertNull( $gone['contentId'] );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $gone, $schema ) );
        $this->assertSame( array( 'identifier' => 'Class', 'values' => array( '2', '16' ) ), expApiRoleOperations::limitationShape( 'Class', array( 2, '16', 2 ) ) );
    }
}

?>
