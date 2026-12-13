<?php
/**
 * Tests of expChangelogFragments: the changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md)
 * and how they are folded into the release's changelog. DB-less; works on throwaway directories (and a throwaway git
 * repository for the order main received the fragments in).
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/changelog/expChangelogFragmentsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expChangelogFragmentsTest extends PHPUnit\Framework\TestCase
{
    /** @var string[] the throwaway directories of this test */
    private $dirs = array();

    protected function tearDown(): void
    {
        foreach ( $this->dirs as $dir )
            self::removeTree( $dir );
        $this->dirs = array();
    }

    private function tree( array $files )
    {
        $root = sys_get_temp_dir() . '/exp-changelog-fragments-' . bin2hex( random_bytes( 6 ) );
        $this->dirs[] = $root;
        foreach ( $files as $path => $text )
        {
            if ( !is_dir( dirname( "$root/$path" ) ) )
                mkdir( dirname( "$root/$path" ), 0777, true );
            file_put_contents( "$root/$path", $text );
        }
        return $root;
    }

    private static function removeTree( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
                                                RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $items as $item )
            $item->isDir() && !$item->isLink() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
        rmdir( $dir );
    }

    private static function order( array $order )
    {
        return function () use ( $order ) { return $order; };
    }

    public function testAppendSeparatesEachSectionByOneBlankLineAndEndsWithOneNewline()
    {
        $this->assertSame( "# 6.0.15\n\n## a\n\n- one\n\n## b\n",
            expChangelogFragments::append( "# 6.0.15\n\n\n", array( "## a\n\n- one\n\n\n", "\n## b" ) ) );
    }

    public function testAppendSkipsEmptyFragmentsAndNormalisesLineEnds()
    {
        $this->assertSame( "# x\n\n## a\n- b\n", expChangelogFragments::append( "# x\r\n", array( "\n\n", "## a\r\n- b\r\n" ) ) );
        $this->assertSame( "# x\n", expChangelogFragments::append( '# x', array() ) );
    }

    public function testRelativeLinksAreRebasedFromUnreleasedToTheChangelogDirectory()
    {
        $this->assertSame( 'See [the cache](../../eng-us/bc/6.0/httpcache.md), [up](../x.md), [web](https://e.invalid/a), [here](#a).',
            expChangelogFragments::rebaseLinks( 'See [the cache](../../../eng-us/bc/6.0/httpcache.md), [up](../../x.md), [web](https://e.invalid/a), [here](#a).' ) );
    }

    public function testFoldRebasesTheLinksOfTheFragments()
    {
        $dir = 'doc/changelogs/6.0/unreleased';
        $root = $this->tree( array( 'doc/changelogs/6.0/6.0.15.md' => "# x\n", "$dir/a.md" => "- See [q](../../../eng-us/q.md).\n" ) );
        ( new expChangelogFragments( $root, self::order( array() ) ) )->fold( '6.0' );
        $this->assertSame( "# x\n\n- See [q](../../eng-us/q.md).\n", file_get_contents( "$root/doc/changelogs/6.0/6.0.15.md" ) );
    }

    public function testTargetIsTheChangelogOfTheHighestVersionNotTheNewestByName()
    {
        $root = $this->tree( array(
            'doc/changelogs/6.0/6.0.9.md' => "x\n", 'doc/changelogs/6.0/6.0.15.md' => "x\n",
            'doc/changelogs/6.0/6.0.2.md' => "x\n", 'doc/changelogs/6.0/README.md' => "x\n",
            'doc/changelogs/6.0/unreleased/a.md' => "x\n" ) );
        $fragments = new expChangelogFragments( $root, self::order( array() ) );
        $this->assertSame( 'doc/changelogs/6.0/6.0.15.md', $fragments->target( '6.0' ) );
        $this->assertNull( $fragments->target( '7.0' ) );
        $this->assertSame( array( '6.0' ), $fragments->series() );
    }

    public function testFragmentsFollowTheOrderMainReceivedThemUncommittedLastReadmeAndDotFilesNever()
    {
        $dir = 'doc/changelogs/6.0/unreleased';
        $root = $this->tree( array(
            "$dir/a-late.md" => "a\n", "$dir/b-early.md" => "b\n", "$dir/c-new.md" => "c\n", "$dir/0-new.md" => "0\n",
            "$dir/README.md" => "how\n", "$dir/.keep.md" => "\n", "$dir/notes.txt" => "x\n" ) );
        $fragments = new expChangelogFragments( $root, self::order( array( "$dir/b-early.md" => 0, "$dir/a-late.md" => 3 ) ) );
        $this->assertSame( array( "$dir/b-early.md", "$dir/a-late.md", "$dir/0-new.md", "$dir/c-new.md" ), $fragments->fragments( '6.0' ) );
    }

    public function testFoldAppendsTheFragmentsInOrderAndRemovesThem()
    {
        $dir = 'doc/changelogs/6.0/unreleased';
        $root = $this->tree( array(
            'doc/changelogs/6.0/6.0.15.md' => "# Changes in 6.0.15\n\n## 2026-12-11: older\n",
            "$dir/second.md" => "## 2026-12-12: second\n\n### Fixed\n\n- Fixed: two\n",
            "$dir/first.md" => "## 2026-12-12: first\n\n### Added\n\n- Added: one\n",
            "$dir/README.md" => "stays\n" ) );
        $fragments = new expChangelogFragments( $root, self::order( array( "$dir/first.md" => 0, "$dir/second.md" => 1 ) ) );
        $result = $fragments->fold( '6.0' );
        $this->assertNull( $result['error'] );
        $this->assertSame( array( "$dir/first.md", "$dir/second.md" ), $result['folded'] );
        $this->assertSame( "# Changes in 6.0.15\n\n## 2026-12-11: older\n\n## 2026-12-12: first\n\n### Added\n\n- Added: one\n\n"
                         . "## 2026-12-12: second\n\n### Fixed\n\n- Fixed: two\n", file_get_contents( "$root/doc/changelogs/6.0/6.0.15.md" ) );
        $this->assertFileDoesNotExist( "$root/$dir/first.md" );
        $this->assertFileDoesNotExist( "$root/$dir/second.md" );
        $this->assertFileExists( "$root/$dir/README.md" );
        // nothing left: a second fold changes nothing
        $this->assertSame( array(), $fragments->fold( '6.0' )['folded'] );
    }

    public function testDryRunWritesNothing()
    {
        $dir = 'doc/changelogs/6.0/unreleased';
        $root = $this->tree( array( 'doc/changelogs/6.0/6.0.15.md' => "# x\n", "$dir/a.md" => "## a\n" ) );
        $result = ( new expChangelogFragments( $root, self::order( array() ) ) )->fold( '6.0', true );
        $this->assertSame( array( "$dir/a.md" ), $result['folded'] );
        $this->assertSame( "# x\n", file_get_contents( "$root/doc/changelogs/6.0/6.0.15.md" ) );
        $this->assertFileExists( "$root/$dir/a.md" );
    }

    public function testFoldWithoutAVersionChangelogIsAnErrorAndKeepsTheFragments()
    {
        $dir = 'doc/changelogs/7.0/unreleased';
        $root = $this->tree( array( "$dir/a.md" => "## a\n" ) );
        $result = ( new expChangelogFragments( $root, self::order( array() ) ) )->fold( '7.0' );
        $this->assertNotNull( $result['error'] );
        $this->assertSame( array(), $result['folded'] );
        $this->assertFileExists( "$root/$dir/a.md" );
    }

    public function testOrderFromLogTakesTheFirstCommitThatAddedEachPath()
    {
        $lines = array( '@commit', '', 'd/b.md', '@commit', '', 'd/a.md', 'd/c.md', '@commit', '', 'd/b.md' );
        $this->assertSame( array( 'd/b.md' => 0, 'd/a.md' => 1, 'd/c.md' => 1 ), expChangelogFragments::orderFromLog( $lines ) );
    }

    public function testGitOrderFollowsTheCommitsNotTheNames()
    {
        exec( 'git --version 2>/dev/null', $out, $status );
        if ( $status !== 0 )
            $this->markTestSkipped( 'git is not installed' );
        $dir = 'doc/changelogs/6.0/unreleased';
        $root = $this->tree( array( 'doc/changelogs/6.0/6.0.15.md' => "# x\n" ) );
        $git = 'git -C ' . escapeshellarg( $root ) . ' -c user.name=t -c user.email=t@example.invalid -c commit.gpgsign=false ';
        exec( $git . 'init -q 2>&1', $out, $status );
        $this->assertSame( 0, $status, implode( "\n", $out ) );
        foreach ( array( 'z-first.md', 'a-second.md' ) as $name )
        {
            if ( !is_dir( "$root/$dir" ) )
                mkdir( "$root/$dir", 0777, true );
            file_put_contents( "$root/$dir/$name", "## $name\n" );
            exec( $git . 'add -A 2>&1 && ' . $git . 'commit -q -m ' . escapeshellarg( "Added: $name" ) . ' 2>&1', $out, $status );
            $this->assertSame( 0, $status, implode( "\n", $out ) );
        }
        file_put_contents( "$root/$dir/m-uncommitted.md", "## m\n" );
        $fragments = new expChangelogFragments( $root );
        $this->assertSame( array( "$dir/z-first.md", "$dir/a-second.md", "$dir/m-uncommitted.md" ), $fragments->fragments( '6.0' ) );
    }

    /**
     * The shipped convention: the fragments directory exists with its README, and the help never serves a fragment.
     */
    public function testTheRepositoryHasTheFragmentsDirectoryAndTheHelpLeavesItOut()
    {
        $root = dirname( __DIR__, 5 );
        $this->assertFileExists( "$root/doc/changelogs/6.0/unreleased/README.md" );
        $ini = (string)file_get_contents( "$root/settings/exphelp.ini" );
        $this->assertStringContainsString( "\nExcludePatterns[]=doc/changelogs/*/unreleased/*\n", $ini );
        $this->assertTrue( fnmatch( 'doc/changelogs/*/unreleased/*', 'doc/changelogs/6.0/unreleased/my-change.md' ) );
        $fragments = new expChangelogFragments( $root, self::order( array() ) );
        $this->assertMatchesRegularExpression( '#^doc/changelogs/6\.0/6\.0\.[0-9]+\.md$#', (string)$fragments->target( '6.0' ) );
    }
}
