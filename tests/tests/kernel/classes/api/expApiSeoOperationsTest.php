<?php
/**
 * The set seo (doc/eng-us/headless/seo-and-routing.md): valid descriptors, redirects only for urltranslator and never
 * public, path normalization, system addresses of content, answers fitting their schemas.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiSeoTestUser extends eZUser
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
class expApiSeoOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiSeoOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'seo.' ) === 0; } ) );
    }

    protected static function check( $id, $answer )
    {
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'seo.alternates', 'seo.redirects', 'seo.resolve', 'seo.sitemap' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiSeoOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'seo', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'seoResolve', $document['paths']['/seo/resolve']['get']['operationId'] );
        $this->assertArrayHasKey( '/resolve', $document['paths'], 'the content API keeps its own /resolve' );
    }

    public function testRedirectsAreForTheUrlTranslatorAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array( 'seo.alternates', 'seo.resolve', 'seo.sitemap' ), self::ids( $catalogue->visibleTo( new expApiSeoTestUser( array(), true ), true ) ) );
        $editor = new expApiSeoTestUser( array( 'content/urltranslator' => 'yes' ) );
        $this->assertContains( 'seo.redirects', self::ids( $catalogue->visibleTo( $editor, false ) ) );
        $this->assertNotContains( 'seo.redirects', self::ids( $catalogue->visibleTo( $editor, true ) ) );
    }

    public function testPathsAreNormalized()
    {
        $this->assertSame( '/', expApiSeoOperations::normalizePath( '' ) );
        $this->assertSame( '/', expApiSeoOperations::normalizePath( '/' ) );
        $this->assertSame( '/about/company', expApiSeoOperations::normalizePath( 'about//company/' ) );
        $this->assertSame( '/b', expApiSeoOperations::normalizePath( '/a/../b/./' ) );
        $this->assertSame( '/a', expApiSeoOperations::normalizePath( '/a?x=1#y' ) );
    }

    public function testThePathPrefixIsLeftOut()
    {
        $this->assertSame( '/fitness/a', expApiSeoOperations::withoutPrefix( 'fit-healthy/fitness/a', 'fit-healthy' ) );
        $this->assertSame( '/', expApiSeoOperations::withoutPrefix( 'Fit-Healthy', 'fit-healthy' ) );
        $this->assertSame( '/other/a', expApiSeoOperations::withoutPrefix( 'other/a', 'fit-healthy' ) );
        $this->assertSame( '/a', expApiSeoOperations::withoutPrefix( 'a', '' ) );
    }

    public function testContentAddressesAreRecognized()
    {
        $this->assertSame( 123, expApiSeoOperations::nodeOfAction( 'content/view/full/123' ) );
        $this->assertSame( 5, expApiSeoOperations::nodeOfAction( '/content/view/line/5/offset/10' ) );
        $this->assertNull( expApiSeoOperations::nodeOfAction( 'user/login' ) );
        $this->assertNull( expApiSeoOperations::nodeOfAction( 'content/view/full/' ) );
    }

    public function testAnswersFitTheirSchemas()
    {
        $this->assertSame( array(), self::check( 'seo.resolve', expApiSeoOperations::answer( '/old', 'redirect', 301, '/new' ) ) );
        $this->assertSame( array(), self::check( 'seo.resolve', expApiSeoOperations::answer( '/nope', 'notFound', 404, null ) ) );
        $this->assertSame( array(), self::check( 'seo.resolve', expApiSeoOperations::answer( '/members', 'forbidden', 403, null ) ) );
        $this->assertSame( array(), self::check( 'seo.resolve', expApiSeoOperations::answer( '/does-not-exist', 'notFound', 404, null, 20 ) ), 'kernelError: nothing at the address' );
        $this->assertSame( 1, expApiSeoOperations::answer( '/members', 'forbidden', 403, null, 1 )['kernelError'] );
        $this->assertNull( expApiSeoOperations::answer( '/', 'content', 200, null )['kernelError'] );
        $content = expApiSeoOperations::answer( '/', 'content', 200, null );
        $content = array( 'nodeId' => 2, 'contentId' => 1, 'classIdentifier' => 'folder', 'canonical' => '/' ) + $content;
        $this->assertSame( array(), self::check( 'seo.resolve', $content ) );
        $this->assertSame( array(), self::check( 'seo.alternates', array( 'nodeId' => 2, 'canonical' => '/', 'alternates' => array( array( 'locale' => 'ger-DE', 'path' => '/' ) ) ) ) );
        $this->assertSame( array(), self::check( 'seo.redirects', array( 'total' => 1, 'items' => array( array( 'id' => 1, 'source' => '/index.php?id=12', 'target' => 'node:2',
                                                                         'status' => 301, 'siteaccess' => '', 'language' => '', 'modified' => gmdate( 'c', 0 ) ) ) ) ) );
    }
}

?>
