<?php
/**
 * The Symfony Notifier symbols the user notification service uses: every one is on the list in
 * expUserNotificationNotifierApi, exists in the installed package, and the Composer constraint admits 7.4 and 8.x.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUserNotificationNotifierApiTest extends PHPUnit\Framework\TestCase
{
    private static $root;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 5 );
        require_once self::$root . '/kernel/classes/usernotification/expusernotificationnotifierapi.php';
    }

    public function testEveryUsedNotifierSymbolIsListed()
    {
        $files = glob( self::$root . '/kernel/classes/usernotification/*.php' );
        $files = array_merge( $files, glob( self::$root . '/kernel/usernotification/*.php' ) );

        $unlisted = array();
        foreach ( $files as $file )
        {
            if ( preg_match_all( '/Symfony\\\\Component\\\\Notifier\\\\[A-Za-z\\\\]+/', str_replace( '\\\\', '\\', file_get_contents( $file ) ), $m ) )
            {
                foreach ( $m[0] as $fqcn )
                {
                    if ( !expUserNotificationNotifierApi::allowed( rtrim( $fqcn, '\\' ) ) )
                        $unlisted[$fqcn] = basename( $file );
                }
            }
        }
        $this->assertSame( array(), $unlisted, 'Notifier symbols used but not on the list' );
    }

    public function testListedClassesExist()
    {
        $this->assertNotEmpty( expUserNotificationNotifierApi::SYMBOLS );
        foreach ( expUserNotificationNotifierApi::SYMBOLS as $fqcn => $methods )
        {
            $this->assertTrue( class_exists( $fqcn ) || interface_exists( $fqcn ), "$fqcn does not exist" );
            foreach ( $methods as $method )
                $this->assertTrue( method_exists( $fqcn, $method ), "$fqcn::$method does not exist" );
        }
    }

    public function testAllowedIsExactMatchOnly()
    {
        $this->assertTrue( expUserNotificationNotifierApi::allowed( 'Symfony\Component\Notifier\Notifier' ) );
        $this->assertFalse( expUserNotificationNotifierApi::allowed( 'Symfony\Component\Notifier\Bridge\Slack\SlackTransport' ) );
        $this->assertFalse( expUserNotificationNotifierApi::allowed( 'Symfony\Component\Notifier\Notifier\Nope' ) );
    }

    public function testComposerConstraint()
    {
        $composer = json_decode( file_get_contents( self::$root . '/composer.json' ), true );
        // optional: suggested for installations, required for the kernel's own tests only
        $this->assertArrayNotHasKey( 'symfony/notifier', $composer['require'] );
        $this->assertSame( '^5.4 || ^6.4 || ^7.4 || ^8.0', $composer['require-dev']['symfony/notifier'] );
        $this->assertArrayHasKey( 'symfony/notifier', $composer['suggest'] );
        // a project created from the kernel itself (composer create-project, the installer) requires it, with the same
        // constraint; a project that only depends on the kernel (Symfony 3.4) never runs this script
        $this->assertSame( array( '@composer require --no-interaction symfony/notifier:"^5.4 || ^6.4 || ^7.4 || ^8.0"' ),
                           $composer['scripts']['post-create-project-cmd'] );
    }

    public function testNotifierIsInstalled()
    {
        $this->assertTrue( class_exists( 'Symfony\Component\Notifier\Notifier' ) );
    }
}
