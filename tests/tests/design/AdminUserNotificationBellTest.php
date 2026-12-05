<?php
/**
 * The bell of the user notifications in admin4's header, checked on the files alone (no database): a kernel header
 * item (design.ini [AdminHeaderSettings] HeaderItems[]) that includes the shared parts/a4_header_item.tpl with the
 * ezjscore feed usernotification::notices and the bell icon, only for a user with usernotification/use; it prints no
 * count, since it is drawn inside the header's cache block and the count comes from the feed; its texts are translated.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminUserNotificationBellTest extends PHPUnit\Framework\TestCase
{
    const BELL = 'design/admin4/templates/usernotification/header_bell.tpl';

    private static function file( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    /** The kernel registers the bell right after the reset line, so extensions still append their items. */
    public function testTheKernelRegistersTheBellAfterTheResetLine()
    {
        $ini = self::file( 'settings/design.ini' );
        $this->assertMatchesRegularExpression( '/^\[AdminHeaderSettings\]\n(#[^\n]*\n)+HeaderItems\[\]\nHeaderItems\[\]=usernotification\/header_bell\.tpl$/m', $ini );
        $this->assertSame( 1, substr_count( $ini, 'usernotification/header_bell.tpl' ) );
    }

    /** Scenarios: Three unread (markup part); No permission (header part) */
    public function testTheBellIsTheKernelItemWithTheFeedOnlyWithThePolicy()
    {
        $bell = self::file( self::BELL );
        $condition = "{if fetch( 'user', 'has_access_to', hash( 'module', 'usernotification', 'function', 'use' ) )}";
        $this->assertSame( 1, substr_count( $bell, $condition ) );
        $include = strpos( $bell, "{include uri='design:parts/a4_header_item.tpl'" );
        $this->assertNotFalse( $include );
        $this->assertLessThan( $include, strpos( $bell, $condition ), 'the item is inside the policy condition' );
        $this->assertLessThan( strrpos( $bell, '{/if}' ), $include );
        foreach ( array( "item_id='usernotification'", "item_icon='bell'", "item_url='/usernotification/list'",
                         "item_feed=concat( 'ezjscore/call/usernotification::notices::8'|ezurl( 'no' ), '?ContentType=json' )" ) as $needle )
            $this->assertStringContainsString( $needle, $bell );
        foreach ( array( 'item_label' => 'Notifications', 'item_all' => 'All notifications', 'item_empty' => 'No new notifications',
                         'item_dismiss' => 'Dismiss' ) as $input => $text )
            $this->assertStringContainsString( $input . "='" . $text . "'|i18n( 'design/admin/usernotification' )", $bell );
    }

    /** Scenario: Header cached per user: nothing in the cached markup depends on the count */
    public function testTheBellPrintsNoCount()
    {
        $bell = preg_replace( '/\{\*.*?\*\}/s', '', self::file( self::BELL ) );
        $this->assertStringNotContainsString( 'item_count', $bell );
        $this->assertDoesNotMatchRegularExpression( '/unread_count|count\(|\|count/', $bell );
        $this->assertDoesNotMatchRegularExpression( '/<style|style="|<script/i', $bell );
        $this->assertStringNotContainsString( 'Copyright', self::file( self::BELL ) );
    }

    public function testTheTextsAreTranslated()
    {
        $contexts = array( 'design/admin/usernotification' => array( 'Notifications', 'All notifications', 'No new notifications', 'Dismiss' ),
                           'kernel/usernotification' => array( 'Notifications', 'Notifications: %count new' ) );
        foreach ( array( 'share/translations/ger-DE/translation.ts', 'share/translations/untranslated/translation.ts' ) as $path )
        {
            $ts = new DOMDocument();
            $this->assertTrue( $ts->loadXML( self::file( $path ) ), $path );
            $xpath = new DOMXPath( $ts );
            foreach ( $contexts as $context => $sources )
            {
                foreach ( $sources as $source )
                {
                    $query = "//context[name='$context']/message[source='$source']/translation";
                    $this->assertSame( 1, $xpath->query( $query )->length, "$path: $context / $source" );
                    if ( strpos( $path, 'ger-DE' ) !== false )
                        $this->assertNotSame( '', trim( $xpath->query( $query )->item( 0 )->textContent ), "$path: $context / $source translated" );
                }
            }
        }
    }
}
