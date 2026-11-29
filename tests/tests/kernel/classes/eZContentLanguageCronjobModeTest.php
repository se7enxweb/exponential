<?php
/**
 * The cronjob mode of eZContentLanguage (every content language is visible, not only the prioritised ones) is a
 * property of the process: expiring the language caches and switching siteaccess keep it as a script set it.
 *
 * The test writes a siteaccess of its own into settings/siteaccess/, gives it a VarDir and CacheDir under the system
 * temp directory with a language cache file, and removes everything afterwards. No database is used. It runs in its
 * own process, because it changes the global site.ini.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
class eZContentLanguageCronjobModeTest extends PHPUnit\Framework\TestCase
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
        eZContentLanguage::clearCronjobMode();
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

    /** Writes a siteaccess whose language list is the given locale; returns its name */
    private function siteAccess( string $label, string $locale ): string
    {
        $name = 'x1sas' . $label . $this->uniq;
        $tmp = sys_get_temp_dir() . '/' . $name;
        $this->created[] = $tmp;
        $this->created[] = $this->root . '/settings/siteaccess/' . $name;
        $ini = "<?php /* #?ini charset=\"utf-8\"?\n\n"
            . "[FileSettings]\nVarDir=$tmp\nCacheDir=$tmp/cache\n\n"
            . "[RegionalSettings]\nLocale=$locale\nContentObjectLocale=$locale\nSiteLanguageList[]=$locale\n"
            . "ShowUntranslatedObjects=disabled\n*/ ?>\n";
        $dir = $this->root . '/settings/siteaccess/' . $name;
        mkdir( $dir, 0777, true );
        file_put_contents( $dir . '/site.ini.append.php', $ini );
        mkdir( $tmp . '/cache', 0777, true );
        $languages = array();
        foreach ( array( 2 => 'eng-GB', 4 => 'ger-DE', 8 => 'fre-FR' ) as $id => $code )
        {
            $languages[] = new eZContentLanguage( array( 'id' => $id, 'locale' => $code, 'name' => $code, 'disabled' => 0 ) );
        }
        file_put_contents( $tmp . '/cache/ezcontentlanguage_cache.php', serialize( $languages ) );
        return $name;
    }

    private static function change( string $name ): void
    {
        eZSiteAccess::change( array( 'name' => $name, 'type' => eZSiteAccess::TYPE_STATIC ) );
    }

    public function testExpiringTheCachesKeepsTheMode()
    {
        eZContentLanguage::setCronjobMode();
        eZContentLanguage::expireCache( false );
        $this->assertTrue( $GLOBALS['eZContentLanguageCronjobMode'] );
    }

    public function testAScriptThatTurnedTheModeOnSeesEveryLanguageAfterASwitch()
    {
        $first = $this->siteAccess( 'first', 'eng-GB' );
        $second = $this->siteAccess( 'second', 'eng-GB' );
        eZContentLanguage::setCronjobMode();
        self::change( $first );
        eZINI::resetAllInstances( false );
        self::change( $second );

        $codes = eZContentLanguage::prioritizedLanguageCodes();
        $this->assertSame( 'eng-GB', $codes[0] );
        $this->assertEqualsCanonicalizing( array( 'eng-GB', 'ger-DE', 'fre-FR' ), $codes );
    }

    public function testWithoutTheModeOnlyThePrioritisedLanguagesShow()
    {
        $first = $this->siteAccess( 'first', 'eng-GB' );
        $second = $this->siteAccess( 'second', 'eng-GB' );
        self::change( $first );
        eZINI::resetAllInstances( false );
        self::change( $second );

        $this->assertSame( array( 'eng-GB' ), eZContentLanguage::prioritizedLanguageCodes() );
    }

    public function testTheCronRunnerDoesNotTurnTheModeOnBeforeInitialising()
    {
        $source = file_get_contents( $this->root . '/kernel/private/classes/commands/runcronjobs.php' );
        $this->assertDoesNotMatchRegularExpression( '/::\s*setCronjobMode\s*\(/', $source );
    }
}
