<?php
/**
 * autoload.php loads the installation's own vendor/autoload.php before the one of the folder above it.
 *
 * An installation kept in a folder of another installation (public_html/share.example.com inside public_html, which
 * has its own vendor/) loaded the other installation's Composer autoloader: that tree's classes and "files" (its
 * autoload.php and config.php: "Constant ... already defined" warnings) and none of this release's libraries, so
 * bin/php/upgrade.php stopped at once with "Class Exponential\Command\Kernel\Upgrade not found". The folder above is
 * only the Platform (Symfony) project's vendor/, for a legacy folder without one of its own.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/upgrade/expAutoloadOwnVendorFirstTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expAutoloadOwnVendorFirstTest extends PHPUnit\Framework\TestCase
{
    public function testOwnVendorIsCheckedBeforeTheFolderAbove()
    {
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/autoload.php' );
        $own = strpos( $source, 'file_exists( __DIR__ . "/vendor/autoload.php" )' );
        $above = strpos( $source, 'file_exists( __DIR__ . "/../vendor/autoload.php" )' );
        $this->assertNotFalse( $own, 'autoload.php checks its own vendor/autoload.php' );
        $this->assertNotFalse( $above, 'autoload.php still knows the Platform project vendor/ above it' );
        $this->assertLessThan( $above, $own, 'the own vendor/ comes first' );
    }

    public function testOnlyOneComposerAutoloaderIsLoaded()
    {
        // the two are alternatives (else if), never both
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/autoload.php' );
        $this->assertMatchesRegularExpression(
            '#else if \( file_exists\( __DIR__ \. "/vendor/autoload\.php" \) \)\s*\{\s*require_once __DIR__ \. "/vendor/autoload\.php";\s*\}\s*(//[^\n]*\n\s*)*else if \( file_exists\( __DIR__ \. "/\.\./vendor/autoload\.php" \) \)#',
            $source );
    }

    /**
     * bin/php/ezpgenerateautoloads.php loads Composer itself (it runs as Composer's post-update script) and had the
     * same order: under a parent installation the libraries stage of an upgrade stopped in its post-update-cmd.
     */
    public function testAutoloadGeneratorEntryPointChecksItsOwnVendorFirst()
    {
        $source = file_get_contents( dirname( __DIR__, 5 ) . '/bin/php/ezpgenerateautoloads.php' );
        $own = strpos( $source, 'file_exists( "{$legacyVendorDir}/autoload.php" )' );
        $above = strpos( $source, 'file_exists( "{$platformVendorDir}/autoload.php" )' );
        $this->assertNotFalse( $own );
        $this->assertNotFalse( $above );
        $this->assertLessThan( $above, $own, 'the own vendor/ comes first' );
    }
}
