<?php
/**
 * The page of the user's own notification channels (usernotification/preferences) in admin4 and the old admin design,
 * checked on the files alone (no database): the view behind usernotification/use with the form token on POST, the
 * form of switches (On[<type>][<channel>] and Shown[<type>][<channel>]) with the list channel always on, the link in
 * the My account menus, no inline styles, texts translated and the page's own rules only through the tokens.
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminUserNotificationPreferencesTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminUserNotificationPreferencesTest extends PHPUnit\Framework\TestCase
{
    const PAGES = array( 'design/admin4/templates/usernotification/preferences.tpl', 'design/admin/templates/usernotification/preferences.tpl' );
    const FORM = 'design/admin4/templates/usernotification/parts/preferences_form.tpl';
    const CONTEXT = 'design/admin/usernotification';

    private static function file( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    public function testTheViewNeedsUseAndTheFormTokenOnPost()
    {
        $module = self::file( 'kernel/usernotification/module.php' );
        $this->assertMatchesRegularExpression( "/\\\$ViewList\['preferences'\] = array\(\s*'functions' => array\( 'use' \),\s*'script' => 'preferences.php'/", $module );
        $view = self::file( 'kernel/usernotification/preferences.php' );
        $this->assertStringContainsString( 'expUserNotificationFeed::mayUse( $user )', $view );
        $this->assertStringContainsString( 'isAnonymous()', $view, 'an anonymous visitor has no account to switch' );
        $this->assertStringContainsString( 'hash_equals( (string)ezxFormToken::getToken(), $token )', $view );
        $this->assertStringContainsString( 'expUserNotificationPreferences::changes(', $view );
        $this->assertStringContainsString( 'expUserNotificationPreferences::set(', $view, 'stored through the same code as the API' );
        $this->assertStringContainsString( "redirectTo( 'usernotification/preferences/(saved)/'", $view );
        $this->assertStringNotContainsString( '$_GET', $view, 'view parameters, never GET' );
    }

    public function testBothDesignsDrawThePageWithTheSharedForm()
    {
        foreach ( self::PAGES as $page )
        {
            $tpl = self::file( $page );
            $this->assertStringContainsString( "{include uri='design:usernotification/parts/preferences_form.tpl' items=\$items saved=\$saved}", $tpl, $page );
            $this->assertStringContainsString( "'Notification channels'|i18n( '" . self::CONTEXT . "' )", $tpl, $page );
            $this->assertStringContainsString( "{'usernotification/list'|ezurl}", $tpl, $page );
        }
    }

    /** admin4 is self-contained (AdminSelfContainedTest), so the old admin design carries the same copy of the form */
    public function testBothDesignsCarryTheSameForm()
    {
        $this->assertSame( self::file( self::FORM ), self::file( 'design/admin/templates/usernotification/parts/preferences_form.tpl' ) );
    }

    public function testTheFormPostsTheSwitchesAndKeepsTheListOn()
    {
        $tpl = self::file( self::FORM );
        $this->assertSame( 1, substr_count( $tpl, '<form' ) );
        $this->assertMatchesRegularExpression( "/<form method=\"post\" action=\{'usernotification\/preferences'\|ezurl\}>/", $tpl );
        $this->assertStringContainsString( 'name="On[{$item.type|wash}][{$channel.channel|wash}]"', $tpl );
        $this->assertStringContainsString( 'name="Shown[{$item.type|wash}][{$channel.channel|wash}]"', $tpl );
        $this->assertMatchesRegularExpression( '/\{if \$channel\.required\}\s*<label class="a4-chip"><input type="checkbox" checked="checked" disabled="disabled" \/>/', $tpl, 'the list cannot be switched off and posts nothing' );
        $this->assertStringContainsString( "'Always on'|i18n( '" . self::CONTEXT . "' )", $tpl, 'not shown by colour only' );
        $this->assertStringContainsString( "'Not set up on this site'|i18n( '" . self::CONTEXT . "' )", $tpl );
        $this->assertStringContainsString( 'class="a4-table"', $tpl );
        $this->assertStringContainsString( 'class="a4-notice is-ok" role="status"', $tpl );
        $this->assertStringContainsString( 'class="a4-empty"', $tpl );
    }

    public function testNoInlineStylesNoScript()
    {
        foreach ( array_merge( self::PAGES, array( self::FORM ) ) as $path )
            $this->assertDoesNotMatchRegularExpression( '/<style|style=|<script|\bon[a-z]+=/i', self::file( $path ), $path );
    }

    public function testTheMyAccountMenusLinkThePage()
    {
        $ini = self::file( 'settings/menu.ini' );
        $this->assertStringContainsString( "Links[my_notification_channels]=usernotification/preferences\nPolicyList_my_notification_channels[]=usernotification/use", $ini );
        $this->assertStringContainsString( 'LinkIcons[my_notification_channels]=toggles', $ini );
        $this->assertSame( 1, substr_count( $ini, 'MegaMenuLinks[]=account-my_notification_channels' ), 'the Users tab; the Dashboard choice is full (19)' );
        foreach ( array( 'design/admin4/templates/parts/my/menu.tpl', 'design/admin/templates/parts/my/menu.tpl' ) as $menu )
            $this->assertStringContainsString( "'my_notification_channels', 'My notification channels'|i18n( 'design/admin/parts/my/menu' )", self::file( $menu ), $menu );
        $this->assertStringContainsString( "'account-my_notification_channels', 'My notification channels'|i18n( 'design/admin/parts/my/menu' )",
                                           self::file( 'design/admin4/templates/parts/user/mega_menu.tpl' ) );
    }

    public function testTheTextsAreTranslated()
    {
        $sources = array();
        foreach ( array_merge( self::PAGES, array( self::FORM ) ) as $path )
        {
            preg_match_all( "/'([^']+)'\|i18n\( '" . preg_quote( self::CONTEXT, '/' ) . "'/", self::file( $path ), $m );
            $sources = array_merge( $sources, $m[1] );
        }
        $sources = array( self::CONTEXT => array_unique( $sources ),
                          'design/admin/parts/my/menu' => array( 'My notification channels', 'Where you get each kind of notification: e-mail and more.' ),
                          'kernel/usernotification' => array( 'Channels' ) );
        $this->assertGreaterThan( 15, count( $sources[self::CONTEXT] ) );
        foreach ( array( 'share/translations/ger-DE/translation.ts', 'share/translations/untranslated/translation.ts', 'share/translations/eng-US/translation.ts' ) as $path )
        {
            $ts = new DOMDocument();
            $this->assertTrue( $ts->loadXML( self::file( $path ) ), $path );
            $xpath = new DOMXPath( $ts );
            foreach ( $sources as $context => $list )
                foreach ( $list as $source )
                {
                    $found = $xpath->query( "//context[name='$context']/message[source=\"$source\"]/translation" );
                    $this->assertSame( 1, $found->length, "$path: $context: $source" );
                    if ( strpos( $path, 'ger-DE' ) !== false )
                        $this->assertNotSame( '', trim( $found->item( 0 )->textContent ), "$path: $source translated" );
                }
        }
    }

    /** The page's own rules live in the module stylesheet of both designs and use tokens only */
    public function testThePageRulesAreModuleCssWithTokensOnly()
    {
        foreach ( array( 'design/admin4/stylesheets/modules/people.css', 'design/admin/stylesheets/modules/people.css' ) as $path )
        {
            $css = self::file( $path );
            $start = strpos( $css, '/* ---- notification channels' );
            $this->assertNotFalse( $start, $path );
            $block = preg_replace( '#/\*.*?\*/#s', '', substr( $css, $start ) );
            $this->assertStringContainsString( '.a4-notif-prefs', $block );
            $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(|\d+px/i', $block, $path );
        }
    }
}

?>
