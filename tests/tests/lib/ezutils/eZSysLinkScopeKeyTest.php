<?php
/**
 * The link scope of a request (eZSys::linkScopeKey()) and the caches that keep rendered links. A site whose
 * document root is a directory inside another site's (Plesk: clone.example.com in example.com/clone.example.com)
 * also answers as https://example.com/clone.example.com/... with the other site's siteaccess and wwwDir
 * "/clone.example.com"; a wildcard host (*.example.com) answers on any name. Every link of such a page carries
 * that directory (and, with 'full', that host), so no cache may hand it to the real address:
 *   - LS-01 at the root of the siteaccess's own host the scope is empty, so no existing key changes
 *   - LS-02 a directory and another host each make the scope; the default ports name the same host
 *   - LS-03 the cache-block key differs for a directory and for another host
 *   - LS-04 the content view cache file differs for a directory and for another host
 *   - LS-05 the compiled template differs for a directory (ezdesign/ezurl with a constant input are compiled in)
 *   - LS-06 ezurl and ezroot with 'full' and a constant link are never compiled with the host in them: the second
 *           host gets its own host out of the same compiled file
 *   - LS-07 ezdesign compiled at /clone.example.com is not used at the root
 *
 * Each of LS-03 to LS-07 fails on the code before the scope existed. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group lib
 * @group ezutils
 */
#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezutils')]
class eZSysLinkScopeKeyTest extends PHPUnit\Framework\TestCase
{
    private $server = array();
    private $wwwDir;
    private $indexFile;
    private $accessPath;
    private $access;
    private $siteURL;
    private $share;
    private $compilerSettings;
    private $basics;
    private $debug = array();
    private $dir;

    public static function setUpBeforeClass(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        eZClusterFileHandler::instance();
    }

    protected function setUp(): void
    {
        parent::setUp();
        chdir( dirname( __DIR__, 4 ) );
        foreach ( array( 'HTTP_HOST', 'HTTP_X_FORWARDED_HOST', 'HTTPS', 'SERVER_PORT' ) as $name )
            $this->server[$name] = array_key_exists( $name, $_SERVER ) ? array( $_SERVER[$name] ) : null;
        unset( $_SERVER['HTTP_X_FORWARDED_HOST'] );
        $sys = eZSys::instance();
        $this->wwwDir = $sys->WWWDir;
        $this->indexFile = $sys->IndexFile;
        $this->accessPath = $sys->AccessPath;
        eZSys::clearAccessPath();
        eZSys::clearAccessPath( false );
        $sys->WWWDir = '';
        $sys->IndexFile = '';
        $this->access = isset( $GLOBALS['eZCurrentAccess'] ) ? $GLOBALS['eZCurrentAccess'] : null;
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'site', 'type' => eZSiteAccess::TYPE_HTTP_HOST );
        $ini = eZINI::instance();
        $this->siteURL = $ini->variable( 'SiteSettings', 'SiteURL' );
        $ini->setVariable( 'SiteSettings', 'SiteURL', 'example.com' );
        $_SERVER['HTTP_HOST'] = 'example.com';
        $this->share = $ini->hasVariable( 'TemplateSettings', 'ShareCompiledTemplates' )
            ? array( $ini->variable( 'TemplateSettings', 'ShareCompiledTemplates' ) ) : null;
        $ini->setVariable( 'TemplateSettings', 'ShareCompiledTemplates', 'disabled' );
        $this->compilerSettings = isset( $GLOBALS['eZTemplateCompilerSettings'] ) ? array( $GLOBALS['eZTemplateCompilerSettings'] ) : null;
        $this->basics = array_key_exists( 'eZSiteBasics', $GLOBALS ) ? array( $GLOBALS['eZSiteBasics'] ) : null;
        foreach ( array( 'eZTemplateDebugInternalsEnabled', 'eZTemplateShowTemplatePathComments', 'expUISwitchVariantKey' ) as $name )
        {
            $this->debug[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
            unset( $GLOBALS[$name] );
        }
        $GLOBALS['eZTemplateDebugInternalsEnabled'] = false;
        $GLOBALS['eZTemplateShowTemplatePathComments'] = false;
        $this->dir = dirname( __DIR__, 4 ) . '/var/tmp/phpunit-link-scope-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        mkdir( $this->dir . '/compiled', 0777, true );
    }

    protected function tearDown(): void
    {
        foreach ( $this->server as $name => $saved )
        {
            if ( $saved === null )
                unset( $_SERVER[$name] );
            else
                $_SERVER[$name] = $saved[0];
        }
        $sys = eZSys::instance();
        $sys->WWWDir = $this->wwwDir;
        $sys->IndexFile = $this->indexFile;
        eZSys::setAccessPath( $this->accessPath['siteaccess']['url'], $this->accessPath['siteaccess']['name'] );
        eZSys::setAccessPath( $this->accessPath['path']['url'], $this->accessPath['path']['name'], false );
        if ( $this->access === null )
            unset( $GLOBALS['eZCurrentAccess'] );
        else
            $GLOBALS['eZCurrentAccess'] = $this->access;
        $ini = eZINI::instance();
        $ini->setVariable( 'SiteSettings', 'SiteURL', $this->siteURL );
        if ( $this->share === null )
            $ini->removeSetting( 'TemplateSettings', 'ShareCompiledTemplates' );
        else
            $ini->setVariable( 'TemplateSettings', 'ShareCompiledTemplates', $this->share[0] );
        if ( $this->compilerSettings === null )
            unset( $GLOBALS['eZTemplateCompilerSettings'] );
        else
            $GLOBALS['eZTemplateCompilerSettings'] = $this->compilerSettings[0];
        if ( $this->basics === null )
            unset( $GLOBALS['eZSiteBasics'] );
        else
            $GLOBALS['eZSiteBasics'] = $this->basics[0];
        foreach ( $this->debug as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
        eZDir::recursiveDelete( $this->dir );
        parent::tearDown();
    }

    private function at( $host, $wwwDir = '' )
    {
        $_SERVER['HTTP_HOST'] = $host;
        eZSys::instance()->WWWDir = $wwwDir;
    }

    /** LS-01 */
    public function testTheRootOfTheOwnHostHasNoScope()
    {
        $this->assertSame( '', eZSys::linkScopeKey() );
        $this->at( 'Example.COM:443' );
        $this->assertSame( '', eZSys::linkScopeKey(), 'case and the default port name the same host' );
        $this->assertSame( 'site', eZTemplateCacheBlock::accessKey(), 'the cache-block key is as before' );
    }

    /** LS-02 */
    public function testADirectoryAndAnotherHostMakeTheScope()
    {
        $this->at( 'example.com', '/clone.example.com' );
        $this->assertSame( 'dir=/clone.example.com', eZSys::linkScopeKey() );
        $this->at( 'probe.example.com' );
        $this->assertSame( 'host=probe.example.com', eZSys::linkScopeKey() );
        $this->at( 'probe.example.com:8443', '/clone.example.com' );
        $this->assertSame( 'dir=/clone.example.com;host=probe.example.com:8443', eZSys::linkScopeKey() );
        unset( $_SERVER['HTTP_HOST'] );
        eZSys::instance()->WWWDir = '';
        $this->assertSame( '', eZSys::linkScopeKey(), 'no request host (command line): no scope' );
    }

    /** LS-03 */
    public function testCacheBlockKeysDifferPerScope()
    {
        $keys = array();
        foreach ( array( 'root' => array( 'example.com', '' ), 'dir' => array( 'example.com', '/clone.example.com' ),
                         'host' => array( 'probe.example.com', '' ) ) as $name => $where )
        {
            $this->at( $where[0], $where[1] );
            $keys[$name] = eZTemplateCacheBlock::cachePath( eZTemplateCacheBlock::keyString( array( 'keys', 'placement', eZTemplateCacheBlock::accessKey() ) ), 2 );
        }
        $this->assertCount( 3, array_unique( $keys ), 'root, directory and other host never share a cache-block' );
    }

    private function viewUser()
    {
        return new class {
            public function roleIDList() { return array( 1 ); }
            public function limitValueList() { return array(); }
            public function isAnonymous() { return true; }
            public function attribute( $name ) { return $name === 'contentobject_id' ? 10 : null; }
        };
    }

    /** LS-04 */
    public function testViewCacheFilesDifferPerScope()
    {
        $files = array();
        foreach ( array( 'root' => array( 'example.com', '' ), 'dir' => array( 'example.com', '/clone.example.com' ),
                         'host' => array( 'probe.example.com', '' ) ) as $name => $where )
        {
            $this->at( $where[0], $where[1] );
            $data = eZNodeviewfunctions::generateViewCacheFile( $this->viewUser(), 71, 0, false, 'eng-GB', 'full', false,
                                                                 array(), 'ignore_discountlist;ignore_userpreferences' );
            $files[$name] = $data['cache_path'];
        }
        $this->assertCount( 3, array_unique( $files ), 'root, directory and other host never share a view cache file' );
        $this->at( 'example.com' );
        $data = eZNodeviewfunctions::generateViewCacheFile( $this->viewUser(), 71, 0, false, 'eng-GB', 'full', false,
                                                             array(), 'ignore_discountlist;ignore_userpreferences' );
        $this->assertArrayNotHasKey( 'link_scope', $data['cache_keys'], 'at the root the keys are as before' );
    }

    /** LS-05 */
    public function testCompiledTemplatesDifferPerDirectory()
    {
        $resource = array( 'template-filename' => 'design/standard/templates/pagelayout.tpl' );
        $root = eZTemplateCompiler::compilationFilename( 'k', $resource );
        $this->at( 'example.com', '/clone.example.com' );
        $this->assertNotSame( $root, eZTemplateCompiler::compilationFilename( 'k', $resource ) );
    }

    private function render( $source, $file )
    {
        $GLOBALS['eZTemplateCompilerSettings']['compile'] = true;
        $GLOBALS['eZTemplateCompilerSettings']['compilation-directory'] = $this->dir . '/compiled';
        unset( $GLOBALS['eZSiteBasics'] );
        $path = $this->dir . '/' . $file;
        if ( !file_exists( $path ) )
            file_put_contents( $path, $source );
        $tpl = new eZTemplate();
        $tpl->setAutoloadPathList( array( 'lib/eztemplate/classes/', 'kernel/common/' ) );
        $tpl->autoload();
        $html = $tpl->fetch( $path );
        $this->assertSame( array(), $tpl->errorLog(), $source );
        return $html;
    }

    /** LS-06 */
    public function testFullLinksAreNeverCompiledWithTheHost()
    {
        $source = "{'/about'|ezurl( 'no', 'full' )}|{'/about'|ezroot( 'no', 'full' )}";
        $this->at( 'probe.example.com' );
        $first = $this->render( $source, 'full.tpl' );
        $this->assertStringContainsString( 'probe.example.com', $first );
        $this->assertNotEmpty( glob( $this->dir . '/compiled/*.php' ), 'the template was compiled' );
        $this->at( 'example.com' );
        $second = $this->render( $source, 'full.tpl' );
        $this->assertStringNotContainsString( 'probe.example.com', $second, 'the host of the first request is not compiled in' );
        $this->assertStringContainsString( '//example.com/about', $second );
    }

    /** LS-07 */
    public function testDesignPathsCompiledBelowADirectoryStayThere()
    {
        $source = "{'/about'|ezurl( 'no' )}|{'images/x.png'|ezdesign( 'no' )}";
        $this->at( 'example.com', '/clone.example.com' );
        $below = $this->render( $source, 'design.tpl' );
        $this->assertStringContainsString( '/clone.example.com/about', $below );
        $this->at( 'example.com', '' );
        $root = $this->render( $source, 'design.tpl' );
        $this->assertStringNotContainsString( '/clone.example.com', $root, 'a template compiled below the directory is not used at the root' );
    }
}
