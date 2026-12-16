<?php
/**
 * The set contentclasses (doc/eng-us/headless/content-classes.md) without a database: valid descriptors that only read
 * and name their problems, the set registered and off, only class/* and never a public request, the pure shapes, no
 * path of the contract's own /classes, and the bridged class functions deprecated in favour of the set.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiContentClassTestUser extends eZUser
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
class expApiContentClassOperationsTest extends PHPUnit\Framework\TestCase
{
    const ALL = array( 'contentclasses.datatypes', 'contentclasses.get', 'contentclasses.groups', 'contentclasses.list' );

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiContentClassOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'contentclasses.' ) === 0; } ) );
        sort( $ids );
        return $ids;
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( self::ALL, self::ids( $catalogue ) );
        $this->assertContains( 'expApiContentClassOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'contentclasses', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'contentclasses.' ) !== 0 )
                continue;
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
            $this->assertSame( 'query', $operation['kind'], "$id only reads" );
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'contentclassesGet', $document['paths']['/contentclasses/{id}']['get']['operationId'] );
        $this->assertSame( 'contentclassesGroups', $document['paths']['/contentclasses/groups']['get']['operationId'] );
        $this->assertArrayHasKey( '/classes', $document['paths'], 'the contract\'s own classes stay where they are' );
    }

    public function testAFixedPathIsNeverTakenByTheIdOfTheSet()
    {
        $names = array_keys( expApiOperationRestController::routes( self::catalogue() ) );
        $this->assertLessThan( array_search( 'expApiOperation_contentclasses_id', $names, true ), array_search( 'expApiOperation_contentclasses_groups', $names, true ) );
        $this->assertLessThan( array_search( 'expApiOperation_contentclasses_id', $names, true ), array_search( 'expApiOperation_contentclasses_datatypes', $names, true ) );
        $paths = array( '/a/{id}', '/a/{id}/b', '/a/x', '/a/sessions/{id}', '/a/sessions/revoke-others', '/b' );
        usort( $paths, array( 'expApiOperationRestController', 'routeOrder' ) );
        $this->assertSame( array( '/a/sessions/revoke-others', '/a/sessions/{id}', '/a/x', '/a/{id}', '/a/{id}/b', '/b' ), $paths );
    }

    public function testOnlyTheClassModuleAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiContentClassTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiContentClassTestUser( array( 'content/read' => 'yes', 'content/edit' => 'yes' ) ), false ) ),
                           'an editor without the class module' );
        $admin = new expApiContentClassTestUser( array( 'class/*' => 'yes' ) );
        $this->assertSame( self::ALL, self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ), 'a public read key never' );
    }

    public function testShapes()
    {
        for ( $field = 1; $field <= 13; $field++ )
            $this->assertSame( eZContentObjectTreeNode::sortFieldName( $field ), expApiContentClassOperations::sortFieldName( $field ), "sort field $field as the kernel names it" );
        $this->assertNull( expApiContentClassOperations::sortFieldName( 99 ) );
        $this->assertSame( array( 'eng-GB' => 'Article', 'ger-DE' => 'Artikel' ),
                           expApiContentClassOperations::translations( array( 'ger-DE' => 'Artikel', 'eng-GB' => 'Article', 'nor-NO' => '', 'always-available' => 'eng-GB' ) ) );
        $this->assertSame( '{}', json_encode( expApiContentClassOperations::translations( array( 'always-available' => 'eng-GB' ) ) ), 'an object, never a list' );
        $this->assertNull( expApiContentClassOperations::category( '' ) );
        $this->assertSame( 'meta', expApiContentClassOperations::category( 'meta' ) );
        $this->assertNull( expApiContentClassOperations::userId( 0 ) );
        $this->assertSame( 14, expApiContentClassOperations::userId( '14' ) );
        $this->assertSame( '2026-12-05T10:00:00Z', expApiContentClassOperations::time( gmmktime( 10, 0, 0, 12, 5, 2026 ) ) );

        $catalogue = self::catalogue();
        $attribute = array( 'id' => 152, 'identifier' => 'title', 'datatype' => 'ezstring', 'name' => 'Title', 'names' => array( 'eng-GB' => 'Title' ),
                            'description' => null, 'descriptions' => new stdClass(), 'placement' => 1, 'category' => null, 'required' => true,
                            'searchable' => true, 'translatable' => true, 'informationCollector' => false, 'inApi' => true );
        $class = array( 'id' => 2, 'identifier' => 'article', 'remoteId' => 'c15b600eb9198b1924063b5a68758232', 'name' => 'Article',
                        'names' => array( 'eng-GB' => 'Article' ), 'description' => null, 'descriptions' => new stdClass(),
                        'groups' => array( array( 'id' => 1, 'name' => 'Content' ) ), 'container' => true, 'alwaysAvailable' => false,
                        'initialLanguage' => 'eng-GB', 'objectNamePattern' => '<short_title|title>', 'urlAliasPattern' => '', 'sortField' => 'published',
                        'sortOrder' => 'desc', 'objectCount' => 12, 'inApi' => true, 'creatorId' => 14, 'modifierId' => null,
                        'created' => '2026-12-05T10:00:00Z', 'modified' => '2026-12-05T10:00:00Z', 'draft' => null, 'attributes' => array( $attribute ) );
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/ContentclassesClass' ) );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $class ), true ), $schema ) );
        $class['draft'] = array( 'modifierId' => 14, 'modified' => '2026-12-05T10:00:00Z' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $class ), true ), $schema ), 'a draft in the class editor' );
    }

    public function testNoDefaultValuesOrDatatypeSettings()
    {
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/classes/api/sets/expapicontentclassoperations.php' );
        $this->assertDoesNotMatchRegularExpression( '/data_(int|float|text)\d|serialized_data_text|->content\(\)/', $source,
                                                    'a default value or a datatype setting can be content an editor wrote' );
        $this->assertStringNotContainsString( '->remoteID()', $source, 'remoteID() writes a remote id when there is none' );
        $this->assertStringContainsString( "attribute( 'remote_id', true )", $source );
    }

    public function testTheBridgedClassFunctionsAreDeprecatedForTheSet()
    {
        $superseded = ( new expApiEzjscoreBridge( null, array() ) )->superseded();
        $ids = self::ids( self::catalogue() );
        $mine = 0;
        foreach ( $superseded as $function => $operation )
        {
            if ( strpos( $operation, 'contentclasses.' ) !== 0 )
                continue;
            $mine++;
            $this->assertContains( $operation, $ids, "$function points to an operation of the set" );
        }
        $this->assertSame( 'contentclasses.get', $superseded['expclass::get'] );
        $this->assertSame( 'contentclasses.groups', $superseded['expclassgroup::list'] );
        $this->assertArrayNotHasKey( 'expattribute::dataTypes', $superseded, 'open to every signed-in user: not the same audience' );
        $this->assertArrayNotHasKey( 'expclass::drafts', $superseded, 'the set answers one class\'s draft, not the list' );
        $this->assertSame( 25, $mine );
    }
}

?>
