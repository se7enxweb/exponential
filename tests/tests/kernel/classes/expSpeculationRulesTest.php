<?php
/**
 * Tests of expSpeculationRules (hover preloading with the Speculation Rules API) and its template operator
 * speculation_rules: the settings, the rule set and its exclusions, the JSON inside the <script> block, who gets the
 * block, and how a speculative request is told apart. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expSpeculationRulesTest extends PHPUnit\Framework\TestCase
{
    private $saved = array();

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
    }

    protected function tearDown(): void
    {
        foreach ( array_reverse( $this->saved ) as $entry )
        {
            list( $name, $had, $value ) = $entry;
            $ini = eZINI::instance();
            if ( $had )
                $ini->setVariable( 'SpeculationSettings', $name, $value );
            else
                $ini->removeSetting( 'SpeculationSettings', $name );
        }
        $this->saved = array();
    }

    private function setIni( $name, $value )
    {
        $ini = eZINI::instance();
        $had = $ini->hasVariable( 'SpeculationSettings', $name );
        $this->saved[] = array( $name, $had, $had ? $ini->variable( 'SpeculationSettings', $name ) : null );
        $ini->setVariable( 'SpeculationSettings', $name, $value );
    }

    /** the settings of the shipped settings/site.ini, read from the file itself */
    private static function shipped()
    {
        return expSpeculationRules::settingsFromIni( eZINI::fetchFromFile( 'settings/site.ini' ) );
    }

    private static function on( array $extra = array() )
    {
        return $extra + array( 'enabled' => true );
    }

    /** the conditions of the first rule of a rule set */
    private static function conditions( array $rules )
    {
        $mode = array_keys( $rules );
        return $rules[$mode[0]][0]['where']['and'];
    }

    private static function excludedPaths( array $rules )
    {
        foreach ( self::conditions( $rules ) as $c )
        {
            if ( isset( $c['not']['href_matches'] ) )
                return $c['not']['href_matches'];
        }
        return array();
    }

    private static function excludedSelectors( array $rules )
    {
        foreach ( self::conditions( $rules ) as $c )
        {
            if ( isset( $c['not']['selector_matches'] ) )
                return $c['not']['selector_matches'];
        }
        return array();
    }

    // --- settings -----------------------------------------------------------------------------------------------

    public function testOffByDefault()
    {
        $this->assertSame( array(), expSpeculationRules::rules( array() ) );
        $this->assertSame( '', expSpeculationRules::json( array() ) );
        $this->assertSame( '', expSpeculationRules::scriptTag( array() ) );
    }

    public function testShippedSiteIniIsOffAndSafe()
    {
        $s = self::shipped();
        $this->assertFalse( $s['enabled'], 'site.ini ships the feature off' );
        $this->assertSame( 'prefetch', $s['mode'] );
        $this->assertSame( 'moderate', $s['eagerness'] );
        $this->assertTrue( $s['anonymous_only'] );
        foreach ( array( '/user/*', '/*logout*', '/*login*', '/content/edit/*', '/content/download/*', '/content/action*',
                         '/layout/*', '/*vote*', '/*digg*', '/*collect*', '/*action*', '/admin/*', '/edit/*' ) as $path )
            $this->assertContains( $path, $s['exclude_paths'], "site.ini excludes $path" );
        foreach ( array( '[rel~=nofollow]', '[data-no-prefetch]', '[download]', '[href*="?"]', 'form *' ) as $selector )
            $this->assertContains( $selector, $s['exclude_selectors'], "site.ini excludes $selector" );
        $this->assertContains( 'admin', $s['exclude_siteaccesses'] );
        $this->assertContains( 'edit', $s['exclude_siteaccesses'] );
    }

    public function testSettingsFromIni()
    {
        $this->setIni( 'Enabled', 'true' );
        $this->setIni( 'Mode', 'prerender' );
        $this->setIni( 'Eagerness', 'conservative' );
        $this->setIni( 'ExcludePaths', array( '/a/*', '', '/a/*' ) );
        $s = expSpeculationRules::settingsFromIni( eZINI::instance() );
        $this->assertTrue( $s['enabled'] );
        $this->assertSame( 'prerender', $s['mode'] );
        $this->assertSame( 'conservative', $s['eagerness'] );
        $this->assertSame( array( '/a/*' ), $s['exclude_paths'], 'empty and repeated entries are dropped' );
    }

    public function testUnknownModeAndEagernessFallBackToSafeDefaults()
    {
        $s = expSpeculationRules::normalize( array( 'mode' => 'prerender-everything', 'eagerness' => 'hyper' ) );
        $this->assertSame( 'prefetch', $s['mode'] );
        $this->assertSame( 'moderate', $s['eagerness'] );
        $s = expSpeculationRules::normalize( array( 'mode' => ' PreRender ', 'eagerness' => 'EAGER' ) );
        $this->assertSame( 'prerender', $s['mode'] );
        $this->assertSame( 'eager', $s['eagerness'] );
    }

    public function testFlags()
    {
        foreach ( array( 'true', 'enabled', '1', 'yes', 'on', true ) as $v )
            $this->assertTrue( expSpeculationRules::normalize( array( 'enabled' => $v ) )['enabled'], var_export( $v, true ) );
        foreach ( array( 'false', 'disabled', '0', '', 'no', false ) as $v )
            $this->assertFalse( expSpeculationRules::normalize( array( 'enabled' => $v ) )['enabled'], var_export( $v, true ) );
    }

    // --- the rule set -------------------------------------------------------------------------------------------

    public function testRuleSetShape()
    {
        $rules = expSpeculationRules::rules( self::on( array(
            'exclude_paths' => array( '/user/*' ),
            'exclude_selectors' => array( '[rel~=nofollow]' ),
        ) ) );
        $this->assertSame( array( 'prefetch' ), array_keys( $rules ) );
        $this->assertCount( 1, $rules['prefetch'] );
        $rule = $rules['prefetch'][0];
        $this->assertSame( 'document', $rule['source'] );
        $this->assertSame( 'moderate', $rule['eagerness'] );
        $this->assertSame( array( 'href_matches' => '/*' ), $rule['where']['and'][0], 'same-origin links only' );
        $this->assertSame( array( '/user/*', '/*/user/*' ), self::excludedPaths( $rules ) );
        $this->assertSame( array( '[rel~=nofollow]' ), self::excludedSelectors( $rules ) );
    }

    public function testPrerenderModeFallsBackToPrefetchForTheSameLinks()
    {
        $rules = expSpeculationRules::rules( self::on( array( 'mode' => 'prerender', 'exclude_paths' => array( '/user/*' ) ) ) );
        $this->assertSame( array( 'prerender', 'prefetch' ), array_keys( $rules ) );
        $this->assertSame( $rules['prerender'], $rules['prefetch'] );
        $this->assertSame( array( 'prefetch' ), array_keys( expSpeculationRules::rules( self::on() ) ), 'prefetch names prefetch only' );
    }

    public function testNoExclusionsMeansOnlyTheSameOriginCondition()
    {
        $rules = expSpeculationRules::rules( self::on() );
        $this->assertSame( array( array( 'href_matches' => '/*' ) ), self::conditions( $rules ) );
    }

    public function testPathPatternsHoldBehindAnyPrefix()
    {
        $this->assertSame(
            array( '/user/*', '/*/user/*', '/*vote*', '/content/download/*', '/*/content/download/*' ),
            expSpeculationRules::pathPatterns( array( '/user/*', '/*vote*', '/content/download/*' ) )
        );
    }

    public function testPathPatternsLeaveOutRelativePatterns()
    {
        $this->assertSame( array(), expSpeculationRules::pathPatterns( array( 'user/*', '*vote*', ' ', '' ) ) );
    }

    public function testShippedExclusionsCoverTheUnsafeLinks()
    {
        $paths = self::excludedPaths( expSpeculationRules::rules( self::on( array(
            'exclude_paths' => self::shipped()['exclude_paths'],
        ) ) ) );
        $cases = array(
            '/user/logout', '/eng/user/logout', '/user/login', '/ger/user/login', '/user/register', '/user/edit/14',
            '/logout', '/login', '/content/edit/57', '/eng/content/edit/57', '/content/download/12/34',
            '/content/action', '/layout/set/print/news', '/stories/vote/12', '/digg/up/5', '/content/collectedinfo/12',
            '/admin/content/dashboard', '/edit/content/edit/1', '/ezjscore/call/x', '/var/storage/original/a.pdf',
        );
        foreach ( $cases as $path )
            $this->assertTrue( self::urlPatternListMatches( $paths, $path ), "$path is excluded" );
        foreach ( array( '/', '/news', '/news/2026/a-story', '/about/projects', '/eng/news' ) as $path )
            $this->assertFalse( self::urlPatternListMatches( $paths, $path ), "$path may be prefetched" );
    }

    // --- JSON and the block ---------------------------------------------------------------------------------------

    public function testJsonIsValidAndRoundTrips()
    {
        $settings = self::on( array( 'exclude_paths' => array( '/user/*' ), 'exclude_selectors' => array( '[href*="?"]' ) ) );
        $json = expSpeculationRules::json( $settings );
        $this->assertSame( expSpeculationRules::rules( $settings ), json_decode( $json, true ) );
        $this->assertStringContainsString( '"/user/*"', $json, 'slashes are not escaped' );
    }

    public function testJsonCannotCloseTheScriptElement()
    {
        $json = expSpeculationRules::json( self::on( array( 'exclude_selectors' => array( '</script><script>alert(1)</script>', 'a[x="&amp;"]' ) ) ) );
        $this->assertStringNotContainsString( '<', $json );
        $this->assertStringNotContainsString( '>', $json );
        $this->assertStringNotContainsString( '&', $json );
        $this->assertSame( '</script><script>alert(1)</script>', self::excludedSelectors( json_decode( $json, true ) )[0] );
    }

    public function testScriptTag()
    {
        $tag = expSpeculationRules::scriptTag( self::on() );
        $this->assertStringStartsWith( '<script type="speculationrules">{', $tag );
        $this->assertStringEndsWith( '}</script>', $tag );
    }

    // --- who gets the block -----------------------------------------------------------------------------------------

    public function testAppliesToAnonymousGetRequests()
    {
        $this->assertTrue( expSpeculationRules::applies( self::on(), array( 'anonymous' => true, 'siteaccess' => 'eng', 'method' => 'GET' ) ) );
    }

    public function testNeverForSignedInUsers()
    {
        $this->assertFalse( expSpeculationRules::applies( self::on(), array( 'anonymous' => false, 'siteaccess' => 'eng' ) ) );
        $this->assertTrue( expSpeculationRules::applies( self::on( array( 'anonymous_only' => false ) ), array( 'anonymous' => false ) ),
            'only when a site switches AnonymousOnly off' );
    }

    public function testNeverWhenOff()
    {
        $this->assertFalse( expSpeculationRules::applies( array( 'enabled' => false ), array( 'anonymous' => true ) ) );
    }

    public function testNeverOnOtherMethods()
    {
        foreach ( array( 'POST', 'HEAD', 'PUT' ) as $method )
            $this->assertFalse( expSpeculationRules::applies( self::on(), array( 'anonymous' => true, 'method' => $method ) ), $method );
    }

    public function testNeverInExcludedOrLoginSiteaccesses()
    {
        $s = self::on( array( 'exclude_siteaccesses' => array( 'admin', 'edit' ) ) );
        $this->assertFalse( expSpeculationRules::applies( $s, array( 'anonymous' => true, 'siteaccess' => 'admin' ) ) );
        $this->assertFalse( expSpeculationRules::applies( $s, array( 'anonymous' => true, 'siteaccess' => 'edit' ) ) );
        $this->assertFalse( expSpeculationRules::applies( $s, array( 'anonymous' => true, 'siteaccess' => 'intranet', 'requires_login' => true ) ),
            'a siteaccess that requires a login (its login page is anonymous)' );
        $this->assertTrue( expSpeculationRules::applies( $s, array( 'anonymous' => true, 'siteaccess' => 'eng' ) ) );
    }

    // --- speculative requests -----------------------------------------------------------------------------------------

    public function testSpeculativeRequests()
    {
        foreach ( array(
            array( 'HTTP_SEC_PURPOSE' => 'prefetch' ),
            array( 'HTTP_SEC_PURPOSE' => 'prefetch;prerender' ),
            array( 'HTTP_SEC_PURPOSE' => 'prefetch; anonymous-client-ip' ),
            array( 'HTTP_PURPOSE' => 'prefetch' ),
            array( 'HTTP_X_PURPOSE' => 'preview' ),
            array( 'HTTP_X_MOZ' => 'prefetch' ),
        ) as $server )
            $this->assertTrue( expSpeculationRules::isSpeculative( $server ), json_encode( $server ) );
        foreach ( array(
            array(),
            array( 'HTTP_SEC_PURPOSE' => '' ),
            array( 'HTTP_SEC_PURPOSE' => 'prefetcher' ),
            array( 'HTTP_SEC_FETCH_DEST' => 'document' ),
            array( 'HTTP_SEC_PURPOSE' => array( 'prefetch' ) ),
        ) as $server )
            $this->assertFalse( expSpeculationRules::isSpeculative( $server ), json_encode( $server ) );
    }

    // --- the view counter ------------------------------------------------------------------------------------------------

    public function testViewCounterLeavesOutRequestsFetchedAhead()
    {
        $parser = new expViewCountLogParser();
        $filter = new expViewCountRequestFilter();
        $line = '203.0.113.9 - - [12/Dec/2026:10:00:00 -0800] "GET /news/a-story HTTP/2.0" 200 5120 "https://example.org/" "Mozilla/5.0 (X11; Linux x86_64) Chrome/143.0"';
        $plain = $parser->parse( $line );
        $this->assertSame( '', $plain['purpose'] );
        $this->assertNull( $filter->classify( $plain ), 'a click is a view' );
        foreach ( array( '"prefetch"', '"prefetch;prerender"' ) as $field )
        {
            $record = $parser->parse( $line . ' ' . $field );
            $this->assertSame( trim( $field, '"' ), $record['purpose'] );
            $this->assertSame( 'speculative', $filter->classify( $record ), "Sec-Purpose $field is not a view" );
        }
        $this->assertSame( '', $parser->parse( $line . ' "-"' )['purpose'], 'no header logged' );
        $this->assertSame( '', $parser->parse( $line . ' "198.51.100.7"' )['purpose'], 'nginx forwarded-for' );
        $this->assertContains( 'speculative', expViewCountUpdater::REASONS );
    }

    public function testViewCounterReadsThePurposeGroupOfALineRegexp()
    {
        $parser = new expViewCountLogParser( '~^(?P<ip>\S+) \[(?P<time>[^\]]+)\] "(?P<request>[^"]*)" (?P<status>\d{3}) (?P<purpose>\S+)$~' );
        $record = $parser->parse( '203.0.113.9 [12/Dec/2026:10:00:00 -0800] "GET /news HTTP/1.1" 200 prefetch' );
        $this->assertSame( 'prefetch', $record['purpose'] );
        $this->assertSame( 'speculative', ( new expViewCountRequestFilter( array( 'skip_empty_agent' => false ) ) )->classify( $record ) );
    }

    // --- the operator ---------------------------------------------------------------------------------------------------

    public function testOperatorIsRegistered()
    {
        $eZTemplateOperatorArray = array();
        include 'kernel/common/eztemplateautoload.php';
        $found = false;
        foreach ( $eZTemplateOperatorArray as $entry )
        {
            if ( isset( $entry['class'] ) && $entry['class'] === 'expSpeculationRulesOperator' )
                $found = in_array( 'speculation_rules', $entry['operator_names'], true );
        }
        $this->assertTrue( $found );
        $op = new expSpeculationRulesOperator();
        $this->assertSame( array( 'speculation_rules' ), $op->operatorList() );
    }

    public function testOperatorWritesNothingWhileOff()
    {
        $this->setIni( 'Enabled', 'false' );
        $op = new expSpeculationRulesOperator();
        $value = 'x';
        $op->modify( null, 'speculation_rules', array(), '', '', $value, array() );
        $this->assertSame( '', $value );
    }

    public function testPagelayoutAndIncludeCallTheOperator()
    {
        $this->assertStringContainsString( '{speculation_rules()}', file_get_contents( 'design/standard/templates/page_head_speculation_rules.tpl' ) );
        $this->assertStringContainsString( "design:page_head_speculation_rules.tpl", file_get_contents( 'design/standard/templates/pagelayout.tpl' ) );
    }

    /**
     * The URL Pattern pathname match of a list, for absolute path patterns: "*" is any text (also "/"), everything else
     * literal -- the subset of the syntax the shipped patterns use.
     */
    private static function urlPatternListMatches( array $patterns, $path )
    {
        foreach ( $patterns as $p )
        {
            $re = '#^' . str_replace( '\*', '.*', preg_quote( $p, '#' ) ) . '$#';
            if ( preg_match( $re, $path ) === 1 )
                return true;
        }
        return false;
    }
}
