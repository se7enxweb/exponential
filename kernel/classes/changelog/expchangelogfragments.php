<?php
/**
 * File containing the expChangelogFragments class.
 *
 * A pull request writes its changelog section into a file of its own, doc/changelogs/<series>/unreleased/<name>.md,
 * instead of appending it to the end of the release's changelog (doc/changelogs/6.0/6.0.15.md): every pull request
 * appended to the same last line, so each merge left all the others in conflict. New files never conflict.
 * After a merge, the Manifest workflow folds the fragments into the release's changelog (./console exp:changelog
 * fold): each fragment is appended in the order main received it (the first-parent commit that added it), separated
 * by one blank line, and removed. doc/eng-us/features/6.0/quality-checks.md, "Changelog fragments".
 *
 *   $fragments = new expChangelogFragments( '/path/to/installation' );
 *   foreach ( $fragments->series() as $series )
 *       $fragments->fold( $series );               // array( 'target' => ..., 'folded' => array( paths ) )
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expChangelogFragments
{
    /** the directory of the changelogs, relative to the installation root */
    const CHANGELOGS = 'doc/changelogs';

    /** the directory of a series' fragments, below the series directory */
    const UNRELEASED = 'unreleased';

    /** the line git log prints for each commit before its file names (a path always contains "/") */
    const COMMIT_MARK = '@commit';

    /** @var string the installation root, without a trailing slash */
    protected $root;

    /** @var callable|null function ( string $root, string $dir ): array path => order key; null runs git */
    protected $orderSource;

    /**
     * @param string $root the installation root (the git checkout)
     * @param callable|null $orderSource replaces the git lookup of when each fragment was added (tests)
     */
    public function __construct( $root, $orderSource = null )
    {
        $this->root = rtrim( (string)$root, '/' );
        $this->orderSource = $orderSource;
    }

    /**
     * The series that have an unreleased/ directory ("6.0"), in version order.
     *
     * @return string[]
     */
    public function series()
    {
        $series = array();
        foreach ( (array)glob( $this->root . '/' . self::CHANGELOGS . '/*/' . self::UNRELEASED, GLOB_ONLYDIR ) as $dir )
            $series[] = basename( dirname( $dir ) );
        usort( $series, 'version_compare' );
        return $series;
    }

    /**
     * The fragment files of a series, relative to the root, in the order they are folded: the oldest first by the
     * order key (when main received them), then by name. README.md and files starting with "." are never fragments.
     *
     * @param string $series "6.0"
     * @return string[]
     */
    public function fragments( $series )
    {
        $dir = self::CHANGELOGS . '/' . $series . '/' . self::UNRELEASED;
        $paths = array();
        foreach ( (array)glob( $this->root . '/' . $dir . '/*.md' ) as $file )
        {
            $name = basename( $file );
            if ( $name[0] === '.' || strcasecmp( $name, 'README.md' ) === 0 || !is_file( $file ) )
                continue;
            $paths[] = $dir . '/' . $name;
        }
        $order = $this->orderSource !== null ? call_user_func( $this->orderSource, $this->root, $dir ) : $this->gitOrder( $dir );
        usort( $paths, function ( $a, $b ) use ( $order ) {
            // a fragment git does not know (not committed yet) comes after every committed one
            $ka = isset( $order[$a] ) ? $order[$a] : PHP_INT_MAX;
            $kb = isset( $order[$b] ) ? $order[$b] : PHP_INT_MAX;
            return $ka === $kb ? strcmp( $a, $b ) : ( $ka < $kb ? -1 : 1 );
        } );
        return $paths;
    }

    /**
     * The changelog of a series the fragments are folded into: the file of the highest version in the series
     * directory (doc/changelogs/6.0/6.0.15.md), relative to the root; null when there is none.
     *
     * @param string $series
     * @return string|null
     */
    public function target( $series )
    {
        $best = null;
        foreach ( (array)glob( $this->root . '/' . self::CHANGELOGS . '/' . $series . '/*.md' ) as $file )
        {
            $version = basename( $file, '.md' );
            if ( !preg_match( '/^[0-9]+(\.[0-9]+)+$/', $version ) )
                continue;
            if ( $best === null || version_compare( $version, $best, '>' ) )
                $best = $version;
        }
        return $best === null ? null : self::CHANGELOGS . '/' . $series . '/' . $best . '.md';
    }

    /**
     * The changelog with the fragments appended: one blank line between the existing text and each section, the
     * result ends with one newline. Pure; nothing is written.
     *
     * @param string $changelog the text of the release's changelog
     * @param string[] $sections the fragments' texts, in order
     * @return string
     */
    public static function append( $changelog, array $sections )
    {
        $text = rtrim( str_replace( "\r\n", "\n", (string)$changelog ), "\n" );
        foreach ( $sections as $section )
        {
            $section = trim( str_replace( "\r\n", "\n", (string)$section ), "\n" );
            if ( $section === '' )
                continue;
            $text = ( $text === '' ? '' : $text . "\n\n" ) . $section;
        }
        return $text . "\n";
    }

    /**
     * A fragment's relative Markdown links, written for its place in unreleased/ (one directory below the changelog),
     * as they read from the changelog: "](../../../eng-us/x.md)" becomes "](../../eng-us/x.md)". Links with a scheme,
     * absolute paths and anchors are unchanged.
     *
     * @param string $text
     * @return string
     */
    public static function rebaseLinks( $text )
    {
        return preg_replace( '/\]\(\.\.\//', '](', (string)$text );
    }

    /**
     * Folds the fragments of a series into its changelog and removes them. With $dryRun nothing is written.
     *
     * @param string $series
     * @param bool $dryRun
     * @return array array( 'target' => path|null, 'folded' => string[] paths, 'error' => string|null )
     */
    public function fold( $series, $dryRun = false )
    {
        $fragments = $this->fragments( $series );
        $target = $this->target( $series );
        if ( !$fragments )
            return array( 'target' => $target, 'folded' => array(), 'error' => null );
        if ( $target === null )
            return array( 'target' => null, 'folded' => array(), 'error' => "no changelog of a version in " . self::CHANGELOGS . "/$series to fold into" );

        $sections = array();
        foreach ( $fragments as $path )
        {
            $text = file_get_contents( $this->root . '/' . $path );
            if ( $text === false )
                return array( 'target' => $target, 'folded' => array(), 'error' => "$path cannot be read" );
            $sections[] = self::rebaseLinks( $text );
        }
        if ( $dryRun )
            return array( 'target' => $target, 'folded' => $fragments, 'error' => null );

        $file = $this->root . '/' . $target;
        $current = file_get_contents( $file );
        if ( $current === false || file_put_contents( $file, self::append( $current, $sections ) ) === false )
            return array( 'target' => $target, 'folded' => array(), 'error' => "$target cannot be written" );
        foreach ( $fragments as $path )
        {
            if ( !unlink( $this->root . '/' . $path ) )
                return array( 'target' => $target, 'folded' => array(), 'error' => "$path cannot be removed" );
        }
        return array( 'target' => $target, 'folded' => $fragments, 'error' => null );
    }

    /**
     * When main received each fragment of a directory: path => position, from the first-parent history (the merge
     * that brought a pull request in), oldest 0. A file git does not know is missing.
     *
     * @param string $dir relative to the root
     * @return array
     */
    protected function gitOrder( $dir )
    {
        $command = 'git -C ' . escapeshellarg( $this->root ) . ' log --first-parent --reverse --diff-filter=A'
                 . ' --format=tformat:' . self::COMMIT_MARK . ' --name-only -- ' . escapeshellarg( $dir ) . ' 2>/dev/null';
        $output = array();
        exec( $command, $output, $status );
        if ( $status !== 0 )
            return array();
        return self::orderFromLog( $output );
    }

    /**
     * Parses the output of git log --format=<COMMIT_MARK> --name-only (oldest first): path => position of its first
     * commit.
     *
     * @param string[] $lines
     * @return array
     */
    public static function orderFromLog( array $lines )
    {
        $order = array();
        $position = -1;
        foreach ( $lines as $line )
        {
            $line = trim( $line );
            if ( $line === self::COMMIT_MARK )
            {
                $position++;
                continue;
            }
            if ( $line === '' )
                continue;
            if ( !isset( $order[$line] ) )
                $order[$line] = max( 0, $position );
        }
        return $order;
    }
}
