<?php
/**
 * The set view (doc/eng-us/headless/view-resolve.md): a valid descriptor, public and off by default, view parameters
 * read as the web kernel reads them, the override matching that content/view uses (eZTemplateDesignResource), the
 * design of a file, answers fitting their schema.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiViewOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiSeoOperations(), new expApiViewOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function check( $answer )
    {
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'view.resolve' );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    /** The custom_match list overrideArray() gives for node/view/full.tpl, in override.ini order. */
    protected static function fullOverrides()
    {
        return array(
            array( 'conditions' => array( 'class_identifier' => 'frontpage' ), 'override_name' => 'full_frontpage',
                   'match_file_raw' => 'full/frontpage.tpl', 'match_file' => 'extension/site/design/media/override/templates/full/frontpage.tpl' ),
            array( 'conditions' => array( 'class_identifier' => 'article', 'parent_class_identifier' => 'blog' ), 'override_name' => 'full_blog_post',
                   'match_file_raw' => 'full/blog_post.tpl', 'match_file' => 'extension/site/design/media/override/templates/full/blog_post.tpl' ),
            array( 'conditions' => array( 'class_identifier' => 'article' ), 'override_name' => 'full_article',
                   'match_file_raw' => 'full/article.tpl', 'match_file' => 'design/standard/override/templates/full/article.tpl' ),
            array( 'conditions' => array( 'url_alias' => 'shop' ), 'override_name' => 'full_shop',
                   'match_file_raw' => 'full/shop.tpl', 'match_file' => 'extension/site/design/media/override/templates/full/shop.tpl' ),
            array( 'conditions' => array( 'state' => '5' ), 'override_name' => 'full_archived',
                   'match_file_raw' => 'full/archived.tpl', 'match_file' => 'extension/site/design/media/override/templates/full/archived.tpl' ),
        );
    }

    public function testTheSetIsValidRegisteredPublicAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertNotNull( $catalogue->operation( 'view.resolve' ) );
        $this->assertContains( 'expApiViewOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'view', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $operation = $catalogue->operation( 'view.resolve' );
        $this->assertSame( 'public', $operation['policy'] );
        $this->assertEmpty( $operation['internal'] ?? false, 'shown to public requests' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'viewResolve', $document['paths']['/view/resolve']['get']['operationId'] );
    }

    public function testViewParametersAreReadAsTheWebKernelReadsThem()
    {
        $this->assertSame( array( '/Some/Page', array( 'offset' => 10 ) ), expApiViewOperations::splitViewParameters( '/Some/Page/(offset)/10' ) );
        $this->assertSame( array( '/Some/Page', array( 'offset' => 10, 'year' => '2026' ) ), expApiViewOperations::splitViewParameters( 'Some/Page/(offset)/10/(year)/2026/' ) );
        $this->assertSame( array( '/a', array( 'tag' => 'x/y' ) ), expApiViewOperations::splitViewParameters( '/a/(tag)/x/y' ) );
        $this->assertSame( array( '/', array() ), expApiViewOperations::splitViewParameters( '' ) );
        $this->assertSame( array( '/about', array() ), expApiViewOperations::splitViewParameters( '/about/' ) );
    }

    public function testARedirectKeepsTheViewParameters()
    {
        $this->assertSame( '/new/(offset)/10', expApiViewOperations::withViewParameters( '/new', array( 'offset' => 10 ) ) );
        $this->assertSame( '/new', expApiViewOperations::withViewParameters( '/new', array() ) );
        $this->assertSame( 'https://example.com/x', expApiViewOperations::withViewParameters( 'https://example.com/x', array( 'offset' => 10 ) ) );
        $this->assertNull( expApiViewOperations::withViewParameters( null, array( 'offset' => 10 ) ) );
    }

    public function testOverridesMatchAsContentViewMatchesThem()
    {
        $overrides = self::fullOverrides();
        $frontpage = array( 'class_identifier' => 'frontpage', 'url_alias' => 'home', 'state' => array( 1 ) );
        $this->assertSame( 'full_frontpage', eZTemplateDesignResource::matchingOverride( $overrides, $frontpage )['override_name'] );
        // every condition must hold; the first rule that holds wins
        $post = array( 'class_identifier' => 'article', 'parent_class_identifier' => 'blog', 'url_alias' => 'blog/a', 'state' => array( 1 ) );
        $this->assertSame( 'full_blog_post', eZTemplateDesignResource::matchingOverride( $overrides, $post )['override_name'] );
        $article = array( 'class_identifier' => 'article', 'parent_class_identifier' => 'folder', 'url_alias' => 'news/a', 'state' => array( 1 ) );
        $this->assertSame( 'full_article', eZTemplateDesignResource::matchingOverride( $overrides, $article )['override_name'] );
        // url_alias is a subtree (prefix) match; a list key contains the value
        $product = array( 'class_identifier' => 'product', 'url_alias' => 'shop/shirts/blue', 'state' => array( 1 ) );
        $this->assertSame( 'full_shop', eZTemplateDesignResource::matchingOverride( $overrides, $product )['override_name'] );
        $archived = array( 'class_identifier' => 'folder', 'url_alias' => 'old', 'state' => array( 1, 5 ) );
        $this->assertSame( 'full_archived', eZTemplateDesignResource::matchingOverride( $overrides, $archived )['override_name'] );
        // nothing matches: the template itself
        $this->assertNull( eZTemplateDesignResource::matchingOverride( $overrides, array( 'class_identifier' => 'folder', 'url_alias' => 'x', 'state' => array( 1 ) ) ) );
        // a key the request does not have fails its condition
        $this->assertFalse( eZTemplateDesignResource::overrideConditionsMatch( array( 'section_identifier' => 'standard' ), array( 'class_identifier' => 'folder' ) ) );
    }

    public function testARuleWithoutConditionsYieldsToAMatchingRule()
    {
        $overrides = self::fullOverrides();
        array_unshift( $overrides, array( 'conditions' => array(), 'override_name' => 'full_any', 'match_file_raw' => 'full/any.tpl',
                                          'match_file' => 'design/standard/override/templates/full/any.tpl' ) );
        $this->assertSame( 'full_article', eZTemplateDesignResource::matchingOverride( $overrides, array( 'class_identifier' => 'article' ) )['override_name'] );
        $this->assertSame( 'full_any', eZTemplateDesignResource::matchingOverride( $overrides, array( 'class_identifier' => 'folder' ) )['override_name'] );
    }

    public function testTheOverrideAndTemplateAreReported()
    {
        $override = expApiViewOperations::override( self::fullOverrides()[0], 'node/view/full.tpl' );
        $this->assertSame( array( 'block' => 'full_frontpage', 'source' => 'node/view/full.tpl', 'matchFile' => 'full/frontpage.tpl',
                                  'file' => 'extension/site/design/media/override/templates/full/frontpage.tpl', 'design' => 'media' ),
                           array_slice( $override, 0, 5 ) );
        $this->assertSame( '{"class_identifier":"frontpage"}', json_encode( $override['conditions'] ) );
        $default = expApiViewOperations::template( array( 'base_dir' => 'design/standard/templates', 'template' => '/node/view/full.tpl' ), null, 'node/view/full.tpl' );
        $this->assertSame( array( 'source' => 'node/view/full.tpl', 'file' => 'design/standard/templates/node/view/full.tpl', 'design' => 'standard', 'overridden' => false ), $default );
        $this->assertSame( 'media', expApiViewOperations::designOf( 'extension/site/design/media/templates/pagelayout.tpl' ) );
        $this->assertNull( expApiViewOperations::designOf( 'var/x.tpl' ) );
    }

    public function testAnswersFitTheirSchema()
    {
        $this->assertSame( array(), self::check( expApiViewOperations::answer( '/old', 'redirect', 301, '/new/(offset)/10', 'site', 'full', array( 'offset' => 10 ) ) ) );
        $this->assertSame( array(), self::check( expApiViewOperations::answer( '/nope', 'notFound', 404, null, 'site', 'full' ) ) );
        $this->assertSame( array(), self::check( expApiViewOperations::answer( '/members', 'forbidden', 403, null, 'site', 'full' ) ) );
        $content = expApiViewOperations::answer( '/', 'content', 200, null, 'site', 'full' );
        $content['node'] = array( 'id' => 2, 'contentId' => 1, 'remoteId' => 'f3e90596361e31d496d4026eb624c983', 'name' => 'Home',
                                  'classIdentifier' => 'frontpage', 'parentNodeId' => 1, 'depth' => 1, 'urlAlias' => '/',
                                  'languageCode' => 'eng-US', 'mainNodeId' => 2, 'modified' => gmdate( 'c', 0 ) );
        $content['override'] = expApiViewOperations::override( self::fullOverrides()[0], 'node/view/full.tpl' );
        $content['template'] = expApiViewOperations::template( array(), self::fullOverrides()[0], 'node/view/full.tpl' );
        $this->assertSame( array(), self::check( $content ) );
        $this->assertSame( '{}', json_encode( $content['viewParameters'] ), 'an empty object, never a list' );
    }

    public function testAReaderWhoMayNotReadIsForbiddenAsTheWebKernelAnswers()
    {
        // exists, visible, readable, class shown
        $this->assertSame( 'content', expApiViewOperations::kindOf( true, true, true, true ) );
        $this->assertSame( 'forbidden', expApiViewOperations::kindOf( true, true, false, false ), 'content/view: 403, the sign-in page' );
        $this->assertSame( 'forbidden', expApiViewOperations::kindOf( true, true, false, true ) );
        $this->assertSame( 'notFound', expApiViewOperations::kindOf( false, false, false, false ), 'no location' );
        $this->assertSame( 'notFound', expApiViewOperations::kindOf( true, false, false, false ), 'hidden: the kernel answers 404' );
        $this->assertSame( 'notFound', expApiViewOperations::kindOf( true, false, true, true ), 'hidden, readable or not' );
        $this->assertSame( 'notFound', expApiViewOperations::kindOf( true, true, true, false ), 'a class the contract does not show' );
        $this->assertSame( 403, expApiViewOperations::statusOf( 'forbidden' ) );
        $this->assertSame( 404, expApiViewOperations::statusOf( 'notFound' ) );
        $this->assertSame( 200, expApiViewOperations::statusOf( 'content' ) );
    }

    public function testAForbiddenAnswerTellsNothingOfTheContent()
    {
        $answer = expApiViewOperations::answer( '/members/minutes', 'forbidden', 403, null, 'site', 'full' );
        $this->assertNull( $answer['node'] );
        $this->assertNull( $answer['override'] );
        $this->assertNull( $answer['template'] );
        $this->assertNull( $answer['location'] );
    }

    public function testTheKernelErrorNamesTheErrorPageTheSiteShows()
    {
        // what content/view answers for a location that is not content
        $this->assertSame( 1, expApiViewOperations::errorOf( 'forbidden', true ), 'kernel 1, access denied: the sign-in page' );
        $this->assertSame( 3, expApiViewOperations::errorOf( 'notFound', false ), 'kernel 3, not available: no such location' );
        $this->assertNull( expApiViewOperations::errorOf( 'notFound', true ), 'hidden, or a class the contract does not show: not stated' );
        $this->assertNull( expApiViewOperations::errorOf( 'content', true ) );
        // nothing at the address (seo.resolve): kernel 20, module not found
        $answer = expApiViewOperations::answer( '/does-not-exist', 'notFound', 404, null, 'site', 'full', array(), 20 );
        $this->assertSame( 20, $answer['kernelError'] );
        $this->assertSame( array(), self::check( $answer ) );
        $this->assertNull( expApiViewOperations::answer( '/', 'content', 200, null, 'site', 'full' )['kernelError'], 'content: null' );
    }
}

?>
