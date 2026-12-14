<?php
/**
 * The link of a user notification mail (an alert of a saved search, a task ...), without a database: the text part
 * of the mail is plain text with the configured https address of the site.
 *
 *  ML-01 - a path is put after the configured site address (mailpreferences.ini [LinkSettings] BaseURL), never
 *          after the host of the request (a cronjob has none: before 6.0.15 the mail said http://<server name>)
 *  ML-02 - the address is not HTML-escaped: "&" stays "&" (the text part printed "&amp;")
 *  ML-03 - a full address stays as it is; buildMail() puts the link through mailURL() only
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expUserNotificationMailLinkTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ezpINIHelper::setINISetting( 'mailpreferences.ini', 'LinkSettings', 'BaseURL', 'https://www.example.org/' );
    }

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    /** ML-01 */
    public function testAPathGoesAfterTheConfiguredSiteAddress()
    {
        $this->assertSame( 'https://www.example.org/content/search/(text)/news', expUserNotificationEmailChannel::mailURL( '/content/search/(text)/news' ) );
        $this->assertSame( 'https://www.example.org/admin/task/7', expUserNotificationEmailChannel::mailURL( 'admin/task/7' ) );
    }

    /** ML-02 */
    public function testTheAddressIsPlainText()
    {
        $url = expUserNotificationEmailChannel::mailURL( '/content/search?SearchText=a&SectionID=1' );
        $this->assertSame( 'https://www.example.org/content/search?SearchText=a&SectionID=1', $url );
        $this->assertStringNotContainsString( '&amp;', $url );
    }

    /** ML-03 */
    public function testAFullAddressStaysAndBuildMailUsesMailURL()
    {
        $this->assertSame( 'https://cdn.example.net/a?b=1&c=2', expUserNotificationEmailChannel::mailURL( 'https://cdn.example.net/a?b=1&c=2' ) );
        $code = file_get_contents( dirname( __DIR__, 5 ) . '/kernel/classes/usernotification/expusernotificationemailchannel.php' );
        $this->assertStringContainsString( '$text = rtrim( $text ) . "\n\n" . $this->absoluteUrl( $link ) . "\n";', $code );
        $this->assertMatchesRegularExpression( '/function absoluteUrl\( \$path \)\s*\{\s*return self::mailURL\( \$path \);\s*\}/', $code );
        $this->assertStringNotContainsString( 'transformURI', $code, 'the host of the request and the HTML escaping of transformURI' );
    }
}

?>
