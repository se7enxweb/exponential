<?php
/**
 * bin/php/checkmanifest.php --refresh, the step the Manifest workflow runs on main after every merge.
 *
 * Each test builds a throwaway git repository in its own temporary directory with a copy of the
 * script and of the class it reads the manifest with, and runs the script there:
 * - a listed file that changed gets its new checksum; the order and every other line are kept;
 * - the line of a removed file is dropped;
 * - a file added since the last commit that changed the manifest is listed at its sorted place;
 * - a git file that was left out of the manifest before is never added (unlike --fix), and
 *   neither is an added file the manifest does not cover (var/);
 * - --base=<rev> chooses the commit the added files are counted from;
 * - a manifest that is current is left untouched.
 *
 * Needs git; skipped without it.
 *
 * Run: php vendor/bin/phpunit tests/tests/bin/githooks/CheckManifestRefreshTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class CheckManifestRefreshTest extends PHPUnit\Framework\TestCase
{
    private static $root;

    private $repo;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 4 );
    }

    protected function setUp(): void
    {
        exec( 'git --version 2>&1', $out, $rc );
        if ( $rc !== 0 )
        {
            $this->markTestSkipped( 'needs git' );
        }

        $this->repo = sys_get_temp_dir() . '/exp-check-manifest-refresh-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
        foreach ( array( 'bin/php', 'kernel/private/classes', 'share', 'lib', 'tests', 'var' ) as $dir )
        {
            mkdir( $this->repo . '/' . $dir, 0700, true );
        }
        copy( self::$root . '/bin/php/checkmanifest.php', $this->repo . '/bin/php/checkmanifest.php' );
        copy( self::$root . '/kernel/private/classes/expfileconsistencyreport.php', $this->repo . '/kernel/private/classes/expfileconsistencyreport.php' );
        file_put_contents( $this->repo . '/lib/a.php', "<?php\n// a\n" );
        file_put_contents( $this->repo . '/lib/c.php', "<?php\n// c\n" );
        file_put_contents( $this->repo . '/lib/e.php', "<?php\n// e\n" );
        // tracked by git, deliberately not listed
        file_put_contents( $this->repo . '/tests/left-out.php', "<?php\n" );
        $this->writeManifest( array( 'bin/php/checkmanifest.php', 'kernel/private/classes/expfileconsistencyreport.php', 'lib/a.php', 'lib/c.php', 'lib/e.php' ) );
        $this->git( 'init -q -b main' );
        $this->git( 'add -A' );
        $this->commit( 'Added: The test repository' );
    }

    protected function tearDown(): void
    {
        if ( $this->repo && is_dir( $this->repo ) )
        {
            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator( $this->repo, FilesystemIterator::SKIP_DOTS ),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ( $items as $item )
            {
                $item->isDir() && !$item->isLink() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
            }
            rmdir( $this->repo );
        }
    }

    public function testACurrentManifestIsLeftAlone()
    {
        $before = file_get_contents( $this->repo . '/share/filelist.md5' );
        list( $rc, $out ) = $this->checkManifest( '--refresh' );
        $this->assertSame( 0, $rc, $out );
        $this->assertSame( $before, file_get_contents( $this->repo . '/share/filelist.md5' ) );
        $this->assertStringContainsString( '0 checksum(s) rewritten, 0 file(s) added, 0 line(s) dropped', $out );
    }

    public function testChangedRemovedAndAddedFilesAfterAMerge()
    {
        file_put_contents( $this->repo . '/lib/c.php', "<?php\n// c changed\n" );
        unlink( $this->repo . '/lib/e.php' );
        file_put_contents( $this->repo . '/lib/b.php', "<?php\n// b, new\n" );
        file_put_contents( $this->repo . '/lib/f.php', "<?php\n// f, new\n" );
        file_put_contents( $this->repo . '/var/runtime.php', "<?php\n" );
        $this->git( 'add -A' );
        $this->commit( 'Updated: A change that leaves the manifest alone' );
        // a tracked file outside the manifest that changed stays outside it
        file_put_contents( $this->repo . '/tests/left-out.php', "<?php\n// changed\n" );
        $this->git( 'add -A' );
        $this->commit( 'Updated: The left-out test' );

        list( $rc, $out ) = $this->checkManifest( '--refresh' );
        $this->assertSame( 0, $rc, $out );
        $this->assertSame( array(
            'bin/php/checkmanifest.php',
            'kernel/private/classes/expfileconsistencyreport.php',
            'lib/a.php',
            'lib/b.php',
            'lib/c.php',
            'lib/f.php',
        ), $this->listedPaths() );
        $this->assertSame( md5_file( $this->repo . '/lib/c.php' ), $this->listedChecksums()['lib/c.php'] );
        $this->assertStringContainsString( '1 checksum(s) rewritten, 2 file(s) added, 1 line(s) dropped', $out );

        // what the Quality check runs after it on main
        list( $rc, $out ) = $this->checkManifest( '--all' );
        $this->assertSame( 0, $rc, $out );

        // the refresh of a refreshed manifest changes nothing
        $before = file_get_contents( $this->repo . '/share/filelist.md5' );
        $this->git( 'add -A' );
        $this->commit( 'Updated: share/filelist.md5 for the files changed in test' );
        list( $rc, $out ) = $this->checkManifest( '--refresh' );
        $this->assertSame( 0, $rc, $out );
        $this->assertSame( $before, file_get_contents( $this->repo . '/share/filelist.md5' ) );
    }

    public function testFilesAddedBeforeTheLastManifestCommitAreNotAdded()
    {
        file_put_contents( $this->repo . '/lib/b.php', "<?php\n" );
        $this->git( 'add -A' );
        $this->commit( 'Added: A file the manifest left out' );
        // the manifest changes afterwards (a refresh of other lines), so lib/b.php was added before it
        file_put_contents( $this->repo . '/lib/a.php', "<?php\n// a changed\n" );
        $this->writeManifest( array( 'bin/php/checkmanifest.php', 'kernel/private/classes/expfileconsistencyreport.php', 'lib/a.php', 'lib/c.php', 'lib/e.php' ) );
        $this->git( 'add -A' );
        $this->commit( 'Updated: share/filelist.md5' );

        list( $rc, $out ) = $this->checkManifest( '--refresh' );
        $this->assertSame( 0, $rc, $out );
        $this->assertNotContains( 'lib/b.php', $this->listedPaths() );

        // with an older base it is
        list( $rc, $out ) = $this->checkManifest( '--refresh', '--base=HEAD~2' );
        $this->assertSame( 0, $rc, $out );
        $this->assertContains( 'lib/b.php', $this->listedPaths() );
    }

    public function testBaseOnlyWithRefresh()
    {
        list( $rc, $out ) = $this->checkManifest( '--all', '--base=HEAD' );
        $this->assertSame( 1, $rc, $out );
        $this->assertStringContainsString( 'Usage:', $out );
    }

    private function writeManifest( array $paths )
    {
        $lines = '';
        foreach ( $paths as $path )
        {
            $lines .= md5_file( $this->repo . '/' . $path ) . '  ' . $path . "\n";
        }
        file_put_contents( $this->repo . '/share/filelist.md5', $lines );
    }

    private function listedPaths()
    {
        return array_keys( $this->listedChecksums() );
    }

    private function listedChecksums()
    {
        $sums = array();
        foreach ( file( $this->repo . '/share/filelist.md5', FILE_IGNORE_NEW_LINES ) as $line )
        {
            list( $md5, $path ) = explode( '  ', $line, 2 );
            $sums[$path] = $md5;
        }
        return $sums;
    }

    private function commit( $message )
    {
        $this->git( '-c user.name=Test -c user.email=test@example.org commit -q --no-verify -m ' . escapeshellarg( $message ) );
    }

    private function git( $arguments )
    {
        exec( 'cd ' . escapeshellarg( $this->repo ) . ' && env -u GIT_DIR -u GIT_INDEX_FILE -u GIT_WORK_TREE git ' . $arguments . ' 2>&1', $out, $rc );
        $this->assertSame( 0, $rc, "git $arguments: " . implode( "\n", $out ) );
        return trim( implode( "\n", $out ) );
    }

    private function checkManifest( ...$arguments )
    {
        // GIT_DIR and friends from a hook that runs this test must not reach the throwaway repository
        $env = 'env -u GIT_DIR -u GIT_INDEX_FILE -u GIT_WORK_TREE ';
        $command = 'cd ' . escapeshellarg( $this->repo ) . ' && ' . $env . escapeshellarg( PHP_BINARY ) . ' bin/php/checkmanifest.php';
        foreach ( $arguments as $argument )
        {
            $command .= ' ' . escapeshellarg( $argument );
        }
        exec( $command . ' 2>&1', $out, $rc );
        return array( $rc, implode( "\n", $out ) );
    }
}
