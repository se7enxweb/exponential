<?php
/**
 * A global eZSiteAccess::load() takes over everything derived from the settings of the loaded siteaccess: the
 * locale, the translations and the default content language. Reading another siteaccess with getIni() must not.
 *
 * The test writes siteaccesses of its own into settings/siteaccess/ (and an extension into extension/), gives each
 * VarDir and CacheDir under the system temp directory and removes everything afterwards. It runs in its own
 * process, because it changes the global site.ini.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
class eZSiteAccessSwitchTest extends PHPUnit\Framework\TestCase
{
    private $root;
    private $created = array();
    private $createdSiteAccessDir = false;
    private $uniq;

    protected function setUp(): void
    {
        $this->root = dirname( __DIR__, 4 );
        chdir( $this->root );
        $this->uniq = substr( md5( uniqid( '', true ) ), 0, 8 );
        if ( !is_dir( 'settings/siteaccess' ) )
        {
            mkdir( 'settings/siteaccess', 0777, true );
            $this->createdSiteAccessDir = true;
        }
        eZINI::setIsCacheEnabled( false );
    }

    protected function tearDown(): void
    {
        chdir( $this->root );
        foreach ( array_reverse( $this->created ) as $dir )
        {
            self::removeTree( $dir );
        }
        if ( $this->createdSiteAccessDir )
        {
            @rmdir( 'settings/siteaccess' );
        }
        parent::tearDown();
    }

    private static function removeTree( $dir )
    {
        if ( !is_dir( $dir ) || is_link( $dir ) )
        {
            @unlink( $dir );
            return;
        }
        foreach ( scandir( $dir ) as $entry )
        {
            if ( $entry !== '.' && $entry !== '..' )
            {
                self::removeTree( $dir . '/' . $entry );
            }
        }
        @rmdir( $dir );
    }

    private function write( $path, $content )
    {
        if ( !is_dir( dirname( $path ) ) )
        {
            mkdir( dirname( $path ), 0777, true );
        }
        file_put_contents( $path, $content );
    }

    /** Writes a siteaccess with the given settings groups; returns its name */
    private function siteAccess( string $label, array $groups, array $accessExtensions = array() ): string
    {
        $name = 'x1sas' . $label . $this->uniq;
        $tmp = sys_get_temp_dir() . '/' . $name;
        $this->created[] = $tmp;
        $this->created[] = $this->root . '/settings/siteaccess/' . $name;
        $groups['FileSettings'] = array_merge( $groups['FileSettings'] ?? array(),
            array( 'VarDir' => $tmp, 'CacheDir' => $tmp . '/cache' ) );
        foreach ( $accessExtensions as $extension )
        {
            $groups['ExtensionSettings']['ActiveAccessExtensions'][] = $extension;
        }
        $ini = "<?php /* #?ini charset=\"utf-8\"?\n";
        foreach ( $groups as $block => $values )
        {
            $ini .= "\n[$block]\n";
            foreach ( $values as $key => $value )
            {
                foreach ( (array)$value as $item )
                {
                    $ini .= $key . ( is_array( $value ) ? '[]' : '' ) . '=' . $item . "\n";
                }
            }
        }
        $ini .= "*/ ?>\n";
        $this->write( $this->root . '/settings/siteaccess/' . $name . '/site.ini.append.php', $ini );
        self::writeLanguageCache( $tmp . '/cache' );
        return $name;
    }

    /** Writes an extension with a probe INI and a module; returns its name */
    private function accessExtension( bool $brokenXml = false ): string
    {
        $name = 'x1sasext' . $this->uniq;
        $dir = $this->root . '/extension/' . $name;
        $this->created[] = $dir;
        $this->write( $dir . '/settings/x1sasprobe.ini.append.php',
            "<?php /* #?ini charset=\"utf-8\"?\n\n[Probe]\nFrom=extension\n*/ ?>\n" );
        $this->write( $dir . '/settings/module.ini.append.php',
            "<?php /* #?ini charset=\"utf-8\"?\n\n[ModuleSettings]\nExtensionRepositories[]=$name\n*/ ?>\n" );
        $this->write( $dir . '/modules/x1sasprobe/module.php',
            "<?php\n\$Module = array( 'name' => 'x1sasprobe' );\n\$ViewList = array();\n" );
        if ( $brokenXml )
        {
            $this->write( $dir . '/extension.xml', "<?xml version=\"1.0\"?>\n<extension><dependencies>\n" );
        }
        return $name;
    }

    private static function bootstrap( string $name ): void
    {
        eZSiteAccess::change( array( 'name' => $name, 'type' => eZSiteAccess::TYPE_STATIC ) );
        eZExtension::activateExtensions( 'access' );
        eZINI::resetAllInstances( false );
    }

    private static function writeLanguageCache( string $cacheDir ): void
    {
        if ( !is_dir( $cacheDir ) )
        {
            mkdir( $cacheDir, 0777, true );
        }
        $languages = array();
        foreach ( array( 2 => 'eng-GB', 4 => 'ger-DE', 8 => 'fre-FR' ) as $id => $locale )
        {
            $languages[] = new eZContentLanguage( array( 'id' => $id, 'locale' => $locale, 'name' => $locale, 'disabled' => 0 ) );
        }
        file_put_contents( $cacheDir . '/ezcontentlanguage_cache.php', serialize( $languages ) );
    }

    private function regional( string $locale ): array
    {
        return array(
            'RegionalSettings' => array(
                'Locale' => $locale,
                'ContentObjectLocale' => $locale,
                'TextTranslation' => 'enabled',
                'SiteLanguageList' => array( $locale ),
            ),
        );
    }

    private static function load( string $name ): void
    {
        eZSiteAccess::load( array( 'name' => $name, 'type' => eZSiteAccess::TYPE_STATIC ) );
    }

    public function testTheLocaleFollowsAGlobalLoad()
    {
        $first = $this->siteAccess( 'first', array( 'RegionalSettings' => array( 'Locale' => 'ger-DE' ) ) );
        $second = $this->siteAccess( 'second', array( 'RegionalSettings' => array( 'Locale' => 'eng-GB' ) ) );
        self::bootstrap( $first );
        $this->assertSame( 'ger-DE', eZLocale::instance()->localeCode() );

        self::load( $second );
        $this->assertSame( 'eng-GB', eZINI::instance()->variable( 'RegionalSettings', 'Locale' ),
            'an override sets Locale, the fixture cannot win' );

        $locale = eZLocale::instance();
        $this->assertSame( 'eng-GB', $locale->localeCode() );
        $this->assertSame( eZLocale::create( 'eng-GB' )->formatNumber( 1234.5 ), $locale->formatNumber( 1234.5 ) );
        $this->assertSame( eZLocale::create( 'eng-GB' )->httpLocaleCode(), $locale->httpLocaleCode() );
        $this->assertNotSame( eZLocale::create( 'ger-DE' )->formatNumber( 1234.5 ), $locale->formatNumber( 1234.5 ) );
    }

    public function testTranslationsAndDefaultLanguageFollowAGlobalLoad()
    {
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) );
        self::bootstrap( $first );
        ezpI18n::tr( 'kernel/content', 'Content' );
        $this->assertSame( 'ger-DE', eZContentObject::defaultLanguage() );

        self::load( $second );
        $this->assertSame( 'Contenu', ezpI18n::tr( 'kernel/content', 'Content' ) );
        $this->assertSame( 'fre-FR', eZContentObject::defaultLanguage() );
    }

    public function testLoadingTheCurrentSiteAccessAgainChangesNothing()
    {
        $first = $this->siteAccess( 'first', $this->regional( 'fre-FR' ) );
        self::bootstrap( $first );
        $before = array( eZLocale::instance()->localeCode(), ezpI18n::tr( 'kernel/content', 'Content' ),
            eZContentObject::defaultLanguage() );

        self::load( $first );
        $this->assertSame( $before, array( eZLocale::instance()->localeCode(), ezpI18n::tr( 'kernel/content', 'Content' ),
            eZContentObject::defaultLanguage() ) );
    }

    public function testReadingAnotherSiteAccessKeepsTheRegionalState()
    {
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) );
        self::bootstrap( $first );
        $locale = eZLocale::instance()->localeCode();
        $text = ezpI18n::tr( 'kernel/content', 'Content' );
        eZContentObject::defaultLanguage();
        $language = $GLOBALS['eZContentObjectDefaultLanguage'];

        eZSiteAccess::getIni( $second );
        $this->assertSame( $locale, eZLocale::instance()->localeCode() );
        $this->assertSame( $text, ezpI18n::tr( 'kernel/content', 'Content' ) );
        $this->assertSame( $language, $GLOBALS['eZContentObjectDefaultLanguage'] );
    }

    private static function change( string $name ): void
    {
        eZSiteAccess::change( array( 'name' => $name, 'type' => eZSiteAccess::TYPE_STATIC ) );
    }

    private static function probe(): ?string
    {
        $ini = eZINI::instance( 'x1sasprobe.ini' );
        return $ini->hasVariable( 'Probe', 'From' ) ? $ini->variable( 'Probe', 'From' ) : null;
    }

    private static function hasModuleRepository( string $extension ): bool
    {
        foreach ( eZModule::activeModuleRepositories() as $path )
        {
            if ( str_contains( $path, 'extension/' . $extension ) )
            {
                return true;
            }
        }
        return false;
    }

    public function testChangeToAnotherSiteAccessLoadsItsAccessExtensions()
    {
        $extension = $this->accessExtension();
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ), array( $extension ) );
        self::bootstrap( $first );
        $this->assertNull( self::probe() );

        self::change( $second );
        $this->assertSame( 'extension', self::probe() );
        $this->assertTrue( self::hasModuleRepository( $extension ) );
        $this->assertSame( 'fre-FR', eZINI::instance()->variable( 'RegionalSettings', 'Locale' ) );
        $this->assertSame( $second, eZSiteAccess::current()['name'] );
    }

    public function testChangeBackDropsTheAccessExtensionsOfTheSiteAccessBefore()
    {
        $extension = $this->accessExtension();
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ), array( $extension ) );
        self::bootstrap( $second );
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        $this->assertSame( 'extension', self::probe() );
        $this->assertTrue( self::hasModuleRepository( $extension ) );

        self::change( $first );
        $this->assertNull( self::probe() );
        $this->assertFalse( self::hasModuleRepository( $extension ) );
        $this->assertSame( $first, eZSiteAccess::current()['name'] );
    }

    public function testTheFirstChangeAndAChangeToTheCurrentNameStayTheBootstrapStep()
    {
        $extension = $this->accessExtension();
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ), array( $extension ) );

        // First call of the process: settings only, no access extension is activated
        self::change( $first );
        $this->assertSame( $first, eZSiteAccess::current()['name'] );
        $this->assertNull( self::probe() );

        // Same name again (a change of type or URI part): still no load
        eZSiteAccess::change( array( 'name' => $first, 'type' => eZSiteAccess::TYPE_URI, 'uri_part' => array( 'x' ) ) );
        $this->assertNull( self::probe() );
        $this->assertSame( eZSiteAccess::TYPE_URI, eZSiteAccess::current()['type'] );
    }

    public function testChangeAwayFromASiteWithItsOwnINICacheLeavesThatCacheAlone()
    {
        eZINI::setIsCacheEnabled( true );
        $first = $this->siteAccess( 'first', array( 'FileSettings' => array( 'INICacheDir' => 'site' ) ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) );
        $tmp = sys_get_temp_dir() . '/' . $first;

        self::bootstrap( $first );
        // compared as the same kind of path: the kernel writes forward slashes, the temp directory of Windows has
        // backslashes (and may be named in its short form, C:\Users\RUNNER~1)
        $this->assertSame( self::samePath( $tmp . '/cache/ini' ), self::samePath( dirname( eZINI::instance()->CacheFile ) ) );
        $cached = glob( $tmp . '/cache/ini/*' );
        $this->assertNotEmpty( $cached );

        self::change( $second );
        $this->assertSame( $second, eZSiteAccess::current()['name'] );
        $this->assertStringStartsNotWith( self::samePath( $tmp ) . '/', self::samePath( dirname( eZINI::instance()->CacheFile ) ) . '/' );
        $this->assertSame( $cached, glob( $tmp . '/cache/ini/*' ), 'the switch leaves the INI cache of the site before as it was' );
    }

    /** A path as one form: the real path of what exists (long names, no links), forward slashes, no trailing slash */
    private static function samePath( $path )
    {
        $real = realpath( $path );
        return rtrim( str_replace( '\\', '/', $real !== false ? $real : $path ), '/' );
    }

    public static function throwPoints(): array
    {
        return array( 'before' => array( 'before' ), 'after' => array( 'after' ) );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'throwPoints' )]
    public function testALocalLoadThatThrowsKeepsTheCurrentSiteAccess( string $throwAt )
    {
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) );
        self::bootstrap( $first );

        $ini = new x1sasProbeIni( 'site.ini', 'settings', null, null, true );
        $ini->throwAt = $throwAt;
        try
        {
            eZSiteAccess::load( array( 'name' => $second, 'type' => eZSiteAccess::TYPE_STATIC ), $ini );
            $this->fail( 'the probe must throw' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertSame( 'probe ' . $throwAt, $e->getMessage() );
        }
        $this->assertSame( $first, eZSiteAccess::current()['name'] );
    }

    public function testALocalLoadWithoutACurrentSiteAccessLeavesNone()
    {
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) );
        $this->assertArrayNotHasKey( 'eZCurrentAccess', $GLOBALS );

        $ini = new x1sasProbeIni( 'site.ini', 'settings', null, null, true );
        $ini->throwAt = 'after';
        try
        {
            eZSiteAccess::load( array( 'name' => $second, 'type' => eZSiteAccess::TYPE_STATIC ), $ini );
            $this->fail( 'the probe must throw' );
        }
        catch ( RuntimeException $e )
        {
        }
        $this->assertArrayNotHasKey( 'eZCurrentAccess', $GLOBALS );

        eZSiteAccess::load( array( 'name' => $second, 'type' => eZSiteAccess::TYPE_STATIC ),
            new x1sasProbeIni( 'site.ini', 'settings', null, null, true ) );
        $this->assertArrayNotHasKey( 'eZCurrentAccess', $GLOBALS );
    }

    /**
     * A broken extension.xml in an access extension makes ezpExtension::getLoadingOrder() raise a fatal user error
     * inside activateExtensions( 'access' ); the test turns that into an exception.
     */
    public function testAGlobalLoadThatThrowsKeepsTheCurrentSiteAccess()
    {
        $first = $this->siteAccess( 'first', $this->regional( 'ger-DE' ) );
        $extension = $this->accessExtension( true );
        // The switch applies the debug settings of the new siteaccess; the error is only raised with debug output on
        $second = $this->siteAccess( 'second', $this->regional( 'fre-FR' ) + array( 'DebugSettings' => array( 'DebugOutput' => 'enabled' ) ),
            array( $extension ) );
        self::bootstrap( $first );

        $oldDebug = $GLOBALS['eZDebugEnabled'] ?? null;
        $oldType = eZDebug::instance()->HandleType;
        $GLOBALS['eZDebugEnabled'] = true;
        eZDebug::setHandleType( eZDebug::HANDLE_TO_PHP );
        set_error_handler( static function ( $no, $str )
        {
            if ( $no === E_USER_ERROR )
            {
                throw new RuntimeException( $str );
            }
            return false;
        } );
        try
        {
            self::load( $second );
            $this->fail( 'the load must throw' );
        }
        catch ( Throwable $e )
        {
            $this->assertNotSame( 'the load must throw', $e->getMessage() );
        }
        finally
        {
            restore_error_handler();
            eZDebug::setHandleType( $oldType );
            if ( $oldDebug === null )
            {
                unset( $GLOBALS['eZDebugEnabled'] );
            }
            else
            {
                $GLOBALS['eZDebugEnabled'] = $oldDebug;
            }
        }
        $this->assertSame( $first, eZSiteAccess::current()['name'] );
    }
}

class x1sasProbeIni extends eZINI
{
    public $throwAt = '';

    public function resetOverrideDirs()
    {
        if ( $this->throwAt === 'before' )
        {
            throw new RuntimeException( 'probe before' );
        }
        return parent::resetOverrideDirs();
    }

    function variable( $blockName, $varName )
    {
        if ( $this->throwAt === 'after' && $blockName === 'ExtensionSettings' && $varName === 'ActiveAccessExtensions' )
        {
            throw new RuntimeException( 'probe after' );
        }
        return parent::variable( $blockName, $varName );
    }
}
