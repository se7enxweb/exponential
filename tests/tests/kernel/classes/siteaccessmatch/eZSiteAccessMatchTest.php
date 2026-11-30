<?php
/**
 * Tests of eZSiteAccess::match(), the choice of the siteaccess for a request from site.ini: the static match, the
 * default, and each MatchOrder probe (port, server variable, uri by map, element, text and regexp, host by map
 * (strict, or by HostMatchMethod and the method of an item), element, text and regexp, host_uri and its default by
 * the browser's languages (DefaultHostUriMatchMapItems), index file by element, text and regexp), the order of the probes, names that are not
 * in AvailableSiteAccessList, the name washing, and what each match leaves of the URI. Also matchText() and
 * matchRegexp() on their own.
 *
 * No database and no siteaccess; the settings are set in memory and put back in tearDown().
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZSiteAccessMatchTest extends PHPUnit\Framework\TestCase
{
    private $debugWasEnabled = null;
    private $debugOutputWas = null;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        // the status code is the process's: an earlier test may have set one (a status line, as http_response_code()
        // has no effect after an earlier header( 'HTTP/...' ) on PHP 8.5)
        if ( !headers_sent() )
            header( 'HTTP/1.1 200 OK', true, 200 );
        // and a request rule of an earlier test may have kept its request out of the caches
        unset( $GLOBALS['ezpRequestRuleNoStore'] );
        $this->set( 'SiteAccessSettings', 'StaticMatch', '' );
        $this->set( 'SiteSettings', 'DefaultAccess', 'k1default' );
        $this->set( 'SiteAccessSettings', 'AvailableSiteAccessList', array( 'k1default', 'k1eng', 'k1ger', 'k1admin', 'k1_mobile' ) );
        $this->set( 'SiteAccessSettings', 'NormalizeSANames', 'enabled' );
        $this->set( 'SiteAccessSettings', 'RedirectOnNormalize', 'disabled' );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        unset( $_SERVER['K1_SITEACCESS'], $_SERVER['HTTP_ACCEPT_LANGUAGE'] );
        if ( $this->debugWasEnabled !== null )
        {
            $GLOBALS['eZDebugEnabled'] = $this->debugWasEnabled;
            eZDebug::instance()->setMessageOutput( $this->debugOutputWas );
            $this->debugWasEnabled = null;
        }
    }

    private function set( $group, $name, $value )
    {
        ezpINIHelper::setINISetting( 'site.ini', $group, $name, $value );
    }

    /** As the web page request matches (ezpKernelWeb), the language default allowed */
    private function match( $uriString, $host = 'www.example.invalid', $port = 80, $file = '/index.php' )
    {
        $uri = new eZURI( $uriString );
        $access = eZSiteAccess::match( $uri, $host, $port, $file, true );
        $access['rest'] = $uri->elements();
        return $access;
    }

    private function assertAccess( $name, $type, $access, $rest = null, $uriPart = null )
    {
        $this->assertSame( $name, $access['name'], 'name' );
        $this->assertSame( $type, $access['type'], 'type' );
        if ( $rest !== null )
            $this->assertSame( $rest, $access['rest'], 'what is left of the uri' );
        if ( $uriPart !== null )
            $this->assertSame( $uriPart, $access['uri_part'], 'uri part' );
    }

    public function testStaticMatchWinsOverEverything()
    {
        $this->set( 'SiteAccessSettings', 'StaticMatch', 'k1ger' );
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_STATIC, $this->match( 'k1eng/content' ), 'k1eng/content', array() );
    }

    public function testNoMatchOrderGivesTheDefault()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'none' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'k1eng/content' ), 'k1eng/content' );
    }

    public function testPort()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'port' );
        $this->set( 'PortAccessSettings', '8081', 'k1admin' );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_PORT, $this->match( 'a', 'h', 8081 ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'a', 'h', 8082 ) );
    }

    public function testServerVariable()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'servervar' );
        $this->set( 'SiteAccessSettings', 'ServerVariableName', 'K1_SITEACCESS' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'a' ) );
        $_SERVER['K1_SITEACCESS'] = 'k1ger';
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_SERVER_VAR, $this->match( 'a' ) );
    }

    public function testUriElement()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'k1eng/content/view/full/2' ), 'content/view/full/2', array( 'k1eng' ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_URI, $this->match( 'nosuchaccess/content' ), 'nosuchaccess/content', array() );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_URI, $this->match( '' ), '' );
    }

    public function testUriTwoElementsAreJoinedWithUnderscore()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '2' );
        $this->assertAccess( 'k1_mobile', eZSiteAccess::TYPE_URI, $this->match( 'k1/mobile/news' ), 'news', array( 'k1', 'mobile' ) );
    }

    public function testUriElementNamesAreWashed()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $this->assertAccess( 'k1_mobile', eZSiteAccess::TYPE_URI, $this->match( 'k1-mobile/news' ), 'news' );

        $this->set( 'SiteAccessSettings', 'NormalizeSANames', 'disabled' );
        $this->assertSame( 'k1-mobile', $this->match( 'k1-mobile/news' )['name'], 'without normalizing the name is kept as given' );
    }

    public function testUriMap()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'URIMatchMapItems', array( 'en;k1eng', 'de;k1ger', 'xx;notavailable' ) );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_URI, $this->match( 'de/produkte' ), 'produkte', array( 'de' ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_URI, $this->match( 'xx/a' ), 'xx/a' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_URI, $this->match( 'fr/a' ), 'fr/a' );
    }

    public function testUriText()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPre', 'site-' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPost', '/' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'site-k1eng/news' ), 'news' );
    }

    /** Makes eZDebug keep its messages, from a clean list */
    private function collectDebugMessages()
    {
        $debug = eZDebug::instance();
        $this->debugWasEnabled = $GLOBALS['eZDebugEnabled'] ?? false;
        $this->debugOutputWas = $debug->MessageOutput;
        $GLOBALS['eZDebugEnabled'] = true;
        $debug->setMessageOutput( eZDebug::OUTPUT_MESSAGE_STORE );
        $debug->reset();
    }

    /** The messages eZDebug kept since the last reset, as one string */
    private function storedDebugMessages()
    {
        $text = '';
        foreach ( eZDebug::instance()->DebugStrings as $entry )
            $text .= $entry['String'] . "\n";
        return $text;
    }

    public function testUriTextWithOnlyAPreMarker()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPre', 'site-' );
        $this->collectDebugMessages();
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'site-k1eng' ), '' );
        $this->assertStringNotContainsString( 'Undefined variable', $this->storedDebugMessages() );
    }

    public function testHostTextWithOnlyAPostMarker()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'HostMatchSubtextPre', '' );
        $this->set( 'SiteAccessSettings', 'HostMatchSubtextPost', '.example.invalid' );
        $this->collectDebugMessages();
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'news', 'k1eng.example.invalid' ) );
        $this->assertStringNotContainsString( 'Undefined variable', $this->storedDebugMessages() );
    }

    public function testIndexTextWithOnlyOneMarker()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'index' );
        $this->set( 'SiteAccessSettings', 'IndexMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'IndexMatchSubtextPost', '.php' );
        $this->collectDebugMessages();
        $access = $this->match( 'news', 'www.example.invalid', 80, 'k1ger.php' );
        $this->assertSame( 'k1ger', $access['name'] );
        $this->assertStringNotContainsString( 'Undefined variable', $this->storedDebugMessages() );
    }

    public function testMatchTextTreatsANonStringMarkerAsEmpty()
    {
        $text = 'site-k1eng/news';
        $this->assertSame( 'k1eng/news', eZSiteAccess::matchText( $text, 'site-', false ) );
        $text = 'a-b';
        $this->assertNull( eZSiteAccess::matchText( $text, false, null ) );
        $this->assertSame( 'a-b', $text );
    }

    public function testUriRegexp()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'regexp' );
        $this->set( 'SiteAccessSettings', 'URIMatchRegexp', '^(k1[a-z]+)/' );
        $this->set( 'SiteAccessSettings', 'URIMatchRegexpItem', '1' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_URI, $this->match( 'k1ger/news' ), 'news' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_URI, $this->match( 'news/k1ger' ), 'news/k1ger' );
    }

    public function testHostElement()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'HostMatchElement', '0' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'a/b', 'k1ger.example.invalid' ), 'a/b' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'a/b', 'www.example.invalid' ) );
    }

    public function testHostMap()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array( 'admin.example.invalid;k1admin', 'de.example.invalid;k1ger' ) );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'admin.example.invalid' ), 'x' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x', 'ADMIN.example.invalid.other' ) );
    }

    /** A test host that only begins with the listed one matches with HostMatchMethod=start */
    public function testHostMapMatchesTheStartOfTheHostWhenAsked()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array( 'admin.example.invalid;k1admin', 'de.example.invalid;k1ger' ) );
        $this->set( 'SiteAccessSettings', 'HostMatchMethod', 'start' );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'admin.example.invalid.test.local' ), 'x' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'de.example.invalid' ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x', 'www.admin.example.invalid' ) );
    }

    /** The third field of an item sets its own method; the others stay strict */
    public function testHostMapItemCarriesItsOwnMethod()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMethod', 'strict' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array( 'admin.example.invalid;k1admin', 'example.invalid;k1ger;end', ';k1eng;part' ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x', 'admin.example.invalid.test.local' ) );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'de.example.invalid' ) );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'admin.example.invalid' ) );
    }

    public static function hostMatchProvider()
    {
        return array(
            array( 'www.example.com', 'www.example.com', 'strict', true ),
            array( 'www.example.com.test.local', 'www.example.com', 'strict', false ),
            array( 'www.example.com.test.local', 'www.example.com', 'start', true ),
            array( 'test.www.example.com', 'www.example.com', 'start', false ),
            array( 'test.www.example.com', 'www.example.com', 'end', true ),
            array( 'www.example.com.test', 'www.example.com', 'end', false ),
            array( 'a.www.example.com.b', 'www.example.com', 'part', true ),
            array( 'www.example.org', 'www.example.com', 'part', false ),
            array( 'www.example.com', 'www.example.com', 'begins', false ),
            // Host names do not depend on case, nor on the dot of a fully qualified name
            array( 'WWW.Example.COM', 'www.example.com', 'strict', true ),
            array( 'www.example.com.', 'WWW.EXAMPLE.COM', 'strict', true ),
            array( 'WWW.EXAMPLE.COM.test.local', 'www.example.com', 'start', true ),
            // end means the end, also where the listed host comes twice
            array( 'example.com.example.com', 'example.com', 'end', true ),
            array( 'example.com.evil', 'example.com', 'end', false ),
            // A port is not part of the host, unless the entry names one
            array( 'www.example.com:8080', 'www.example.com', 'strict', true ),
            array( 'www.example.com:8080', 'www.example.com:8080', 'strict', true ),
            array( 'www.example.com:8081', 'www.example.com:8080', 'strict', false ),
            array( '[::1]:8080', '[::1]', 'strict', true ),
            // An empty entry: every host with start and part, none with strict and end
            array( 'www.example.com', '', 'start', true ),
            array( 'www.example.com', '', 'part', true ),
            array( 'www.example.com', '', 'strict', false ),
            array( 'www.example.com', '', 'end', false ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'hostMatchProvider' )]
    public function testHostMatches( $host, $matchHost, $method, $expected )
    {
        $this->assertSame( $expected, eZSiteAccess::hostMatches( $host, $matchHost, $method ) );
    }

    /** An entry written in Unicode matches the ASCII form a browser sends */
    public function testHostMatchesAnInternationalizedName()
    {
        if ( !function_exists( 'idn_to_ascii' ) )
            $this->markTestSkipped( 'intl is not loaded' );
        $this->assertTrue( eZSiteAccess::hostMatches( 'xn--mnchen-3ya.example', 'münchen.example', 'strict' ) );
        $this->assertTrue( eZSiteAccess::hostMatches( 'www.xn--mnchen-3ya.example.test', 'www.MÜNCHEN.example', 'start' ) );
        $this->assertFalse( eZSiteAccess::hostMatches( 'xn--mnchen-3ya.example', 'munchen.example', 'strict' ) );
    }

    private function defaultHostUri()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host_uri' );
        $this->set( 'SiteAccessSettings', 'HostUriMatchMethodDefault', 'strict' );
        $this->set( 'SiteAccessSettings', 'HostUriMatchMapItems', array( 'www.example.invalid;ger;k1ger', 'www.example.invalid;eng;k1eng' ) );
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( 'www.example.invalid;ger;k1ger;default;de',
                                                                                'www.example.invalid;eng;k1eng;;en',
                                                                                'www.example.invalid;eng;k1eng' ) );
    }

    /** An address with a language segment is matched by HostUriMatchMapItems, whatever the browser wants */
    public function testHostUriWithSegmentIgnoresTheBrowserLanguage()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de-DE,de;q=0.9';
        $access = $this->match( 'eng/content/view/full/2' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_HTTP_HOST_URI, $access, 'content/view/full/2', array( 'eng' ) );
        $this->assertArrayNotHasKey( 'vary', $access );
    }

    /** Without segment the browser's most wanted language chooses, and the links get its segment */
    public function testHostUriDefaultFollowsTheBrowserLanguage()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de-CH,de;q=0.9,en;q=0.8';
        $access = $this->match( 'content/view/full/2' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_DEFAULT, $access, 'content/view/full/2', array( 'ger' ) );
        $this->assertSame( 'Accept-Language', $access['vary'] );
        $this->assertTrue( $access['redirect'], 'an entry of HostUriMatchMapItems takes ger, so the kernel sends the browser there' );

        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'fr;q=0.9, en-GB;q=0.95, de;q=0.1';
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_DEFAULT, $this->match( '' ), '', array( 'eng' ) );
    }

    /** A language the entries do not name, or none at all, takes the entry without a language */
    public function testHostUriDefaultWithoutAMatchingLanguage()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'fr-FR,fr;q=0.9,de;q=0';
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_DEFAULT, $this->match( '' ), '', array( 'eng' ) );
        unset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_DEFAULT, $this->match( '' ), '', array( 'eng' ) );
        // Another host has no default entry
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( '', 'other.example.invalid' ) );
    }

    /**
     * A German browser that switched to English stays in English: only the address without segment follows the
     * browser; every address with a segment, the start page of a language (/eng) among them, keeps its language and
     * is never sent on
     */
    public function testAfterSwitchingTheLanguageTheSegmentDecides()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de-DE,de;q=0.9';

        // The first visit: / follows the browser to German
        $first = $this->match( '' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_DEFAULT, $first, '', array( 'ger' ) );
        $this->assertTrue( $first['redirect'] );

        // The visitor switches to English: the English pages, their links and the English start page stay English
        foreach ( array( 'eng', 'eng/news/an-article', 'eng/content/view/full/2' ) as $address )
        {
            $access = $this->match( $address );
            $this->assertSame( 'k1eng', $access['name'], $address );
            $this->assertSame( array( 'eng' ), $access['uri_part'], $address );
            $this->assertArrayNotHasKey( 'redirect', $access, "$address is not sent on" );
            $this->assertArrayNotHasKey( 'vary', $access, "$address does not depend on the browser" );
        }

        // Only the address without segment asks the browser again
        $this->assertSame( 'k1ger', $this->match( 'news/an-article' )['name'] );
        $this->assertTrue( $this->match( 'news/an-article' )['redirect'] );
    }

    /** The redirect runs once: the address it sends to is taken by HostUriMatchMapItems and not sent on again */
    public function testTheRedirectRunsOnce()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de';
        $this->assertTrue( $this->match( '' )['redirect'] );
        $target = $this->match( 'ger' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_HTTP_HOST_URI, $target, '', array( 'ger' ) );
        $this->assertArrayNotHasKey( 'redirect', $target );
    }

    /** With one language variant the browser makes no difference: the redirect is the same for all, without Vary */
    public function testOneLanguageVariantIsRedirectedWithoutVary()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( 'www.example.invalid;ger;k1ger;;de', 'www.example.invalid;ger;k1ger' ) );
        $access = $this->match( 'news/an-article' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_DEFAULT, $access, 'news/an-article', array( 'ger' ) );
        $this->assertTrue( $access['redirect'] );
        $this->assertArrayNotHasKey( 'vary', $access );
    }

    /**
     * A site with a single language siteaccess under /de, on any host: / goes to /de, an address without segment to
     * the same address under /de, and /de itself stays
     */
    public function testASingleLanguageSiteSendsTheStartPageToItsSegment()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host_uri' );
        $this->set( 'SiteAccessSettings', 'HostUriMatchMethodDefault', 'strict' );
        $this->set( 'SiteAccessSettings', 'HostUriMatchMapItems', array( ';de;k1ger;part' ) );
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( ';de;k1ger;part' ) );
        unset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] );

        foreach ( array( 'www.example.invalid', 'www.example.invalid.test.local' ) as $host )
        {
            $start = $this->match( '', $host );
            $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_DEFAULT, $start, '', array( 'de' ) );
            $this->assertTrue( $start['redirect'], "/ on $host goes to /de" );
            $this->assertArrayNotHasKey( 'vary', $start );
            $this->assertSame( '/de', ezpKernelWeb::languageRedirectURI( '/de', '', '' ) );

            $this->assertTrue( $this->match( 'news/an-article', $host )['redirect'] );

            $de = $this->match( 'de', $host );
            $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_HTTP_HOST_URI, $de, '', array( 'de' ) );
            $this->assertArrayNotHasKey( 'redirect', $de, "/de on $host stays" );
        }
    }

    /** Without a probe that takes the segment the redirect would come back: the page is shown in place */
    public function testHostUriDefaultRedirectsOnlyWhereAnEntryTakesTheSegment()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de';
        $this->set( 'SiteAccessSettings', 'HostUriMatchMapItems', array( 'www.example.invalid;eng;k1eng' ) );
        $this->assertFalse( $this->match( '' )['redirect'] );

        $this->set( 'SiteAccessSettings', 'HostUriMatchMapItems', array( 'www.example.invalid;ger;k1ger' ) );
        $this->assertTrue( $this->match( '' )['redirect'] );

        $this->set( 'SiteAccessSettings', 'DefaultHostUriRedirect', 'disabled' );
        $this->assertArrayNotHasKey( 'redirect', $this->match( '' ) );
    }

    /**
     * A site whose siteaccesses are matched by the first element of the URL (MatchOrder=uri), with one language
     * siteaccess ger: / and an address without siteaccess go to /ger, /admin and /ger stay where they are
     */
    public function testUriMatchedSiteSendsAddressesWithoutSiteAccessToTheLanguage()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri;host' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array() );
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( ';k1ger;k1ger;part' ) );
        unset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] );

        $start = $this->match( '' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_URI, $start, '', array( 'k1ger' ) );
        $this->assertTrue( $start['redirect'], '/ goes to /k1ger' );
        $this->assertTrue( $this->match( 'news/an-article' )['redirect'], 'an address without siteaccess goes to /k1ger/...' );

        $admin = $this->match( 'k1admin/content/dashboard' );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_URI, $admin, 'content/dashboard' );
        $this->assertArrayNotHasKey( 'redirect', $admin, 'another siteaccess is not touched' );

        $ger = $this->match( 'k1ger/news/an-article' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_URI, $ger, 'news/an-article' );
        $this->assertArrayNotHasKey( 'redirect', $ger );
    }

    /** The redirect is checked against the probes: a segment no probe takes would come back, so there is none */
    public function testReachesSiteAccess()
    {
        $this->defaultHostUri();
        $this->assertTrue( eZSiteAccess::reachesSiteAccess( 'k1ger', 'ger/news', 'www.example.invalid' ) );
        $this->assertFalse( eZSiteAccess::reachesSiteAccess( 'k1eng', 'ger/news', 'www.example.invalid' ), 'another siteaccess' );
        $this->assertFalse( eZSiteAccess::reachesSiteAccess( 'k1ger', 'deu/news', 'www.example.invalid' ), 'no probe takes deu' );
        $this->assertFalse( eZSiteAccess::reachesSiteAccess( 'k1ger', 'ger', 'other.example.invalid' ), 'another host' );
    }

    public static function languageRedirectProvider()
    {
        return array(
            'the start page' => array( '/ger', '', '', '/ger' ),
            'a URL alias stays one' => array( '/ger', '/news/ein-artikel', '', '/ger/news/ein-artikel' ),
            'with the index file' => array( '/index.php/ger', '/content/view/full/2', '', '/index.php/ger/content/view/full/2' ),
            'the query goes along' => array( '/ger/', '/suche', '?SearchText=x&page=2', '/ger/suche?SearchText=x&page=2' ),
            'a query without path' => array( '/eng/sub', '', '?a=1', '/eng/sub?a=1' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'languageRedirectProvider' )]
    public function testLanguageRedirectURI( $indexDir, $requestURI, $query, $expected )
    {
        $this->assertSame( $expected, ezpKernelWeb::languageRedirectURI( $indexDir, $requestURI, $query ) );
    }

    public static function acceptLanguageProvider()
    {
        return array(
            array( 'de-DE,de;q=0.9,en;q=0.8', array( 'de-de', 'de', 'en' ) ),
            array( 'fr;q=0.1, EN-gb;q=0.95 , de', array( 'de', 'en-gb', 'fr' ) ),
            array( 'en;q=0, *;q=0.5, de;q=0.5', array( 'de' ) ),
            array( '', array() ),
            array( 'de;q=abc, x<y>', array( 'de' ) ),
            // A q above 1 counts as 1, the order given decides then
            array( 'en;q=7, de', array( 'en', 'de' ) ),
            // Not a language tag
            array( "-de, de-, de--ch, \r\nen, " . str_repeat( 'a', 40 ) . ', fr', array( 'en', 'fr' ) ),
            array( ';;;,,,;q=1', array() ),
            // Only the first languages of an overlong header are read
            array( str_repeat( 'xx,', 500 ) . 'de', array_fill( 0, eZSiteAccess::MAX_ACCEPTED_LANGUAGES, 'xx' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'acceptLanguageProvider' )]
    public function testAcceptedLanguages( $header, $expected )
    {
        $this->assertSame( $expected, eZSiteAccess::acceptedLanguages( $header ) );
    }

    public function testDefaultHostUriEntries()
    {
        $items = array( array( 'example.invalid', 'ger', 'k1ger', 'start', 'de' ),
                        array( 'example.invalid', 'eng/sub', 'k1eng', 'start' ),
                        array( '', 'x', 'k1admin' ),
                        array( 'example.invalid', 'y' ) );
        $this->assertSame( array( 'name' => 'k1ger', 'uri_part' => array( 'ger' ), 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( $items, 'example.invalid.test', 'strict', 'de' ) );
        $this->assertSame( array( 'name' => 'k1eng', 'uri_part' => array( 'eng', 'sub' ), 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( $items, 'example.invalid.test', 'strict', 'it' ) );
        // Without language entries for the host the answer does not vary
        $this->assertSame( array( 'name' => 'k1eng', 'uri_part' => array( 'eng', 'sub' ) ),
                           eZSiteAccess::matchDefaultHostUri( array( $items[1] ), 'example.invalid', 'strict', 'de' ) );
        // Only language entries, none accepted: no siteaccess, but the default siteaccess answers only for this
        // browser, so the answer varies
        $this->assertSame( array( 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( array( $items[0] ), 'example.invalid', 'strict', 'en' ) );
        $this->assertSame( array( 'name' => 'k1ger', 'uri_part' => array( 'ger' ), 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( array( $items[0] ), 'example.invalid', 'strict', 'de' ),
                           'and the browser it applies to is told as well' );
        $this->assertNull( eZSiteAccess::matchDefaultHostUri( $items, 'other.invalid', 'strict', 'de' ) );
    }

    /**
     * Two language entries with the same segment but another siteaccess lead to different pages: the answer varies
     * although there is only one segment
     */
    public function testTheSameSegmentForAnotherSiteAccessVaries()
    {
        $items = array( array( 'example.invalid', 'ger', 'k1ger', '', 'de' ), array( 'example.invalid', 'ger', 'k1eng' ) );
        $this->assertSame( array( 'name' => 'k1ger', 'uri_part' => array( 'ger' ), 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( $items, 'example.invalid', 'strict', 'de-AT' ) );
        $this->assertSame( array( 'name' => 'k1eng', 'uri_part' => array( 'ger' ), 'vary' => 'Accept-Language' ),
                           eZSiteAccess::matchDefaultHostUri( $items, 'example.invalid', 'strict', '' ) );
        // A language written as a locale (de_DE) matches what a browser sends (de-DE)
        $this->assertSame( 'k1ger', eZSiteAccess::matchDefaultHostUri( array( array( 'example.invalid', 'ger', 'k1ger', '', 'de_DE' ), $items[1] ),
                                                                        'example.invalid', 'strict', 'de-de;q=0.5' )['name'] );
    }

    /**
     * Only a German entry and no entry for other browsers: a German browser is sent to /ger, any other gets the
     * default siteaccess at the same address, so both answers carry Vary and neither may be cached for everyone
     */
    public function testALanguageEntryWithoutFallbackStillVariesForOtherBrowsers()
    {
        $this->defaultHostUri();
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( 'www.example.invalid;ger;k1ger;;de' ) );
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de';
        $german = $this->match( '' );
        $this->assertSame( 'k1ger', $german['name'] );
        $this->assertSame( 'Accept-Language', $german['vary'] );
        $this->assertTrue( $german['redirect'] );

        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
        $other = $this->match( '' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $other, '', array() );
        $this->assertSame( 'Accept-Language', $other['vary'] );
        $this->assertArrayNotHasKey( 'redirect', $other );
    }

    /**
     * Only the web page request asks for the language default. Any other caller of match() (the REST kernel, the
     * tree menu, extensions, scripts) leaves the parameter out and gets the probes, then DefaultAccess, as before:
     * no siteaccess by the browser's language, no redirect, no vary
     */
    public function testOnlyTheWebPageRequestGetsTheLanguageDefault()
    {
        $this->defaultHostUri();
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de-DE,de;q=0.9';
        foreach ( array( '', 'api/ezp/v2/content/objects/1', 'news/an-article' ) as $address )
        {
            foreach ( array( array(), array( false ), array( 1 ), array( 'true' ) ) as $extra )
            {
                $uri = new eZURI( $address );
                $access = eZSiteAccess::match( $uri, 'www.example.invalid', 80, '/index.php', ...$extra );
                $this->assertSame( array( 'name' => 'k1default', 'type' => eZSiteAccess::TYPE_DEFAULT, 'uri_part' => array() ), $access,
                                   "/$address without asking for the language default" );
                $this->assertSame( $address, $uri->elements(), 'the uri is left as it was' );
            }
        }
        // A probe still matches as before for every caller
        $this->assertSame( 'k1eng', eZSiteAccess::match( new eZURI( 'eng/x' ), 'www.example.invalid' )['name'] );
        // The web page request gets it
        $web = $this->match( '' );
        $this->assertSame( 'k1ger', $web['name'] );
        $this->assertTrue( $web['redirect'] );
        $this->assertSame( 'Accept-Language', $web['vary'] );
    }

    /** A siteaccess that is not in AvailableSiteAccessList is never chosen: the default siteaccess stays */
    public function testADefaultEntryForAnUnknownSiteAccessIsIgnored()
    {
        $this->defaultHostUri();
        $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', array( 'www.example.invalid;fr;k1nosuch' ) );
        $access = $this->match( 'news' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $access, 'news', array() );
        $this->assertArrayNotHasKey( 'redirect', $access );
        $this->assertArrayNotHasKey( 'vary', $access );
    }

    /** Without DefaultHostUriMatchMapItems, or with it empty as site.ini ships it, nothing changes */
    public function testWithoutTheSettingNothingChanges()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri;host' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array( 'admin.example.invalid;k1admin' ) );
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'de';
        foreach ( array( array(), array( '' ) ) as $items )
        {
            $this->set( 'SiteAccessSettings', 'DefaultHostUriMatchMapItems', $items );
            $access = $this->match( 'news' );
            $this->assertSame( array( 'name' => 'k1default', 'type' => eZSiteAccess::TYPE_URI, 'uri_part' => array(), 'rest' => 'news' ), $access );
            $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'news', 'Admin.Example.Invalid' ) );
        }
    }

    public static function redirectSafetyProvider()
    {
        return array(
            'CR and LF stay encoded' => array( "/news\r\nSet-Cookie: x=1", '', '/ger/news%0D%0ASet-Cookie:%20x=1' ),
            'a protocol relative path cannot form' => array( '//evil.example/x', '', '/ger/evil.example/x' ),
            'a backslash is encoded' => array( '/\\evil.example', '', '/ger/%5Cevil.example' ),
            'an encoded slash stays one segment' => array( '/a/b%2F%2Fc', '', '/ger/a/b%252F%252Fc' ),
            'dot segments are dropped' => array( '/../../x/./y', '', '/ger/x/y' ),
            'a percent sign is encoded' => array( '/100%', '', '/ger/100%25' ),
            'UTF-8 is percent encoded' => array( '/über-uns', '', '/ger/%C3%BCber-uns' ),
            'view parameters stay readable' => array( '/news/(offset)/10', '', '/ger/news/(offset)/10' ),
            'a query with spaces and line breaks' => array( '/s', "?q=a b\r\nX: y#frag", '/ger/s?q=a%20b%0D%0AX:%20y%23frag' ),
            'an encoded query stays as it was' => array( '', '?a=%20&b[]=1', '/ger?a=%20&b[]=1' ),
        );
    }

    /** Whatever was asked for, the Location is one path on this host and one header line */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'redirectSafetyProvider' )]
    public function testTheRedirectTargetIsAlwaysALocalPath( $requestURI, $query, $expected )
    {
        $target = ezpKernelWeb::languageRedirectURI( '/ger', $requestURI, $query );
        $this->assertSame( $expected, $target );
        $this->assertMatchesRegularExpression( '#^/[^/\\\\]#', $target );
        $this->assertDoesNotMatchRegularExpression( '/[\x00-\x20\x7f-\xff]/', $target );
    }

    /**
     * The Location is built from the index file and the segment of the entry, never from eZSys::indexDir(), which
     * leaves out the segment of the default siteaccess with RemoveSiteAccessIfDefaultAccess=enabled; an empty
     * segment would send the browser back to where it came from, so there is no redirect
     */
    public function testTheRedirectLocationNeverPointsBack()
    {
        $this->assertSame( '/ger', ezpKernelWeb::languageRedirectLocation( array( 'ger' ), '', '', '' ) );
        $this->assertSame( '/ger/news?x=1', ezpKernelWeb::languageRedirectLocation( array( 'ger' ), '', '/news', '?x=1' ) );
        $this->assertSame( '/sub/index.php/de/at/news', ezpKernelWeb::languageRedirectLocation( array( 'de', 'at' ), '/sub/index.php', '/news', '' ) );
        $this->assertNull( ezpKernelWeb::languageRedirectLocation( array(), '', '/news', '?x=1' ) );
        $this->assertNull( ezpKernelWeb::languageRedirectLocation( array( '' ), '/index.php', '', '' ) );
    }

    /** The role-aware HTTP cache does not store a page whose siteaccess the browser's language chose */
    public function testHttpCacheDoesNotStoreAPageChosenByLanguage()
    {
        $reason = new ReflectionMethod( 'ezpHttpCacheListener', 'uncacheableReason' );
        $hadAccess = array_key_exists( 'eZCurrentAccess', $GLOBALS );
        $access = $hadAccess ? $GLOBALS['eZCurrentAccess'] : null;
        try
        {
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'k1ger', 'type' => eZSiteAccess::TYPE_HTTP_HOST_URI, 'vary' => 'Accept-Language' );
            $this->assertSame( 'varies by Accept-Language', $reason->invoke( null, '<html></html>' ) );
            unset( $GLOBALS['eZCurrentAccess']['vary'] );
            $this->assertNull( $reason->invoke( null, '<html></html>' ) );
        }
        finally
        {
            if ( $hadAccess )
                $GLOBALS['eZCurrentAccess'] = $access;
            else
                unset( $GLOBALS['eZCurrentAccess'] );
        }
    }

    public function testHostText()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'HostMatchSubtextPre', 'www.' );
        $this->set( 'SiteAccessSettings', 'HostMatchSubtextPost', '.example.invalid' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'www.k1eng.example.invalid' ) );
    }

    public function testHostRegexp()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'regexp' );
        $this->set( 'SiteAccessSettings', 'HostMatchRegexp', '^(k1[a-z]+)\.example' );
        $this->set( 'SiteAccessSettings', 'HostMatchRegexpItem', '1' );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'x', 'k1admin.example.invalid' ) );
    }

    public function testIndexFile()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'index' );
        $this->set( 'SiteAccessSettings', 'IndexMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'IndexMatchElement', '1' );
        $this->assertAccess( 'k1ger', eZSiteAccess::TYPE_INDEX_FILE, $this->match( 'x', 'h', 80, 'index_k1ger.php' ) );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x', 'h', 80, 'index.html' ) );

        $this->set( 'SiteAccessSettings', 'IndexMatchType', 'regexp' );
        $this->set( 'SiteAccessSettings', 'IndexMatchRegexp', 'index_([a-z0-9]+)\.php' );
        $this->set( 'SiteAccessSettings', 'IndexMatchRegexpItem', '1' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_INDEX_FILE, $this->match( 'x', 'h', 80, '/index_k1eng.php' ) );
    }

    public function testProbesAreTriedInOrder()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'port;host;uri' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'map' );
        $this->set( 'SiteAccessSettings', 'HostMatchMapItems', array( 'admin.example.invalid;k1admin' ) );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $this->assertAccess( 'k1admin', eZSiteAccess::TYPE_HTTP_HOST, $this->match( 'k1eng/x', 'admin.example.invalid' ), 'k1eng/x' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'k1eng/x', 'www.example.invalid' ), 'x' );
    }

    public function testUnknownProbeIsSkipped()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'k1nosuchprobe' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x' ) );
    }

    public static function matchTextProvider()
    {
        return array(
            'pre and a one character post' => array( 'site-k1eng/news', 'site-', '/', 'k1eng', 'news' ),
            'pre only' => array( 'site-k1eng', 'site-', '', 'k1eng', '' ),
            'pre and a longer post' => array( 'www.k1eng.example.invalid', 'www.', '.example.invalid', 'k1eng', '' ),
            'text after a longer post is kept' => array( 'site-k1eng--news/x', 'site-', '--', 'k1eng', 'news/x' ),
            'post only' => array( 'k1eng.example.invalid', '', '.example.invalid', 'k1eng', '' ),
            'post missing' => array( 'site-k1eng', 'site-', '--', null, 'site-k1eng' ),
            'neither' => array( 'k1eng', '', '', null, 'k1eng' ),
            'pre missing' => array( 'k1eng', 'site-', '', null, 'k1eng' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('matchTextProvider')]
    public function testMatchText( $text, $pre, $post, $expected, $rest )
    {
        $this->assertSame( $expected, eZSiteAccess::matchText( $text, $pre, $post ) );
        $this->assertSame( $rest, $text );
    }

    public function testUriTextWithALongerPost()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPre', 'site-' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPost', '--' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'site-k1eng--news' ), 'news' );
    }

    public function testMatchRegexp()
    {
        $text = 'k1eng/news';
        $this->assertSame( 'k1eng', eZSiteAccess::matchRegexp( $text, '^(k1[a-z]+)', 1 ) );
        $this->assertSame( '/news', $text );
        $text = 'abc';
        $this->assertNull( eZSiteAccess::matchRegexp( $text, '^(x)', 1 ) );
        $this->assertNull( eZSiteAccess::matchRegexp( $text, '^(a)', 2 ), 'an item number past the groups' );
        $text = 'a/b/c';
        $this->assertSame( 'a/b', eZSiteAccess::matchRegexp( $text, '^(a/b)', 1 ), 'a slash in the pattern needs no escaping' );
    }

    public function testMatchRegexpRemovesOnlyTheMatchedText()
    {
        $text = 'k1eng/k1eng-news';
        $this->assertSame( 'k1eng', eZSiteAccess::matchRegexp( $text, '^(k1[a-z]+)', 1 ) );
        $this->assertSame( '/k1eng-news', $text );
    }

    public function testUriRegexpKeepsTheRestOfTheUri()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'regexp' );
        $this->set( 'SiteAccessSettings', 'URIMatchRegexp', '^(k1[a-z]+)/' );
        $this->set( 'SiteAccessSettings', 'URIMatchRegexpItem', '1' );
        $this->assertAccess( 'k1eng', eZSiteAccess::TYPE_URI, $this->match( 'k1eng/about-k1eng' ), 'about-k1eng' );
    }

    public function testHostAndIndexElementsBeyondTheEnd()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host;index' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'HostMatchElement', '5' );
        $this->set( 'SiteAccessSettings', 'IndexMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'IndexMatchElement', '3' );
        $this->assertAccess( 'k1default', eZSiteAccess::TYPE_DEFAULT, $this->match( 'x', 'localhost', 80, 'index_k1ger.php' ) );
    }

    private function redirectLocationOf( $uriString, $host = 'www.example.invalid' )
    {
        eZSiteAccessRedirectProbe::$locations = array();
        $this->set( 'SiteAccessSettings', 'RedirectOnNormalize', 'enabled' );
        $this->set( 'SiteAccessSettings', 'AvailableSiteAccessList', array( 'k1default', 'k1_mobile', 'k1_mobile_de' ) );
        $uri = new eZURI( $uriString );
        try
        {
            $access = eZSiteAccessRedirectProbe::match( $uri, $host, 80, '/index.php' );
        }
        catch ( eZSiteAccessRedirectProbeStop $e )
        {
            return eZSiteAccessRedirectProbe::$locations[0];
        }
        return $access;
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testANormalisedUriNameRedirectsToTheRestOfThePath()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $location = $this->redirectLocationOf( 'k1-mobile/foo/bar' );
        $this->assertIsString( $location );
        $this->assertStringEndsWith( '/k1_mobile/foo/bar', $location );
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testTwoUriElementsRedirectWithoutTheSecondElement()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '2' );
        $location = $this->redirectLocationOf( 'k1-mobile/de/foo' );
        $this->assertIsString( $location );
        $this->assertStringEndsWith( '/k1_mobile_de/foo', $location );
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testATextMatchRedirectsToTheRest()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'text' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPre', 'site-' );
        $this->set( 'SiteAccessSettings', 'URIMatchSubtextPost', '/' );
        $location = $this->redirectLocationOf( 'site-k1-mobile/news' );
        $this->assertIsString( $location );
        $this->assertStringEndsWith( '/k1_mobile/news', $location );
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testNothingLeftGivesNoTrailingSlash()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        $location = $this->redirectLocationOf( 'k1-mobile' );
        $this->assertIsString( $location );
        $this->assertStringEndsWith( '/k1_mobile', $location );
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testAHostMatchUsesTheWashedNameWithoutRedirect()
    {
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'host' );
        $this->set( 'SiteAccessSettings', 'HostMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'HostMatchElement', '0' );
        $access = $this->redirectLocationOf( 'foo/bar', 'k1-mobile.example.invalid' );
        $this->assertIsArray( $access, 'no redirect' );
        $this->assertSame( array(), eZSiteAccessRedirectProbe::$locations );
        $this->assertSame( 'k1_mobile', $access['name'] );
        $this->assertSame( eZSiteAccess::TYPE_HTTP_HOST, $access['type'] );
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    public function testReachesSiteAccessNeverRedirects()
    {
        $this->set( 'SiteAccessSettings', 'RedirectOnNormalize', 'enabled' );
        $this->set( 'SiteAccessSettings', 'MatchOrder', 'uri' );
        $this->set( 'SiteAccessSettings', 'URIMatchType', 'element' );
        $this->set( 'SiteAccessSettings', 'URIMatchElement', '1' );
        eZSiteAccessRedirectProbe::$locations = array();
        eZSiteAccessRedirectProbe::reachesSiteAccess( 'k1_mobile', 'k1-mobile/x', 'www.example.invalid' );
        $this->assertSame( array(), eZSiteAccessRedirectProbe::$locations );
    }

    public function testTheStatusLineFallsBackToHttp11()
    {
        $before = $_SERVER['SERVER_PROTOCOL'] ?? null;
        unset( $_SERVER['SERVER_PROTOCOL'] );
        set_error_handler( function ( $no, $msg ) { throw new RuntimeException( $msg ); } );
        try
        {
            $this->assertSame(
                array( 'HTTP/1.1 301 Moved Permanently', 'Status: 301 Moved Permanently', 'Location: /x' ),
                eZSiteAccessRedirectProbe::headersFor( '/x' ) );
            $_SERVER['SERVER_PROTOCOL'] = 'HTTP/2';
            $lines = eZSiteAccessRedirectProbe::headersFor( '/x' );
            $this->assertStringStartsWith( 'HTTP/2 ', $lines[0] );
        }
        finally
        {
            restore_error_handler();
            if ( $before === null )
                unset( $_SERVER['SERVER_PROTOCOL'] );
            else
                $_SERVER['SERVER_PROTOCOL'] = $before;
        }
    }
}

class eZSiteAccessRedirectProbeStop extends RuntimeException
{
}

/** Records the redirect the normalisation would send instead of sending it and ending the request */
class eZSiteAccessRedirectProbe extends eZSiteAccess
{
    public static $locations = array();

    protected static function sendNormalizeRedirect( $location )
    {
        self::$locations[] = $location;
        throw new eZSiteAccessRedirectProbeStop( $location );
    }

    public static function headersFor( $location )
    {
        return static::normalizeRedirectHeaders( $location );
    }
}
