<?php
/**
 * The shortcut ./console is shipped in the installation root and runs bin/php/console.
 *
 *  RC-01  console is a file (not a link), executable, starts with #!/usr/bin/env php and requires bin/php/console
 *  RC-02  ./console list prints the same command list as php bin/php/console list
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/classes/commands/expRootConsoleShortcutTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expRootConsoleShortcutTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 6 );
    }

    public function testTheShortcutIsAnExecutableScript()
    {
        $file = self::root() . '/console';
        $this->assertFileExists( $file );
        $this->assertFalse( is_link( $file ), 'a file, so every platform and every archive carries it' );
        if ( DIRECTORY_SEPARATOR === '/' )
            $this->assertTrue( is_executable( $file ) );
        $source = file_get_contents( $file );
        $this->assertStringStartsWith( "#!/usr/bin/env php\n<?php\n", $source );
        $this->assertStringContainsString( "require __DIR__ . '/bin/php/console';", $source );
    }

    public function testItListsTheSameCommands()
    {
        if ( DIRECTORY_SEPARATOR !== '/' || !function_exists( 'shell_exec' ) )
            $this->markTestSkipped( 'runs the shortcut through a POSIX shell' );
        $php = escapeshellarg( PHP_BINARY );
        $root = self::root();
        $viaShortcut = shell_exec( "cd " . escapeshellarg( $root ) . " && $php console list 2>/dev/null" );
        $direct = shell_exec( "cd " . escapeshellarg( $root ) . " && $php bin/php/console list 2>/dev/null" );
        $this->assertNotSame( '', trim( (string)$direct ) );
        $this->assertSame( $direct, $viaShortcut );
    }
}
