<?php
/**
 * expUpgradeGit runs git in the checkout it is given, without a database.
 *
 *  UG-01 git works in the path given, even where GitManager was made in a document root whose .git links to another
 *        repository (edit.<site> beside <site>): GitManager runs its processes in that repository's root, and
 *        before -C every call (static publishing's "status" of a 500 MB checkout, a rollback's "reset") went there
 *  UG-02 a path that is not a directory is refused, as before
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUpgradeGitTest extends PHPUnit\Framework\TestCase
{
    private static $root;

    private $dir;

    private $cwd;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 5 );
        require_once self::$root . '/kernel/classes/upgrade/expupgradegit.php';
        if ( !class_exists( 'GitManager' ) && is_file( self::$root . '/extension/git_manager/classes/git_manager.php' ) )
            require_once self::$root . '/extension/git_manager/classes/git_manager.php';
    }

    protected function setUp(): void
    {
        if ( !expUpgradeGit::available() )
            $this->markTestSkipped( 'git_manager is not installed' );
        $this->cwd = getcwd();
        $this->dir = self::$root . '/var/tmp/expUpgradeGitTest-' . getmypid();
        foreach ( array( 'site', 'docroot', 'checkout' ) as $d )
            @mkdir( "$this->dir/$d", 0700, true );
        foreach ( array( 'site', 'checkout' ) as $d )
            exec( 'git -C ' . escapeshellarg( "$this->dir/$d" ) . ' init -q 2>&1', $out, $exit );
        @symlink( '../site/.git', "$this->dir/docroot/.git" );
        $this->resetGitManager();
    }

    protected function tearDown(): void
    {
        if ( $this->cwd !== null )
            chdir( $this->cwd );
        $this->resetGitManager();
        if ( $this->dir && is_dir( $this->dir ) )
        {
            $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ),
                                                    RecursiveIteratorIterator::CHILD_FIRST );
            foreach ( $items as $item )
                $item->isDir() && !$item->isLink() ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );
            @rmdir( $this->dir );
        }
    }

    /** GitManager is a singleton that keeps the working tree it found first: make the next instance anew. */
    private function resetGitManager()
    {
        if ( !class_exists( 'GitManager' ) )
            return;
        $class = new ReflectionClass( 'GitManager' );
        foreach ( array( 'instance' => null, 'path' => './' ) as $name => $value )
            if ( $class->hasProperty( $name ) )
            {
                $property = $class->getProperty( $name );
                if ( PHP_VERSION_ID < 80100 )
                    $property->setAccessible( true );
                $property->setValue( null, $value );
            }
    }

    /** a rollback of the code asks this where languages beyond the 62nd are switched on */
    public function testCodeOfACaptionFromBeforeTheExtraLanguages()
    {
        $site = "$this->dir/site";
        $commit = function () use ( $site ) {
            $git = 'git -C ' . escapeshellarg( $site ) . ' -c user.name=test -c user.email=test@example.com ';
            exec( "$git add -A 2>&1 && $git commit -q --allow-empty -m test 2>&1", $out, $exit );
            $this->assertSame( 0, $exit, implode( ' ', $out ) );
            return trim( (string)shell_exec( "$git rev-parse HEAD" ) );
        };
        $before = $commit();
        mkdir( "$site/kernel/classes", 0700, true );
        file_put_contents( "$site/kernel/classes/expextralanguageswitch.php", '<?php' );
        $since = $commit();
        $asked = function ( $path, $head ) use ( $site ) {
            file_put_contents( "$this->dir/checkout/code.json", json_encode( array( 'repos' => array( 'x' => array( 'path' => $path, 'head' => $head ) ) ) ) );
            return expUpgradeRollback::codeWithoutExtraLanguages( "$this->dir/checkout", $site );
        };
        $this->assertTrue( $asked( $site, $before ) );
        $this->assertFalse( $asked( $site, $since ) );
        $this->assertFalse( $asked( "$this->dir/docroot", $before ), 'the checkout of something else' );
        $this->assertFalse( expUpgradeRollback::codeWithoutExtraLanguages( "$this->dir/docroot", $site ), 'a caption without code' );
    }

    public function testGitWorksInThePathGivenFromADocumentRootThatLinksGit()
    {
        chdir( "$this->dir/docroot" );
        GitManager::getInstance();
        $r = expUpgradeGit::git( "$this->dir/checkout", array( 'rev-parse', '--show-toplevel' ) );
        $this->assertTrue( $r['ok'], $r['output'] );
        // git names the top level with forward slashes, also on Windows ("D:/a/..."), where realpath() gives backslashes
        $this->assertSame( str_replace( '\\', '/', realpath( "$this->dir/checkout" ) ), str_replace( '\\', '/', trim( $r['output'] ) ) );
        $this->assertSame( realpath( "$this->dir/docroot" ), getcwd(), 'the current directory is given back' );
    }

    public function testAPathThatIsNotADirectoryIsRefused()
    {
        $this->expectException( RuntimeException::class );
        expUpgradeGit::git( "$this->dir/missing", array( 'status' ) );
    }
}
