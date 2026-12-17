<?php
/**
 * The set links (doc/eng-us/headless/links.md) without a database: valid descriptors that name their problems, the
 * set registered and off, only the policy url/* and never a public request, the shape of a link, the list parameters.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiLinkTestUser extends eZUser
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
class expApiLinkOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiLinkOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'links.' ) === 0; } ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'links.get', 'links.list', 'links.setValid' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiLinkOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'links', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'links.' ) === 0 )
                $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'linksSetValid', $document['paths']['/links/{id}']['patch']['operationId'] );
    }

    public function testOnlyTheUrlManagementAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiLinkTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiLinkTestUser( array( 'content/read' => 'yes' ) ), false ) ) );
        $editor = new expApiLinkTestUser( array( 'url/*' => 'yes' ) );
        $this->assertSame( array( 'links.get', 'links.list', 'links.setValid' ), self::ids( $catalogue->visibleTo( $editor, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $editor, true ) ), 'a public read key never' );
    }

    public function testShapesAndParameters()
    {
        $link = expApiLinkOperations::linkShape( array( 'id' => '7', 'url' => 'https://example.com/', 'is_valid' => '0', 'last_checked' => '0', 'modified' => '1767225600' ) );
        $this->assertSame( array( 'id' => 7, 'url' => 'https://example.com/', 'valid' => false, 'lastChecked' => null, 'modified' => '2026-01-01T00:00:00+00:00' ), $link );
        $catalogue = self::catalogue();
        $this->assertSame( array(), expJsonSchemaValidator::validate( $link, $catalogue->resolvable( $catalogue->operation( 'links.setValid' )['output'] ) ) );
        $this->assertSame( array( 'only_published' => true, 'as_object' => false, 'sort' => 'address' ), expApiLinkOperations::listParameters( array() ) );
        $this->assertSame( array( 'only_published' => true, 'as_object' => false, 'sort' => 'checked', 'is_valid' => false, 'last_checked' => 'never', 'search' => 'example' ),
                           expApiLinkOperations::listParameters( array( 'sort' => 'checked', 'valid' => false, 'checked' => 'never', 'q' => ' example ' ) ) );
    }
}

?>
