<?php
/**
 * The set urlaliases (doc/eng-us/headless/url-aliases.md) without a database: valid descriptors that name their
 * problems, the set registered and off, only content/urltranslator and never a public request, the shape of a wildcard
 * and the problem each answer of the URL alias pages stands for.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiUrlAliasTestUser extends eZUser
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
class expApiUrlAliasOperationsTest extends PHPUnit\Framework\TestCase
{
    const ALL = array( 'urlaliases.node', 'urlaliases.node.add', 'urlaliases.node.remove', 'urlaliases.wildcards', 'urlaliases.wildcards.add', 'urlaliases.wildcards.remove' );

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiUrlAliasOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'urlaliases.' ) === 0; } ) );
        sort( $ids );
        return $ids;
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( self::ALL, self::ids( $catalogue ) );
        $this->assertContains( 'expApiUrlAliasOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'urlaliases', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'urlaliases.' ) !== 0 )
                continue;
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
            $writes = in_array( $id, array( 'urlaliases.node', 'urlaliases.wildcards' ), true ) ? 'query' : 'mutation';
            $this->assertSame( $writes, $operation['kind'], $id );
            if ( $writes === 'mutation' )
                $this->assertSame( 'edit', $operation['scope'], $id );
        }
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'urlaliasesNodeRemove', $document['paths']['/urlaliases/nodes/{nodeId}/aliases/{key}']['delete']['operationId'] );
        $this->assertSame( 1, preg_match( '/' . expApiUrlAliasOperations::KEY_PATTERN . '/', '0.' . md5( 'about' ) . '.eng-US' ), 'the key of the page\'s checkboxes' );
    }

    public function testOnlyTheUrlTranslatorAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiUrlAliasTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiUrlAliasTestUser( array( 'content/read' => 'yes', 'content/edit' => 'yes' ) ), false ) ) );
        $admin = new expApiUrlAliasTestUser( array( 'content/urltranslator' => 'yes' ) );
        $this->assertSame( self::ALL, self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ), 'a public read key never' );
    }

    public function testWildcardShape()
    {
        $schema = self::catalogue()->resolvable( array( '$ref' => '#/components/schemas/UrlaliasesWildcard' ) );
        $direct = expApiUrlAliasOperations::wildcardShape( array( 'id' => '4', 'source_url' => 'old/*', 'destination_url' => 'new/{1}', 'type' => (string)eZURLWildcard::TYPE_DIRECT ) );
        $this->assertSame( array( 'id' => 4, 'source' => 'old/*', 'destination' => 'new/{1}', 'kind' => 'direct', 'temporary' => false ), $direct );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $direct, $schema ) );
        $temporary = expApiUrlAliasOperations::wildcardShape( array( 'id' => 5, 'source_url' => 'a', 'destination_url' => 'b', 'type' => eZURLWildcard::TYPE_FORWARD_TEMPORARY ) );
        $this->assertSame( array( 'redirect', true ), array( $temporary['kind'], $temporary['temporary'] ) );
    }

    public function testEveryAnswerOfThePagesIsAProblemOrDone()
    {
        $this->assertNull( expApiUrlAliasOperations::problemOf( 'feedback-alias-created', array() ) );
        $this->assertNull( expApiUrlAliasOperations::problemOf( 'feedback-alias-cleanup', array() ) );
        $this->assertNull( expApiUrlAliasOperations::problemOf( 'feedback-wildcard-created', array() ) );
        $cases = array( 'error-invalid-language' => array( 400, 'invalid_language', array( 'language' => 'xx-XX' ) ),
                        'error-no-alias-text' => array( 400, 'bad_request', array() ),
                        'error-no-wildcard-text' => array( 400, 'bad_request', array() ),
                        'error-wildcard-placeholder' => array( 400, 'invalid_placeholder', array( 'placeholders' => '{3}', 'stars' => 2 ) ),
                        'feedback-alias-exists' => array( 409, 'alias_taken', array( 'new_alias' => 'about', 'action_url' => 'content/view/full/2' ) ),
                        'feedback-wildcard-exists' => array( 409, 'wildcard_exists', array( 'wildcard_src_url' => 'old/*' ) ) );
        foreach ( $cases as $code => $expected )
        {
            $problem = expApiUrlAliasOperations::problemOf( $code, $expected[2] );
            $this->assertSame( array( $expected[0], $expected[1] ), array( $problem->status, $problem->problemCode ), $code );
        }
        $this->assertSame( array( 'error-wildcard-placeholder', array( 'placeholders' => '{3}', 'stars' => 2 ) ),
                           Exponential\View\Kernel\Content\UrlaliasWildcard::createWildcard( '/old/*/*', 'new/{3}', false ),
                           'the page\'s own check, before anything is stored' );
        $this->assertSame( 'error-no-wildcard-destination-text', Exponential\View\Kernel\Content\UrlaliasWildcard::createWildcard( 'old', ' ', true )[0] );
    }
}

?>
