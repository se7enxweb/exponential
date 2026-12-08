<?php
/**
 * The GitHub workflows (.github/workflows) give a pull request, also one from a fork,
 * the same run as a push to main.
 *
 * Read from the files, no database:
 * - PHPUnit has no paths filter: the tests read templates, stylesheets, scripts,
 *   translations, INI files and documentation, so a change to those alone has to run them;
 * - every workflow resolves the root package as dev-main (a pull request is checked out as
 *   a detached merge commit, where Composer finds no branch and every install failed);
 * - no workflow runs on pull_request_target or asks for write permissions, so the code of
 *   a fork never runs with a token that can change the repository; the one exception is the
 *   Manifest workflow (manifest.yml), which never runs for a pull request;
 * - share/filelist.md5 is refreshed before it is checked on a pull request and on main, and
 *   checked strictly on a release tag.
 *
 * Run: php vendor/bin/phpunit tests/tests/bin/CiWorkflowPullRequestTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class CiWorkflowPullRequestTest extends PHPUnit\Framework\TestCase
{
    const WORKFLOWS = array( 'phpunit.yml', 'quality.yml', 'performance.yml' );

    /**
     * Returns the text of a workflow file
     *
     * @param string $name
     * @return string
     */
    private static function workflow( $name )
    {
        $path = dirname( __DIR__, 3 ) . '/.github/workflows/' . $name;
        if ( !is_file( $path ) )
        {
            self::fail( "missing workflow $path" );
        }
        return file_get_contents( $path );
    }

    /**
     * Returns the "on:" block of a workflow, up to the next top-level key
     *
     * @param string $text
     * @return string
     */
    private static function triggers( $text )
    {
        if ( !preg_match( '/^on:\s*\n((?:[ \t]+.*\n|\s*\n)+)/m', $text, $match ) )
        {
            self::fail( 'the workflow has no on: block' );
        }
        return $match[1];
    }

    public function testPhpunitRunsForEveryPushAndPullRequest()
    {
        $triggers = self::triggers( self::workflow( 'phpunit.yml' ) );
        $this->assertMatchesRegularExpression( '/^  push:/m', $triggers );
        $this->assertMatchesRegularExpression( '/^  pull_request:/m', $triggers );
        $this->assertDoesNotMatchRegularExpression( '/^\s+paths(-ignore)?:/m', $triggers,
            'a paths filter skips the tests for changes to templates, translations, INI files and documentation' );
    }

    public function testEveryWorkflowResolvesTheRootPackageAsMain()
    {
        foreach ( self::WORKFLOWS as $name )
        {
            $this->assertMatchesRegularExpression( '/^\s+COMPOSER_ROOT_VERSION:\s*dev-main\s*$/m', self::workflow( $name ),
                "$name: a pull request's merge commit needs COMPOSER_ROOT_VERSION=dev-main for its installs" );
        }
    }

    public function testNoWorkflowGivesForkCodeAWriteToken()
    {
        foreach ( self::WORKFLOWS as $name )
        {
            $text = self::workflow( $name );
            $this->assertStringNotContainsString( 'pull_request_target', $text, "$name runs fork code with the base repository's token" );
            $this->assertMatchesRegularExpression( '/^permissions:\s*\n\s+contents:\s*read\s*$/m', $text, "$name: permissions contents: read" );
            $this->assertDoesNotMatchRegularExpression( '/:\s*write\s*$/m', $text, "$name asks for a write permission" );
        }
    }

    /**
     * Returns the text of one step of a workflow, from its "- name:" line to the next step
     *
     * @param string $text
     * @param string $name
     * @return string
     */
    private static function step( $text, $name )
    {
        if ( !preg_match( '/^(\s+)- name: ' . preg_quote( $name, '/' ) . '\s*\n(.*?)(?=^\1- name:|\z)/ms', $text, $match ) )
        {
            self::fail( "no step '$name'" );
        }
        return $match[2];
    }

    /**
     * share/filelist.md5 maintains itself: on a pull request and on a push to main the step first applies the
     * refresh of the Manifest workflow to its checkout, so a stale line of a changed file is never reported; what
     * the refresh cannot repair is a warning on a pull request and blocks main. A release tag and a manual run
     * check the committed manifest strictly, without a refresh.
     */
    public function testManifestIsRefreshedOnPullRequestsAndMainAndStrictOnTags()
    {
        $text = self::workflow( 'quality.yml' );
        $this->assertMatchesRegularExpression( "/^\s+tags:\s*\[\s*'v\*'\s*\]\s*$/m", self::triggers( $text ), 'a release tag runs Quality' );
        $step = self::step( $text, 'File manifest (share/filelist.md5)' );
        $this->assertStringNotContainsString( 'continue-on-error', $step, 'a push to main must stay blocking' );
        $this->assertMatchesRegularExpression(
            "/MANIFEST_MODE:\s*\\$\{\{\s*\(startsWith\(github\.ref, 'refs\/tags\/'\) \|\| github\.event_name == 'workflow_dispatch'\) && 'strict' \|\| \(github\.event_name == 'pull_request' && 'warning' \|\| 'refreshed'\)\s*\}\}/",
            $step, 'strict on a tag and a manual run, a warning on a pull request only' );
        $this->assertMatchesRegularExpression(
            '/if \[ "\$MANIFEST_MODE" != strict \]; then\s*\n\s*php bin\/php\/checkmanifest\.php --refresh\s*\n\s*fi/', $step,
            'no refresh in strict mode' );
        $this->assertStringContainsString( 'php bin/php/checkmanifest.php --all', $step );
        // only the warning mode ends a mismatch in exit 0; the step ends in exit 1
        $this->assertMatchesRegularExpression(
            '/if \[ "\$MANIFEST_MODE" = warning \]; then\s*\n\s*echo "::warning [^\n]*\n\s*exit 0\s*\n\s*fi/', $step );
        $this->assertMatchesRegularExpression( '/\n\s*fi\s*\n\s*exit 1\s*\n/', $step, 'a mismatch on main or a tag must exit 1' );
    }

    /**
     * The Manifest workflow is the only one with a write token: it runs on a push to main and by hand, never for a
     * pull request, so no code of a fork ever runs with it. One run at a time, never cancelled.
     */
    public function testManifestWorkflowPushesOnlyFromMain()
    {
        $text = self::workflow( 'manifest.yml' );
        $on = self::triggers( $text );
        $this->assertStringNotContainsString( 'pull_request', $text, 'manifest.yml must never run for a pull request' );
        $this->assertMatchesRegularExpression( '/^\s+push:\s*\n\s+branches:\s*\[\s*main\s*\]\s*$/m', $on );
        $this->assertStringContainsString( 'workflow_dispatch:', $on );
        $this->assertMatchesRegularExpression( '/^permissions:\s*\n\s+contents:\s*write\s*$/m', $text );
        $this->assertMatchesRegularExpression( '/^concurrency:\s*\n\s+group:\s*\S+\s*\n\s+cancel-in-progress:\s*false\s*$/m', $text );
        $this->assertStringContainsString( "github.actor != 'github-actions[bot]'", $text );
        $this->assertStringContainsString( 'sh bin/shell/refreshmanifest.sh --push', $text );
    }
}
