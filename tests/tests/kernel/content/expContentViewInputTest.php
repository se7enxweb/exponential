<?php
/**
 * Content views read request input defensively: a missing or empty value must not raise a warning or pick a bogus ID.
 *
 * No database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */
#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentViewInputTest extends PHPUnit\Framework\TestCase
{
    public function testSelectedNodeID()
    {
        $class = 'Exponential\View\Kernel\Content\Copy';
        $this->assertTrue( class_exists( $class ) );
        $this->assertSame( false, $class::selectedNodeID( false ) );
        $this->assertSame( false, $class::selectedNodeID( array() ) );
        $this->assertSame( false, $class::selectedNodeID( array( 0 ) ) );
        $this->assertSame( false, $class::selectedNodeID( array( 'abc' ) ) );
        $this->assertSame( 7, $class::selectedNodeID( array( 7, 9 ) ) );
        $this->assertSame( 7, $class::selectedNodeID( array( '7' ) ) );
    }

    /**
     * The CopySubtree action reads the node chosen on the browse page through the same check as content/copy: a browse
     * confirmed without a usable node must neither warn nor copy to an undefined target.
     */
    public function testCopySubtreeReadsTheSelectedNodeThroughTheCheck()
    {
        $source = (string)file_get_contents( __DIR__ . '/../../../../kernel/private/classes/views/content/copysubtree.php' );
        $this->assertStringNotContainsString( '$selectedNodeIDArray[0]', $source );
        $this->assertSame( 2, substr_count( $source, '\\Exponential\\View\\Kernel\\Content\\Copy::selectedNodeID(' ) );
        $this->assertMatchesRegularExpression( '/isCurrentAction\( \'CopySubtree\' \).*?selectedNodeID\(.*?=== false.*?redirectToView/s', $source );
    }

    public function testCancelURI()
    {
        $class = 'Exponential\View\Kernel\Content\Upload';
        $this->assertTrue( class_exists( $class ) );
        $module = ( new ReflectionClass( 'expContentViewInputModuleStandIn' ) )->newInstanceWithoutConstructor();

        $upload = new eZContentUpload( array( 'cancel_uri' => '/back/here', 'result_uri' => '/done' ) );
        $this->assertSame( '/back/here', $class::cancelURI( $upload, $module ) );

        // Only a result address: it is returned as it is, and the helper does not redirect.
        $upload = new eZContentUpload( array( 'result_uri' => '/done' ) );
        $this->assertSame( '/done', $class::cancelURI( $upload, $module ) );
        $this->assertSame( 0, $module->redirects );

        $upload = new eZContentUpload( array( 'result_module' => array( 'content', 'view', array( 'full', 2 ) ) ) );
        $this->assertSame( 'resolved:content/view', $class::cancelURI( $upload, $module ) );

        $upload = new eZContentUpload( array( 'action_name' => 'x' ) );
        $this->assertSame( '/', $class::cancelURI( $upload, $module ) );
    }

    public function testComparisonLanguage()
    {
        $class = 'Exponential\View\Kernel\Content\History';
        $this->assertTrue( class_exists( $class ) );
        $this->assertSame( 'ger-DE', $class::comparisonLanguage( 'ger-DE' ) );
        $this->assertSame( false, $class::comparisonLanguage( '' ) );
        $this->assertSame( false, $class::comparisonLanguage( array( 'ger-DE' ) ) );
        $this->assertSame( false, $class::comparisonLanguage( null ) );
        $this->assertSame( false, $class::comparisonLanguage( 5 ) );
        $this->assertSame( false, $class::comparisonLanguage( false ) );
    }

    public function testComparedDataMap()
    {
        $class = 'Exponential\View\Kernel\Content\History';
        $this->assertTrue( class_exists( $class ) );
        $object = new expContentViewInputObjectStandIn();
        $object->maps = array( '3:ger-DE' => array( 'ger' ), '3:eng-GB' => array( 'eng' ) );

        // Without a language the version's own data map is used.
        $version = new expContentViewInputVersionStandIn( 'eng-GB' );
        $this->assertSame( array( 'own' ), $class::comparedDataMap( $object, 3, $version, false ) );

        // A language the version has.
        $this->assertSame( array( 'ger' ), $class::comparedDataMap( $object, 3, $version, 'ger-DE' ) );

        // A language the version lacks falls back to the initial language of the version.
        $this->assertSame( array( 'eng' ), $class::comparedDataMap( $object, 3, $version, 'fre-FR' ) );

        // A removed initial language: no fatal error, the version's own data map.
        $version = new expContentViewInputVersionStandIn( false );
        $this->assertSame( array( 'own' ), $class::comparedDataMap( $object, 3, $version, 'fre-FR' ) );

        // A valid language is unchanged even when the initial language is gone.
        $this->assertSame( array( 'ger' ), $class::comparedDataMap( $object, 3, $version, 'ger-DE' ) );
    }
}

class expContentViewInputObjectStandIn extends eZContentObject
{
    public $maps = array();

    function __construct()
    {
    }

    function fetchDataMap( $version = false, $language = false )
    {
        $key = $version . ':' . $language;
        return isset( $this->maps[$key] ) ? $this->maps[$key] : array();
    }
}

class expContentViewInputVersionStandIn extends eZContentObjectVersion
{
    private $initial;

    function __construct( $initial )
    {
        $this->initial = $initial;
    }

    function initialLanguageCode()
    {
        return $this->initial;
    }

    function dataMap()
    {
        return array( 'own' );
    }
}

class expContentViewInputModuleStandIn extends eZModule
{
    public $redirects = 0;

    function redirectionURI( $moduleName, $viewName, $parameters = array(), $unorderedParameters = null, $userParameters = false, $anchor = false )
    {
        return 'resolved:' . $moduleName . '/' . $viewName;
    }

    function redirectTo( $uri )
    {
        ++$this->redirects;
    }
}
