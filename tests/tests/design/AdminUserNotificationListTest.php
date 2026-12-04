<?php
/**
 * The list page of the user notifications in admin4, checked on the files alone (no database): the filter form
 * (type, state, dates) answered by usernotification/action, the table with a text mark for unread rows, one form per
 * row for read, unread and delete, "Mark all as read", the pager of the other admin lists, content that is gone or
 * hidden shown as such, no inline styles, texts translated and the styles only through the palette tokens.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminUserNotificationListTest extends PHPUnit\Framework\TestCase
{
    const LIST = 'design/admin4/templates/usernotification/list.tpl';
    const CONTEXT = 'design/admin/usernotification';

    private static function file( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    private static function template()
    {
        return self::file( self::LIST );
    }

    /** Scenario: Only unread of one type (page part) */
    public function testTheFilterFormOffersTypeStateAndDatesAndIsAnsweredByTheActionView()
    {
        $tpl = self::template();
        $this->assertMatchesRegularExpression( '/<form[^>]*method="post"[^>]*action=\{[\'"]usernotification\/action[\'"]\|ezurl\}/', $tpl );
        $this->assertMatchesRegularExpression( '/<select[^>]*name="type"/', $tpl );
        $this->assertStringContainsString( '$type_labels', $tpl );
        $this->assertStringContainsString( '$filter.type', $tpl );
        foreach ( array( 'all', 'unread', 'read' ) as $state )
            $this->assertMatchesRegularExpression( '/<input[^>]*type="radio"[^>]*name="state"[^>]*value="' . $state . '"/', $tpl, $state );
        foreach ( array( 'from', 'to' ) as $date )
            $this->assertMatchesRegularExpression( '/<input[^>]*type="date"[^>]*name="' . $date . '"/', $tpl, $date );
        $this->assertMatchesRegularExpression( '/<button[^>]*name="Action"[^>]*value="filter"/', $tpl );
        // The source filter is not shown but travels along
        $this->assertMatchesRegularExpression( '/<input[^>]*type="hidden"[^>]*name="source"/', $tpl );
    }

    public function testTheTableHasTheColumnsAndAMarkThatIsNotColourOnly()
    {
        $tpl = self::template();
        $this->assertStringContainsString( 'class="a4-table', $tpl );
        $this->assertSame( 5, preg_match_all( '/<th[ >]/', $tpl ), 'status, title, text, date, actions' );
        foreach ( array( 'Title', 'Text', 'Date', 'Actions' ) as $head )
            $this->assertStringContainsString( "'$head'|i18n( '" . self::CONTEXT . "' )", $tpl );
        $this->assertStringContainsString( 'is-unread', $tpl );
        $this->assertMatchesRegularExpression( "/<span class=\"a4-badge is-accent\">\{'New'\|i18n\( '" . preg_quote( self::CONTEXT, '/' ) . "' \)\}<\/span>/", $tpl );
        $this->assertStringContainsString( "'Read'|i18n( '" . self::CONTEXT . "' )", $tpl );
        $this->assertStringContainsString( '$row.title|wash', $tpl );
        $this->assertStringContainsString( '$row.text|wash', $tpl );
        $this->assertStringContainsString( '$row.created|l10n( \'shortdatetime\' )', $tpl );
    }

    /** Scenarios: Mark unread again (page part); Mark all read */
    public function testEachRowHasAFormWithTheIdAndTheActionsForItsState()
    {
        $tpl = self::template();
        $this->assertMatchesRegularExpression( '/<input[^>]*type="hidden"[^>]*name="ID"[^>]*value="\{\$row\.id\}"/', $tpl );
        foreach ( array( 'read', 'unread', 'delete' ) as $action )
            $this->assertMatchesRegularExpression( '/<button[^>]*type="submit"[^>]*name="Action"[^>]*value="' . $action . '"/', $tpl, $action );
        $this->assertMatchesRegularExpression( '/\{if \$row\.read\}.*value="unread".*\{else\}.*value="read".*\{\/if\}/s', $tpl, 'one toggle by state' );
        $this->assertStringContainsString( 'data-a4-confirm=', $tpl, 'delete asks first' );
        // The posted filters travel along, so the redirect lands on the same page of the same list
        $this->assertStringContainsString( '{foreach $filter as $key => $value}', $tpl );
        $this->assertDoesNotMatchRegularExpression( '/<form[^>]*method="get"/i', $tpl );
        $this->assertMatchesRegularExpression( '/<button[^>]*name="Action"[^>]*value="readall"/', $tpl );
    }

    /** Every changing form is a POST form; the kernel's form token filter (ezformtoken) adds the token to each of them */
    public function testAllFormsArePostForms()
    {
        $tpl = self::template();
        $this->assertSame( substr_count( $tpl, '<form' ), preg_match_all( '/<form[^>]*method="post"/', $tpl ) );
        $this->assertSame( substr_count( $tpl, '<form' ), preg_match_all( '/<form[^>]*action=\{[\'"]usernotification\/action[\'"]\|ezurl\}/', $tpl ) );
    }

    public function testThePagerIsTheOneOfTheOtherAdminLists()
    {
        $tpl = self::template();
        $this->assertMatchesRegularExpression( '/\{include name=Navigator uri=\'design:navigator\/google\.tpl\' page_uri=\$page_uri item_count=\$notification_count\s+view_parameters=\$view_parameters item_limit=\$limit\}/', $tpl );
    }

    /** Scenario: Deleted content is shown as such (page part): the row's text carries the note and no link is made */
    public function testARowWithoutALinkIsShownAsPlainText()
    {
        $tpl = self::template();
        $this->assertMatchesRegularExpression( '/\{if \$row\.url\}<a href=\{\$row\.url\|ezurl\}>\{\$row\.title\|wash\}<\/a>\{else\}\{\$row\.title\|wash\}\{\/if\}/', $tpl );
        $this->assertStringContainsString( 'class="a4-empty"', $tpl );
    }

    public function testNoInlineStylesNoScriptNoCopyright()
    {
        $tpl = self::template();
        $this->assertDoesNotMatchRegularExpression( '/<style|style=|<script|\bon[a-z]+=/i', $tpl );
        $this->assertStringNotContainsString( 'Copyright', $tpl );
    }

    public function testTheTextsAreTranslated()
    {
        $tpl = self::template();
        preg_match_all( "/\{?'([^']+)'\|i18n\( '" . preg_quote( self::CONTEXT, '/' ) . "'/", $tpl, $m );
        $sources = array_unique( $m[1] );
        $this->assertGreaterThan( 15, count( $sources ) );
        foreach ( array( 'share/translations/ger-DE/translation.ts', 'share/translations/untranslated/translation.ts', 'share/translations/eng-US/translation.ts' ) as $path )
        {
            $ts = new DOMDocument();
            $this->assertTrue( $ts->loadXML( self::file( $path ) ), $path );
            $xpath = new DOMXPath( $ts );
            foreach ( $sources as $source )
            {
                $query = "//context[name='" . self::CONTEXT . "']/message[source=" . ( strpos( $source, "'" ) === false ? "'$source'" : '"' . $source . '"' ) . "]/translation";
                $this->assertSame( 1, $xpath->query( $query )->length, "$path: $source" );
                if ( strpos( $path, 'ger-DE' ) !== false )
                    $this->assertNotSame( '', trim( $xpath->query( $query )->item( 0 )->textContent ), "$path: $source translated" );
            }
        }
    }

    /** Scenario: Both colour modes (token part): the page's own rules use var(--a4-…) only; the palette test checks the literals */
    public function testTheStylesUseTokensOnly()
    {
        $css = self::file( 'design/admin4/stylesheets/components.css' );
        $start = strpos( $css, '/* ---- User notifications list' );
        $this->assertNotFalse( $start, 'the block of the list page' );
        $block = substr( $css, $start );
        $this->assertStringContainsString( '.a4-notif-list', $block );
        $this->assertStringContainsString( 'is-unread', $block );
        $this->assertStringContainsString( 'var(--a4-accent', $block );
        $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(|hsla?\(/i', preg_replace( '#/\*.*?\*/#s', '', $block ) );
    }
}
