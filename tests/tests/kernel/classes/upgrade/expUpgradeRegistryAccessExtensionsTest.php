<?php
/**
 * The upgrade steps of extensions that are active in a siteaccess only (ActiveAccessExtensions[]). An upgrade runs for
 * the whole installation, outside any siteaccess, so such an extension's settings/upgrade.ini.append.php was never part
 * of upgrade.ini and its steps never ran (a theme active for one siteaccess, 2026-12-08: its SSR bundle step).
 *  AE-01 a step listed by an access-only extension is found
 *  AE-02 an extension that is active globally is left to upgrade.ini (not listed twice)
 *  AE-03 an extension active nowhere, and a siteaccess without access extensions, add nothing
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUpgradeRegistryAccessExtensionsTest extends PHPUnit\Framework\TestCase
{
    /** @var string a directory below the installation (eZINI reads its directories from there) */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = 'var/tmp/exp-upgrade-access-ext-' . getmypid() . '-' . mt_rand();
        $files = array(
            'settings/site.ini' => "[ExtensionSettings]\nActiveExtensions[]\nActiveExtensions[]=globalext\n",
            'settings/siteaccess/one/site.ini.append.php' => "<?php /*\n[ExtensionSettings]\nActiveAccessExtensions[]=themeext\nActiveAccessExtensions[]=globalext\n*/ ?>\n",
            'settings/siteaccess/two/site.ini.append.php' => "<?php /*\n[SiteSettings]\nSiteName=two\n*/ ?>\n",
            'extension/themeext/settings/upgrade.ini.append.php' => "<?php /*\n[UpgradeSettings]\nExtensionStepList[]=expThemeExtBundleStep\n*/ ?>\n",
            'extension/globalext/settings/upgrade.ini.append.php' => "<?php /*\n[UpgradeSettings]\nExtensionStepList[]=expGlobalExtStep\n*/ ?>\n",
            'extension/unusedext/settings/upgrade.ini.append.php' => "<?php /*\n[UpgradeSettings]\nExtensionStepList[]=expUnusedExtStep\n*/ ?>\n",
        );
        foreach ( $files as $path => $content )
        {
            $file = $this->dir . '/' . $path;
            if ( !is_dir( dirname( $file ) ) )
                mkdir( dirname( $file ), 0777, true );
            file_put_contents( $file, $content );
        }
    }

    protected function tearDown(): void
    {
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $it as $f )
            $f->isDir() ? rmdir( $f->getPathname() ) : unlink( $f->getPathname() );
        rmdir( $this->dir );
    }

    public function testAccessOnlyExtensionStepIsFound()
    {
        $classes = expUpgradeRegistry::accessExtensionStepClasses( $this->dir . '/settings', $this->dir . '/extension' );
        $this->assertContains( 'expThemeExtBundleStep', $classes, 'AE-01' );
    }

    public function testGloballyActiveAndInactiveExtensionsAreLeftOut()
    {
        $classes = expUpgradeRegistry::accessExtensionStepClasses( $this->dir . '/settings', $this->dir . '/extension' );
        $this->assertNotContains( 'expGlobalExtStep', $classes, 'AE-02: upgrade.ini already has it' );
        $this->assertNotContains( 'expUnusedExtStep', $classes, 'AE-03: active nowhere' );
        $this->assertSame( array( 'expThemeExtBundleStep' ), $classes );
    }
}
