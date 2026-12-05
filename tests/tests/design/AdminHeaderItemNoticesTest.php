<?php
/**
 * admin4's header items show the one-time notices of a feed: a non-empty "notices" array goes to one polite live
 * region #a4-header-notices after the header (parts/a4_header_item.tpl item_dismiss, admin4.js headerItems()):
 *
 * - a notice with a url is a link, one without plain text, both made with textContent;
 * - an empty or missing array leaves the page alone; the region is created once, also on a second answer;
 * - a close button per notice, named from data-a4-header-dismiss, removes it and the region with the last one;
 * - the styles use tokens only; the bell passes item_dismiss.
 *
 * No database: the script runs on a small DOM (js/a4_header_notices.js, js/mini_dom.js) with a stub fetch.
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminHeaderItemNoticesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminNodeBinary.php';

require_once __DIR__ . '/AdminFiles.php';

class AdminHeaderItemNoticesTest extends PHPUnit\Framework\TestCase
{
    private static function file( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    private function runs()
    {
        $node = AdminNodeBinary::require();
        $out = (string)shell_exec( escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . '/js/a4_header_notices.js' ) . ' '
                                   . escapeshellarg( dirname( __DIR__, 3 ) . '/design/admin4/javascript/admin4.js' ) . ' 2>&1' );
        $runs = array();
        foreach ( array_filter( explode( "\n", trim( $out ) ) ) as $line )
        {
            $run = json_decode( $line, true );
            $this->assertIsArray( $run, $out );
            $runs[$run['scenario']] = $run;
        }
        return $runs;
    }

    public function testANoticeIsShownOnceWithItsTextAndLink()
    {
        $runs = $this->runs();
        $one = $runs['one'];
        $this->assertTrue( $one['region'] );
        $this->assertSame( 'polite', $one['live'] );
        $this->assertSame( 'header', $one['afterHeader'], 'the region follows the header' );
        $this->assertSame( array( 'Welcome' ), $one['texts'] );
        $this->assertSame( array( 'A' ), $one['tags'] );
        $this->assertSame( array( '/a' ), $one['hrefs'] );
        $this->assertSame( array( 'Dismiss' ), $one['closeLabels'] );
        $this->assertSame( array( 'SPAN' ), $runs['plain']['tags'], 'a notice without a url is plain text' );
        $this->assertSame( array( null ), $runs['plain']['hrefs'] );
    }

    public function testAnEmptyOrMissingArrayLeavesThePageAlone()
    {
        $runs = $this->runs();
        $this->assertFalse( $runs['empty']['region'] );
        $this->assertFalse( $runs['missing']['region'] );
    }

    public function testTwoNoticesHaveTwoCloseButtonsAndCloseRemovesThem()
    {
        $runs = $this->runs();
        $this->assertSame( 2, $runs['two']['count'] );
        $this->assertSame( 2, $runs['two']['closeCount'] );
        $this->assertSame( array( 'B' ), $runs['close']['texts'], 'the first one is gone' );
        $this->assertTrue( $runs['close']['region'] );
        $this->assertTrue( $runs['closeAll']['region'], 'the region stays, empty, after the last notice' );
        $this->assertSame( 0, $runs['closeAll']['count'] );
        $this->assertSame( 'a4-header-item-toggle', $runs['closeAll']['focus'], 'no notice left: the focus goes to the header button' );
        $this->assertSame( 'a4-header-notice-close', $runs['close']['focus'], 'the focus goes to the next close button' );
    }

    public function testOnlyRelativeAndHttpAddressesBecomeLinks()
    {
        $unsafe = $this->runs()['unsafe'];
        $this->assertSame( array( 'Bad', 'Proto', 'Back', 'Ok', 'Rel' ), $unsafe['texts'] );
        $this->assertSame( array( 'SPAN', 'SPAN', 'SPAN', 'A', 'A' ), $unsafe['tags'], 'a protocol-relative or backslash address stays text' );
        $this->assertSame( array( null, null, null, 'https://example.org/p', 'list?a=1' ), $unsafe['hrefs'] );
    }

    public function testAClosedNoticeIsNotShownAgainInThePage()
    {
        $again = $this->runs()['dismissedAgain'];
        $this->assertTrue( $again['region'] );
        $this->assertSame( 0, $again['count'] );
    }

    public function testNoticesAndItemsOfOneAnswerAreBothShown()
    {
        $both = $this->runs()['itemsAndNotices'];
        $this->assertSame( 2, $both['panelItems'] );
        $this->assertSame( array( 'N' ), $both['texts'] );
        $this->assertSame( 0, $both['styleAttrs'], 'the script sets no style attribute' );
    }

    public function testTheTextIsNeverMarkup()
    {
        $markup = $this->runs()['markup'];
        $this->assertSame( array( '<b>bold</b>' ), $markup['texts'] );
        $this->assertSame( 0, $markup['bolds'] );
    }

    public function testTheRegionIsCreatedOnce()
    {
        $second = $this->runs()['second'];
        $this->assertSame( 1, $second['regions'] );
        $this->assertSame( array( 'A', 'C' ), $second['texts'], 'a shown notice is not repeated, a new one is added' );
    }

    public function testTheScriptHasNoInnerHtmlAndTheStylesUseTokens()
    {
        $js = self::file( 'design/admin4/javascript/admin4.js' );
        $start = strpos( $js, 'function headerNotices' );
        $block = substr( $js, $start, strpos( $js, 'function headerItems' ) - $start );
        $this->assertStringNotContainsString( 'innerHTML', $block );
        $this->assertStringContainsString( "'data-a4-header-dismiss'", $js );
        $css = self::file( 'design/admin4/stylesheets/admin4.css' );
        preg_match( '/\.a4-header-notices \{.*?(?=\/\* The Help menu)/s', $css, $m );
        $this->assertNotEmpty( $m );
        $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b|rgba?\(/i', $m[0], 'no literal colours' );
    }

    public function testThePartAndTheBellPassTheDismissName()
    {
        $part = self::file( 'design/admin4/templates/parts/a4_header_item.tpl' );
        $this->assertStringContainsString( 'data-a4-header-dismiss="{$a4_hi_dismiss|wash}"', $part );
        $this->assertStringContainsString( "item_dismiss='Dismiss'|i18n( 'design/admin/usernotification' )", self::file( 'design/admin4/templates/usernotification/header_bell.tpl' ) );
    }
}
