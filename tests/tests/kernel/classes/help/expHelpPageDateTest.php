<?php
/**
 * The date and text a help page shows follow its file, also when the file differs from the last git commit: a file
 * patch upgrade (xne) writes a newer release's pages beside a git checkout whose commits it leaves behind, and an edit
 * may not be committed yet. Fixture: a throwaway git repository in the temporary directory, no database.
 *
 *  HD-01  a committed page that is unchanged shows the date of its last commit (a real checkout, as before)
 *  HD-02  a page whose text differs from its last commit shows its file's time, and leads the latest changes
 *  HD-03  a page the release manifest (share/filelist.md5) lists that git does not is served, with its file's time;
 *         a file neither lists is still refused
 *  HD-04  CRLF line ends of a committed LF text count as the committed text
 *  HD-05  without git history (no .git) the date is the file's time
 *  HD-06  staleness(): none after a build; a cached index that no longer matches its files (text or date) is reported
 *  HD-07  the render and PDF caches are keyed on the page's text, so a changed file is rendered again
 *  HD-08  the dashboard's latest changes: the new and changed pages with their file times, newest first, merged with
 *         the commits (kept); staleness() reports a list that misses them
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expHelpPageDateTest extends PHPUnit\Framework\TestCase
{
    /** the commit date of the fixture: 2026-11-22 10:00:00 UTC */
    const COMMIT_TIME = 1795341600;

    /** @var string */
    private $root = '';

    protected function setUp(): void
    {
        $out = array();
        $rc = 1;
        @exec( 'git --version 2>/dev/null', $out, $rc );
        if ( $rc !== 0 )
            $this->markTestSkipped( 'git is not available' );
        $this->root = sys_get_temp_dir() . '/exphelp-date-' . bin2hex( random_bytes( 6 ) );
        $files = array(
            'doc/eng-us/help/database-support.md' => "# Database support\n\nMySQL, PostgreSQL.\n",
            'doc/eng-us/help/caches.md' => "# Caches\n\nClear them.\n",
            'doc/eng-us/help/lines.md' => "# Lines\n\none\ntwo\n",
        );
        foreach ( $files as $path => $content )
        {
            @mkdir( dirname( $this->root . '/' . $path ), 0777, true );
            file_put_contents( $this->root . '/' . $path, $content );
        }
        $this->git( 'init -q' );
        $this->git( 'config user.email t@example.invalid' );
        $this->git( 'config user.name T' );
        $this->git( 'config core.autocrlf false' );
        $this->git( 'add -A' );
        $date = '@' . self::COMMIT_TIME . ' +0000';
        $this->git( 'commit -q -m fixture', array( 'GIT_AUTHOR_DATE' => $date, 'GIT_COMMITTER_DATE' => $date ) );
        // the files are as old as the commit, as after a checkout
        foreach ( array_keys( $files ) as $path )
            touch( $this->root . '/' . $path, self::COMMIT_TIME + 60 );
    }

    protected function tearDown(): void
    {
        if ( $this->root !== '' )
            self::remove( $this->root );
        expHelpDocumentIndex::setInstance( null );
    }

    private function git( $args, array $env = array() )
    {
        $prefix = '';
        foreach ( $env as $name => $value )
            $prefix .= $name . '=' . escapeshellarg( $value ) . ' ';
        exec( $prefix . 'git -C ' . escapeshellarg( $this->root ) . ' ' . $args . ' 2>&1', $out, $rc );
        if ( $rc !== 0 )
            throw new RuntimeException( 'git ' . $args . ': ' . implode( "\n", $out ) );
    }

    private static function remove( $path )
    {
        if ( is_link( $path ) || is_file( $path ) )
            return unlink( $path );
        if ( !is_dir( $path ) )
            return;
        foreach ( scandir( $path ) as $name )
            if ( $name !== '.' && $name !== '..' )
                self::remove( $path . '/' . $name );
        rmdir( $path );
    }

    private function index( array $options = array() )
    {
        $allowlist = new expHelpAllowlist( array( 'root' => $this->root, 'roots' => array( 'doc' ), 'activeExtensions' => array(),
                                                  'max_size' => 1024 * 1024 ) );
        return new expHelpDocumentIndex( $allowlist, $options + array( 'root' => $this->root, 'cache_dir' => false, 'background' => false ) );
    }

    /** a file patch: new text, written now (its time is the upgrade's) */
    private function patch( $path, $text, $time )
    {
        file_put_contents( $this->root . '/' . $path, $text );
        touch( $this->root . '/' . $path, $time );
    }

    /** HD-01 */
    public function testCommittedPageShowsItsCommitDate()
    {
        $document = $this->index()->document( 'help/caches.md' );
        $this->assertNotNull( $document );
        $this->assertSame( self::COMMIT_TIME, $document['changed'] );
        $this->assertSame( 'git', $document['changed_from'] );
        $this->assertSame( expHelpAllowlist::blobId( "# Caches\n\nClear them.\n" ), $document['blob'] );
    }

    /** HD-02 */
    public function testChangedPageShowsItsFileTime()
    {
        $upgrade = self::COMMIT_TIME + 6 * 86400;
        $this->patch( 'doc/eng-us/help/database-support.md', "# Database support\n\nMySQL, PostgreSQL, SQLite with LiteFS; Odoo.\n", $upgrade );
        $index = $this->index();
        $document = $index->document( 'help/database-support.md' );
        $this->assertSame( $upgrade, $document['changed'] );
        $this->assertSame( 'file', $document['changed_from'] );
        // the body shown is the file's
        $this->assertStringContainsString( 'LiteFS', (string)$index->body( 'help/database-support.md' ) );
        // the latest changes: the patched page first, with its file's time, and once
        $recent = $index->recentChanges( 10 );
        $this->assertSame( 'help/database-support.md', $recent[0]['id'] );
        $this->assertSame( $upgrade, $recent[0]['time'] );
        $this->assertCount( 1, array_filter( $recent, function ( $c ) { return $c['id'] === 'help/database-support.md'; } ) );
        // the unchanged pages keep the commit's date
        $this->assertSame( self::COMMIT_TIME, $index->document( 'help/caches.md' )['changed'] );
    }

    /** HD-02: a file older than the commit (a copy that kept an old time) never shows a date before the commit */
    public function testChangedPageNeverOlderThanItsCommit()
    {
        $this->patch( 'doc/eng-us/help/caches.md', "# Caches\n\nClear them all.\n", self::COMMIT_TIME - 86400 );
        $document = $this->index()->document( 'help/caches.md' );
        $this->assertSame( self::COMMIT_TIME, $document['changed'] );
        $this->assertSame( 'file', $document['changed_from'] );
    }

    /** HD-03 */
    public function testManifestPageBesideAnOlderCheckout()
    {
        $upgrade = self::COMMIT_TIME + 6 * 86400;
        $this->patch( 'doc/eng-us/help/litefs.md', "# LiteFS\n\nReplicas.\n", $upgrade );
        file_put_contents( $this->root . '/doc/eng-us/help/local-note.md', "# A local note\n" );
        @mkdir( $this->root . '/share', 0777, true );
        $lines = '';
        foreach ( array( 'doc/eng-us/help/database-support.md', 'doc/eng-us/help/caches.md', 'doc/eng-us/help/lines.md',
                         'doc/eng-us/help/litefs.md' ) as $path )
            $lines .= md5_file( $this->root . '/' . $path ) . '  ' . $path . "\n";
        file_put_contents( $this->root . '/share/filelist.md5', $lines );

        $index = $this->index();
        $document = $index->document( 'help/litefs.md' );
        $this->assertNotNull( $document, 'a page of the release that git does not track yet is served' );
        $this->assertSame( $upgrade, $document['changed'] );
        $this->assertSame( 'file', $document['changed_from'] );
        $this->assertNull( $index->document( 'help/local-note.md' ), 'a file neither git nor the manifest lists is refused' );
        $this->assertFalse( $index->allowlist()->allows( 'doc/eng-us/help/local-note.md' ) );
        $this->assertSame( 'help/litefs.md', $index->recentChanges( 1 )[0]['id'] );
    }

    /** HD-04 */
    public function testCrlfCopyCountsAsCommitted()
    {
        $this->patch( 'doc/eng-us/help/lines.md', "# Lines\r\n\r\none\r\ntwo\r\n", self::COMMIT_TIME + 86400 * 3 );
        $document = $this->index()->document( 'help/lines.md' );
        $this->assertSame( self::COMMIT_TIME, $document['changed'] );
        $this->assertSame( 'git', $document['changed_from'] );
    }

    /** HD-05 */
    public function testWithoutGitHistory()
    {
        $time = self::COMMIT_TIME + 3600;
        touch( $this->root . '/doc/eng-us/help/caches.md', $time );
        $document = $this->index( array( 'git_history' => false ) )->document( 'help/caches.md' );
        $this->assertSame( $time, $document['changed'] );
        $this->assertSame( 'file', $document['changed_from'] );
        $date = expHelpDocumentIndex::pageDate( 'doc/eng-us/help/caches.md', 'x', $this->root . '/doc/eng-us/help/caches.md',
                                                array( 'changed' => array(), 'recent' => array(), 'blobs' => array() ) );
        $this->assertSame( array( 'time' => $time, 'from' => 'file' ), $date );
        // git could not list the blobs: the commit's date, as before
        $date = expHelpDocumentIndex::pageDate( 'doc/eng-us/help/caches.md', 'x', $this->root . '/doc/eng-us/help/caches.md',
                                                array( 'changed' => array( 'doc/eng-us/help/caches.md' => 100 ), 'blobs' => array() ) );
        $this->assertSame( array( 'time' => 100, 'from' => 'git' ), $date );
    }

    /** HD-06 */
    public function testStaleness()
    {
        $cache = $this->root . '/var/cache/exphelp';
        $options = array( 'cache_dir' => $cache, 'stat_files' => false );
        $this->assertSame( array(), $this->index( $options )->staleness(), 'a fresh index agrees with its files' );

        // without a look at the files the cached index stays in use after a file patch: its text is reported
        $this->patch( 'doc/eng-us/help/database-support.md', "# Database support\n\nLiteFS.\n", self::COMMIT_TIME + 86400 );
        $problems = $this->index( $options )->staleness();
        $this->assertCount( 1, $problems );
        $this->assertSame( 'help/database-support.md', $problems[0]['id'] );
        $this->assertSame( 'content', $problems[0]['problem'] );

        // built again (exp:help index --rebuild): fine; then a rewrite of the same text at another time: its date
        $this->index( $options )->rebuild();
        $this->assertSame( array(), $this->index( $options )->staleness() );
        touch( $this->root . '/doc/eng-us/help/database-support.md', self::COMMIT_TIME + 2 * 86400 );
        $problems = $this->index( $options )->staleness();
        $this->assertCount( 1, $problems );
        $this->assertSame( 'date', $problems[0]['problem'] );
        $this->assertStringContainsString( '(file)', $problems[0]['source'] );
    }

    /** HD-08 */
    public function testDashboardLatestChangesMergeFilesWithCommits()
    {
        $patched = self::COMMIT_TIME + 6 * 86400;
        $added = $patched + 60;
        $this->patch( 'doc/eng-us/help/database-support.md', "# Database support\n\nLiteFS.\n", $patched );
        $this->patch( 'doc/eng-us/help/litefs.md', "# LiteFS\n\nReplicas.\n", $added );
        @mkdir( $this->root . '/share', 0777, true );
        file_put_contents( $this->root . '/share/filelist.md5', md5_file( $this->root . '/doc/eng-us/help/litefs.md' ) . "  doc/eng-us/help/litefs.md\n" );

        $index = $this->index();
        $recent = $index->recentChanges( 10 );
        // newest first: the release's new page, the patched page (once, with its file's time), then the commits kept
        $this->assertSame( array( 'help/litefs.md', 'help/database-support.md' ), array_column( array_slice( $recent, 0, 2 ), 'id' ) );
        $this->assertSame( array( $added, $patched ), array_column( array_slice( $recent, 0, 2 ), 'time' ) );
        $rest = array_slice( $recent, 2 );
        $this->assertEqualsCanonicalizing( array( 'help/caches.md', 'help/lines.md' ), array_column( $rest, 'id' ) );
        foreach ( $rest as $change )
        {
            $this->assertSame( self::COMMIT_TIME, $change['time'] );
            $this->assertSame( 'fixture', $change['subject'] );
        }
        $this->assertSame( array(), $index->staleness(), 'the list agrees with the files' );

        // an index whose latest changes are those of the git log alone (the stale list the dashboard showed)
        $allowlist = new expHelpAllowlist( array( 'root' => $this->root, 'roots' => array( 'doc' ), 'activeExtensions' => array() ) );
        $stale = new class( $allowlist, array( 'root' => $this->root, 'cache_dir' => false, 'background' => false ) ) extends expHelpDocumentIndex {
            protected function load()
            {
                $data = parent::load();
                $this->data['recent'] = array_values( array_filter( $data['recent'], function ( $c ) { return $c['subject'] !== ''; } ) );
                return $this->data;
            }
        };
        $problems = $stale->staleness();
        $this->assertEqualsCanonicalizing( array( 'help/litefs.md', 'help/database-support.md' ), array_column( $problems, 'id' ) );
        $this->assertSame( array( 'recent', 'recent' ), array_column( $problems, 'problem' ) );
    }

    /** HD-07 */
    public function testRenderAndPdfCachesAreKeyedOnTheText()
    {
        $base = dirname( __DIR__, 5 );
        $viewer = (string)file_get_contents( $base . '/kernel/private/classes/views/exphelp/viewer.php' );
        $this->assertMatchesRegularExpression( '/\$file = \$dir \. \'\/\' \. sha1\([^;]*md5\( \(string\)\$source \)/s', $viewer,
                                               'the rendered page is cached per text of the page' );
        $pdf = (string)file_get_contents( $base . '/kernel/classes/help/exphelppdf.php' );
        $this->assertMatchesRegularExpression( '/\$key = self::cacheKey\([^;]*\$source/s', $pdf, 'the PDF is cached per text of the page' );
    }
}
