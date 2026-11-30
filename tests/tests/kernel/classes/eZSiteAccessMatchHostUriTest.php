<?php
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * File containing the eZSiteAccessMatchHostUriTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZSiteAccessMatchHostUriTest extends ezpTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        ezpINIHelper::setINISetting( "site.ini", "SiteSettings", "DefaultAccess", "admin" );
        ezpINIHelper::setINISetting( "site.ini", "SiteAccessSettings", "MatchOrder", "host_uri" );
        ezpINIHelper::setINISetting(
            "site.ini",
            "SiteAccessSettings",
            "HostUriMatchMapItems",
            array(
                "www.example.com;abcd/foo;abcd_foo",
                "www.example.com;abcdef/foo;abcdef_foo",
                "www.example.com;abc/foo;abc_foo",
                "www.example.com;abcdefg/foo;abcdefg_foo",
                "www.example.com;abcde/foo;abcde_foo",
                "www.example.com;abcd;abcd",
                "www.example.com;abcdef;abcdef",
                "www.example.com;abc;abc",
                "www.example.com;abcdefg;abcdefg",
                "www.example.com;abcde;abcde",
                "www.example.com;admin;admin",
                "www.example.com;engæ/foo;eng_foo",
                "www.example.com;engæ;eng",
                "www.example.com;de;de_site",
                "www.example.com;de.at;de_at",
                "www.example.com;a@b;at_b",
                "www.example.com;a/b;a_b",
                "www.example.com;/sl/;sl_site",
            )
        );
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    /**
     * Test for eZContentObject::versions(), fetching all of them
     */
    #[DataProvider('providerForTestMatchHostUri')]
    public function testMatchHostUri( $uri, $name, $type, $uriPart )
    {
        $this->assertEquals(
            array(
                "name" => $name,
                "type" => $type,
                "uri_part" => $uriPart,
            ),
            eZSiteAccess::match(
                new eZURI( $uri ),
                "www.example.com"
            )
        );
    }

    public static function providerForTestMatchHostUri()
    {
        return array(
            array( "", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "foo", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "admin", "admin", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "admin" ) ),
            array( "admin/", "admin", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "admin" ) ),
            array( "/admin", "admin", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "admin" ) ),
            array( "/admin/", "admin", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "admin" ) ),
            array( "admin/Foo", "admin", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "admin" ) ),
            array( "abc", "abc", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abc" ) ),
            array( "abcd", "abcd", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcd" ) ),
            array( "abcde", "abcde", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcde" ) ),
            array( "abcdef", "abcdef", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdef" ) ),
            array( "abcdefg", "abcdefg", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdefg" ) ),
            array( "abc/foo", "abc_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abc", "foo" ) ),
            array( "abcd/foo", "abcd_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcd", "foo" ) ),
            array( "abcde/foo", "abcde_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcde", "foo" ) ),
            array( "abcdef/foo", "abcdef_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdef", "foo" ) ),
            array( "abcdefg/foo", "abcdefg_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdefg", "foo" ) ),
            array( "abc/foo/", "abc_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abc", "foo" ) ),
            array( "/abcd/foo", "abcd_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcd", "foo" ) ),
            array( "/abcde/foo/", "abcde_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcde", "foo" ) ),
            array( "abcdef/foo/bar", "abcdef_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdef", "foo" ) ),
            array( "abcdefg/foo/abc", "abcdefg_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "abcdefg", "foo" ) ),
            array( "engæ", "eng", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "engæ" ) ),
            array( "engæøå", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "æeng", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "engæ/foo", "eng_foo", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "engæ", "foo" ) ),
            array( "engæ/bar", "eng", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "engæ" ) ),
            array( "engæøå/foo", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "engæ/fooæ", "eng", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "engæ" ) ),
            array( "engæøå/fooæ", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            // Whole leading segments only, compared literally
            array( "de-shop/x", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "de", "de_site", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "de" ) ),
            array( "de/x", "de_site", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "de" ) ),
            array( "de.at/x", "de_at", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "de.at" ) ),
            array( "deXat", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "a@b", "at_b", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "a@b" ) ),
            array( "a/b", "a_b", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "a", "b" ) ),
            array( "a/b/c", "a_b", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "a", "b" ) ),
            array( "a/bc", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "a/b-c", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
            array( "sl/x", "sl_site", eZSiteAccess::TYPE_HTTP_HOST_URI, array( "sl" ) ),
            array( "DE/x", "admin", eZSiteAccess::TYPE_DEFAULT, array() ),
        );
    }

}
