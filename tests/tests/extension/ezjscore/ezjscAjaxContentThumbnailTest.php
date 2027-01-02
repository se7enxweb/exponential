<?php
/**
 * The thumbnails of the admin's sub-items list (ezjscnode::subtree, thumbnail_url) show an image alias that is not
 * made yet on a web server that does not lead missing storage paths to index_image.php.
 *
 *  THUMB-01  on demand, not made yet: the signed content/image address, as the alias itself has it
 *  THUMB-02  on demand, made already (also one with formats to negotiate): the file's path
 *  THUMB-03  AliasGeneration=render: the file's path
 *  THUMB-04  a list with many images not made yet: the address behind the placeholder, never the placeholder
 *  THUMB-05  a file name with characters to encode: not encoded, the script of the list encodes it
 *  THUMB-06  an unsigned form, which never makes an alias: the file's path
 *  THUMB-07  the list asks for it, and full_path of the alias is left alone
 *  THUMB-08  an installation in a subfolder: its directory once in front of the address
 *  THUMB-09  an installation without rewrite rules: index.php and the siteaccess once in the address, not in a file's path
 *
 * No database is needed.
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscAjaxContentThumbnailTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ezjscajaxcontent.php';

class ezjscAjaxContentThumbnailTest extends PHPUnit\Framework\TestCase
{
    const DIR = 'var/site/storage/images/a/12-3-eng-GB/';

    /** @var string */
    private $form;

    /** @var eZSys */
    private $sys;

    /**
     * The kernel registers its shutdown and exception handlers (eZExecution) on the way through the cluster file
     * handler; done once here so no test is reported for adding them.
     */
    public static function setUpBeforeClass(): void
    {
        eZExecution::registerShutdownHandler();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->sys = eZSys::instance();
        $this->form = eZINI::instance( 'image.ini' )->variable( 'AliasSettings', 'OnDemandURL' );
        expImageAliasUrl::setKeys( str_repeat( 'k', 64 ) );
    }

    protected function tearDown(): void
    {
        eZSys::setInstance( $this->sys );
        eZINI::instance( 'image.ini' )->setVariable( 'AliasSettings', 'OnDemandURL', $this->form );
        expImageAliasUrl::resetKeys();
        parent::tearDown();
    }

    /** An alias not made yet, as expImageAliasUrl::computedEntry() gives it */
    private function notMade( $form = 'token', $file = 'picture_small.png' )
    {
        eZINI::instance( 'image.ini' )->setVariable( 'AliasSettings', 'OnDemandURL', $form );
        $payload = array( 'a' => 12, 'v' => 3, 'l' => 'eng-GB', 'n' => 'small', 'o' => self::DIR . 'picture.png', 'u' => $file );
        return array( 'name' => 'small', 'url' => expImageAliasUrl::build( $payload, $form, array( 'prefix' => 'admin/' ) ),
                      'full_path' => self::DIR . $file, 'width' => 100, 'height' => 64, 'on_demand' => true );
    }

    /** THUMB-01 */
    public function testAnAliasNotMadeYetGetsItsAddress()
    {
        foreach ( array( 'token', 'ids-token' ) as $form )
        {
            $alias = $this->notMade( $form );
            $this->assertStringStartsWith( 'admin/content/image/', $alias['url'] );
            $this->assertSame( $alias['url'], ezjscAjaxContent::thumbnailPath( $alias ), $form );
        }
    }

    /** THUMB-02 */
    public function testAnAliasThatIsThereKeepsItsFile()
    {
        $alias = $this->notMade();
        unset( $alias['on_demand'] );
        $alias['negotiated'] = true;
        $this->assertSame( self::DIR . 'picture_small.png', ezjscAjaxContent::thumbnailPath( $alias ) );
        $alias['url'] = $alias['full_path'];
        $this->assertSame( self::DIR . 'picture_small.png', ezjscAjaxContent::thumbnailPath( $alias ) );
        $this->assertSame( '', ezjscAjaxContent::thumbnailPath( array() ) );
    }

    /** THUMB-03 */
    public function testRenderModeKeepsTheFile()
    {
        $file = self::DIR . 'picture_small.png';
        $this->assertSame( $file, ezjscAjaxContent::thumbnailPath( array( 'name' => 'small', 'url' => $file, 'full_path' => $file, 'is_valid' => true ) ) );
    }

    /** THUMB-04 */
    public function testNeverThePlaceholder()
    {
        $alias = $this->notMade();
        $address = $alias['url'];
        $alias['url'] = 'var/site/cache/placeholder/100x64.svg#' . expImageAliasPagePlaceholder::FRAGMENT . '=' . rawurlencode( $address ) . '&exp-depth=5';
        $alias['page_placeholder'] = true;
        $this->assertSame( $address, ezjscAjaxContent::thumbnailPath( $alias ) );
        $alias['url'] = 'var/site/cache/placeholder/100x64.svg';
        $this->assertSame( $alias['full_path'], ezjscAjaxContent::thumbnailPath( $alias ), 'No address behind it' );
    }

    /** THUMB-05 */
    public function testTheAddressIsNotEncoded()
    {
        $alias = $this->notMade( 'token', 'my picture_small.png' );
        $this->assertStringEndsWith( '/my%20picture_small.png', $alias['url'] );
        $this->assertStringEndsWith( '/my picture_small.png', ezjscAjaxContent::thumbnailPath( $alias ) );
    }

    /** THUMB-06 */
    public function testUnsignedFormsKeepTheFile()
    {
        foreach ( array( 'ids', 'storage' ) as $form )
            $this->assertSame( self::DIR . 'picture_small.png', ezjscAjaxContent::thumbnailPath( $this->notMade( $form ) ), $form );
    }

    /** THUMB-07 */
    public function testTheListUsesIt()
    {
        $source = file_get_contents( dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ezjscajaxcontent.php' );
        $this->assertStringContainsString( 'self::thumbnailPath( $imageAlias )', $source );
        $alias = $this->notMade();
        $before = $alias;
        ezjscAjaxContent::thumbnailPath( $alias );
        $this->assertSame( $before, $alias );
    }

    /**
     * The thumbnail_url of the list for an alias not made yet and for one that is there, on an installation reached
     * as $wwwDir . $indexFile, with the siteaccess admin in the address.
     */
    private function listAddresses( $wwwDir, $indexFile )
    {
        $sys = clone $this->sys;
        $sys->WWWDir = $wwwDir;
        $sys->IndexFile = $indexFile;
        eZSys::setInstance( $sys );
        eZSys::setAccessPath( array( 'admin' ), 'admin' );
        $notMade = $this->notMade();
        // as expImageAliasUrl::computedEntry() builds it: with the access path of the request
        $notMade['url'] = expImageAliasUrl::build( array( 'a' => 12, 'v' => 3, 'l' => 'eng-GB', 'n' => 'small',
                                                          'o' => self::DIR . 'picture.png', 'u' => 'picture_small.png' ), 'token' );
        $made = array( 'url' => $notMade['full_path'], 'full_path' => $notMade['full_path'] );
        $result = array();
        foreach ( array( $notMade, $made ) as $alias )
        {
            $url = ezjscAjaxContent::thumbnailPath( $alias );
            // as ezjscAjaxContent::simplify() joins it
            eZURI::transformURI( $url, true, null, false );
            $result[] = $url;
        }
        return $result;
    }

    /** THUMB-08 */
    public function testASubfolderIsInFrontOnce()
    {
        list( $address, $file ) = $this->listAddresses( '/shop', '' );
        $this->assertMatchesRegularExpression( '#^/shop/admin/content/image/[^/]+/picture_small\.png$#', $address );
        $this->assertSame( '/shop/' . self::DIR . 'picture_small.png', $file );
    }

    /** THUMB-09 */
    public function testWithoutRewriteRulesTheIndexFileIsThereOnce()
    {
        list( $address, $file ) = $this->listAddresses( '', '/index.php' );
        $this->assertMatchesRegularExpression( '#^/index\.php/admin/content/image/[^/]+/picture_small\.png$#', $address );
        $this->assertSame( '/' . self::DIR . 'picture_small.png', $file );

        list( $address, $file ) = $this->listAddresses( '/shop', '/index.php' );
        $this->assertMatchesRegularExpression( '#^/shop/index\.php/admin/content/image/[^/]+/picture_small\.png$#', $address );
        $this->assertSame( '/shop/' . self::DIR . 'picture_small.png', $file );
    }
}
