<?php
/**
 * The script of the help pages (design/standard/javascript/exphelp.js, module exphelp: one copy, found by every design
 * through the standard fallback, the admin designs and the front-end ones such as the doc site's). Checked on the file
 * and, in node,
 * against a small stand-in for the DOM (js/mini_dom.js, harness js/exphelp.js); no database.
 *
 * - HELPJS-01: the instant search asks the JSON view named by data-exphelp-endpoint (q trimmed, the checked filters,
 *   limit, (format)/json as view parameters, never a query string, Accept: application/json), builds the results as text (a <b> or <img> in a title or snippet
 *   stays text, only the matches become <mark>), drops a result whose link is not this site's or https (javascript:),
 *   reads the snippet from snippet_parts or, without them, from the escaped snippet, shows the count in the page's
 *   language (data-exphelp-i18n) and fills the facet counts.
 * - HELPJS-02: an older answer arriving after a newer one is ignored; an empty query sends nothing; a failed request or
 *   a browser without fetch says the search is not available (the form still goes to the search page); a changed
 *   filter searches again.
 * - HELPJS-03: keys: / focuses the search (not while typing, not with Ctrl, and before the admin header's own /
 *   shortcut of admin4.js, not out of a dialog), ArrowDown/ArrowUp move the focus through
 *   the results and back to the field, Enter opens the first result once the list is up (before that the form is
 *   sent), Esc closes the list, then clears the field.
 * - HELPJS-04: every <pre> of the page gets one copy button (type=button), in A's .a4-help-code wrapper when there is
 *   one; it copies the code's text through the clipboard, says so in a live region and turns back after a while;
 *   without a clipboard it tells the user to press Ctrl+C.
 * - HELPJS-05: with data-exphelp-collapsible="h2" each h2 gets a show/hide button (aria-expanded, aria-controls) over
 *   its section; a link to a heading inside a closed section, or inside a closed <details>, opens it. A section folded
 *   by the server (a long page, div.a4-help-section hidden="until-found") is taken as it is, its button starts closed,
 *   and a find-in-page match (beforematch) opens the button with it.
 * - HELPJS-06: the table of contents marks the heading being read (aria-current="location", is-current); j/k go to
 *   the next/previous heading, [ and ] to the previous/next page, never to a javascript: link.
 * - HELPJS-07: pages without [data-exphelp] are left alone. The file has no eval, no new Function, no innerHTML or
 *   document.write (it runs under the admin's Content Security Policy, script-src 'self' + nonce), and does not
 *   need jQuery; every other design's copy of it is identical, and every exphelp template that carries a hook loads it.
 * - HELPJS-10: a record page ([data-exphelp-records]) gets a filter field after its summary that hides the rows without
 *   every word (and a table left without rows), with the count in the page's language, and a sort button in each
 *   header of its table[data-exphelp-sortable] but a data-sort="none" one (aria-sort, natural order, both ways).
 * - HELPJS-13: the stored state is applied before the first paint: while the page is parsed (the script is in the head)
 *   a MutationObserver opens each stored folder as the parser inserts it (only opens; the current page's stays open),
 *   a stored filter keeps html.exp-help-nav-pending (the tree hidden, help.css) until init() applied it; the watch
 *   stops then; nothing stored or blocked storage starts nothing; the class never stays on other pages.
 * - HELPJS-12: the help navigation keeps its state in localStorage ("exphelp-nav") from page to page: the filter text
 *   and each folder the reader opened or closed (a summary click, Expand all / Collapse all) by its data-nav-path; the
 *   current page's folder always stays open; [data-exphelp-navfilter-clear] (shown with a filter) and Esc empty the
 *   filter; storage that throws, a broken stored value or a failing write leave the page working.
 * - HELPJS-11: the contents page: the folders start closed; Expand all / Collapse all ([data-exphelp-contents-controls],
 *   shown by the script) open or close every folder and say so in the page's language; the filter opens the folders
 *   of its matches and, emptied (Esc), puts the folders back as they were; an #anchor of a folder opens it.
 * - HELPJS-08: with data-exphelp-canonical-base on the form, sending it goes to the canonical address
 *   (/exphelp/search/(q)/<words>/(category)/<id>/(audience)/<id>/(type)/<id>), and on the search page itself the
 *   address follows the search (the answer's canonical_href when it is safe); an empty field with a filter set lists
 *   the pages of that filter (browse mode).
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminHelpScriptTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminNodeBinary.php';

class AdminHelpScriptTest extends PHPUnit\Framework\TestCase
{
    const SCRIPT = 'design/standard/javascript/exphelp.js';

    private static $cases = null;

    private static function root()
    {
        return dirname( __DIR__, 3 );
    }

    private static function read( $path )
    {
        $file = self::root() . '/' . $path;
        self::assertFileExists( $file );
        return (string)file_get_contents( $file );
    }

    /** The JSON lines the harness printed, by case name; run once for the class */
    private function cases()
    {
        if ( self::$cases === null )
        {
            $node = AdminNodeBinary::require();
            $out = (string)shell_exec( escapeshellarg( $node ) . ' ' . escapeshellarg( __DIR__ . '/js/exphelp.js' ) . ' '
                                       . escapeshellarg( self::root() . '/' . self::SCRIPT ) . ' 2>&1' );
            $cases = array();
            foreach ( array_filter( explode( "\n", $out ) ) as $line )
            {
                $row = json_decode( $line, true );
                $this->assertIsArray( $row, "the harness ran: $out" );
                $cases[$row['name']] = $row;
            }
            $this->assertArrayNotHasKey( 'crash', $cases, $out );
            self::$cases = $cases;
        }
        return self::$cases;
    }

    /** HELPJS-01 */
    public function testTheSearchAsksTheJsonViewAndShowsTextOnly()
    {
        $c = $this->cases()['search'];
        $this->assertSame( 1, $c['requests'], 'one request after the pause in typing' );
        $this->assertSame( '/admin/exphelp/search/(q)/cache/(audience)/editor/(limit)/20/(format)/json', $c['url'] );
        $this->assertSame( 'application/json', $c['accept'] );
        $this->assertFalse( $c['hidden'] );
        $this->assertSame( array( '/admin/exphelp/viewer/(path)/doc/a.md#clear', '/admin/exphelp/viewer/(path)/doc/c.md' ), $c['links'],
                           'the javascript: result is dropped' );
        $this->assertSame( array( 'Clearing <b>caches</b>', 'Fallback' ), $c['titles'], 'markup in a title stays text' );
        $this->assertSame( 0, $c['imgs'], 'markup in a snippet stays text' );
        $this->assertSame( array( 'cache', 'cache' ), $c['marks'] );
        $this->assertSame( array( 'Run the cache <img src=x onerror=alert(1)> tool', 'a <b> cache & more' ), $c['snippet'] );
        $this->assertSame( array( 'admin', 'operations', 'editor' ), $c['tags'] );
        $this->assertSame( '3 Treffer', $c['status'], 'the count in the language of the page' );
        $this->assertSame( '7', $c['count'], 'the facet count' );
        $this->assertSame( 'true', $c['expanded'] );
    }

    /** HELPJS-02 */
    public function testTheSearchKeepsTheNewestAnswerAndSaysWhenItFails()
    {
        $c = $this->cases();
        $this->assertSame( 2, $c['stale answer ignored']['requests'] );
        $this->assertSame( array( '/new' ), $c['stale answer ignored']['links'] );
        $this->assertSame( '1 result', $c['stale answer ignored']['status'] );
        $this->assertSame( 0, $c['empty query']['requests'] );
        $this->assertTrue( $c['empty query']['hidden'] );
        $this->assertFalse( $c['error']['hidden'] );
        $this->assertSame( 0, $c['error']['links'] );
        $this->assertStringContainsString( 'not available', $c['error']['status'] );
        $this->assertStringContainsString( 'not available', $c['no fetch']['status'] );
        $this->assertSame( 2, $c['filter change']['requests'] );
        $this->assertSame( '/admin/exphelp/search/(q)/cache/(category)/x/(limit)/20/(format)/json', $c['filter change']['url'] );
    }

    /** HELPJS-03 */
    public function testTheSearchKeys()
    {
        $c = $this->cases();
        $k = $c['keys'];
        $this->assertSame( 'q', $k['focusInput'], '/ focuses the field' );
        $this->assertFalse( $k['slashInInput'], '/ typed in the field is a character' );
        $s = $c['slash beats the header search'];
        $this->assertSame( 'q', $s['focused'], "/ goes to the help search before the admin header's own / shortcut (capture phase)" );
        $this->assertTrue( $s['prevented'] );
        $this->assertSame( 'searchtext', $s['disabledGoesToHeader'], 'without a usable help search the header keeps /' );
        $this->assertNotSame( 'q', $s['fromDialog'], 'not out of a dialog' );
        $this->assertSame( '/admin/exphelp/viewer/(path)/doc/a.md#clear', $k['first'] );
        $this->assertSame( '/admin/exphelp/viewer/(path)/doc/c.md', $k['second'] );
        $this->assertSame( '/admin/exphelp/viewer/(path)/doc/c.md', $k['stays'], 'the last result stays' );
        $this->assertSame( 'q', $k['back'], 'ArrowUp from the first result goes back to the field' );
        $this->assertTrue( $k['enterPrevented'] );
        $this->assertSame( array( '/admin/exphelp/viewer/(path)/doc/a.md#clear' ), $k['assigned'] );
        $this->assertTrue( $k['escPrevented'] );
        $this->assertSame( array( 'hidden' => true, 'links' => 0, 'value' => 'cache' ), $k['afterEsc'] );
        $this->assertSame( '', $k['value2'], 'a second Esc clears the field' );
        $this->assertFalse( $c['error']['early'], 'Enter before the answer sends the form' );
    }

    /** HELPJS-04 */
    public function testCopyButtons()
    {
        $c = $this->cases();
        $this->assertSame( 2, $c['copy']['wraps'] );
        $this->assertSame( array( 1, 1 ), $c['copy']['perWrap'], 'one button per block, the renderer\'s wrapper reused' );
        $this->assertSame( array( 'button', 'button' ), $c['copy']['types'] );
        $this->assertSame( array( '$a = 1 < 2;' ), $c['copy']['copied'] );
        $this->assertSame( 'Copied', $c['copy']['label'] );
        $this->assertSame( 'Copy', $c['copy']['after'] );
        $this->assertSame( 'Copied', $c['copy']['announced'] );
        $this->assertSame( 'Press Ctrl+C to copy', $c['copy without clipboard']['label'] );
    }

    /** HELPJS-10 */
    public function testRecordPagesFilterAndSort()
    {
        $r = $this->cases()['records'];
        $this->assertTrue( $r['afterStats'], 'the filter comes after the summary' );
        $this->assertSame( 'search', $r['type'] );
        $this->assertSame( 'Filter', $r['label'] );
        $this->assertSame( array( '4.0.0' ), $r['filtered'], 'only the rows with every word' );
        $this->assertSame( array( true, false ), $r['wraps'], 'a table without a matching row is hidden' );
        $this->assertSame( '1 von 3', $r['status'], 'the count in the language of the page' );
        $this->assertSame( array( '3.0-1', '3.10-1', '4.0.0' ), $r['cleared'] );
        $this->assertSame( 4, $r['buttons'], 'no button on a column marked data-sort="none"' );
        $this->assertSame( 'Sort by Version', $r['labels'][0] );
        $this->assertSame( array( '3.0-1', '3.10-1' ), $r['asc'], 'versions in natural order' );
        $this->assertSame( 'ascending', $r['sortAsc'] );
        $this->assertSame( array( '3.10-1', '3.0-1' ), $r['desc'] );
        $this->assertSame( 'descending', $r['sortDesc'] );
    }

    /** HELPJS-05 */
    public function testCollapsibleSections()
    {
        $c = $this->cases()['collapse'];
        $this->assertSame( 2, $c['toggles'] );
        $this->assertSame( array( 'true', 'true' ), $c['before'], 'sections start open' );
        $this->assertStringContainsString( 'echo 1;', $c['sectionOneText'] );
        $this->assertSame( array( 'expanded' => 'false', 'hidden' => true, 'label' => 'Show section: Two' ), $c['closed'] );
        $this->assertSame( array( 'expanded' => 'true', 'hidden' => false ), $c['reopened'], 'a link into a closed section opens it' );
        $this->assertTrue( $c['detailsOpen'], 'a link into a closed <details> opens it' );
        $this->assertCount( 2, array_unique( $c['controls'] ) );
    }

    /** HELPJS-05: a long page folded by the server */
    public function testFoldedSectionsFromTheServer()
    {
        $c = $this->cases()['collapse folded'];
        $this->assertSame( 2, $c['toggles'] );
        $this->assertSame( 2, $c['sections'], 'the folded section is taken as it is' );
        $this->assertSame( 0, $c['nested'], 'not wrapped again' );
        $this->assertTrue( $c['foldedHasDeep'] );
        $this->assertSame( array( 'true', 'false' ), $c['before'], 'the folded section starts closed' );
        $this->assertSame( 'Show section: Two', $c['label'] );
        $this->assertSame( 'two-section', $c['controls'] );
        $this->assertSame( array( 'expanded' => 'true', 'hidden' => false ), $c['opened'], 'a link into it opens it' );
        $this->assertSame( array( 'expanded' => 'false', 'hidden' => true ), $c['closedAgain'] );
        $this->assertSame( 'true', $c['afterMatch'], 'find in page (beforematch) opens its button too' );
    }

    /** HELPJS-06 */
    public function testContentsAndPageKeys()
    {
        $c = $this->cases();
        $this->assertSame( array( 't2' ), $c['scrollspy']['first'] );
        $this->assertSame( array( 't3' ), $c['scrollspy']['second'] );
        $this->assertTrue( $c['scrollspy']['cls'] );
        $this->assertFalse( $c['scrollspy']['old'] );
        $p = $c['page keys'];
        $this->assertSame( array( 'two', 'one' ), $p['scrolled'], 'j to the next heading, k back' );
        $this->assertSame( '#one', $p['hash'] );
        $this->assertFalse( $p['typingJ'], 'j typed in a field is a character' );
        $this->assertTrue( $p['prev'] );
        $this->assertFalse( $p['next'], 'never a javascript: link' );
        $this->assertSame( array( '/admin/exphelp/viewer/(path)/doc/a.md' ), $p['assigned'] );
        $this->assertFalse( $p['ctrl'] );
    }

    /** HELPJS-08 */
    public function testTheCanonicalSearchAddressAndBrowsing()
    {
        $c = $this->cases()['canonical address'];
        $this->assertTrue( $c['submitPrevented'] );
        $this->assertSame( array( '/admin/exphelp/search/(q)/a+b+c+d%2Be/(category)/guides/(audience)/editor' ), $c['assigned'],
                           "the form goes to the canonical address: q, category, audience, type; '/', '(' and ')' become spaces, a space '+'" );
        $this->assertFalse( $c['plainPrevented'], 'without data-exphelp-canonical-base the form is sent as it is' );
        $this->assertSame( array( '/admin/exphelp/search' ), $c['emptyAssigned'] );
        $this->assertSame( '/admin/exphelp/search/(audience)/editor/(limit)/20/(format)/json', $c['browseUrl'],
                           'an empty field with a filter set asks for the browse list' );
        $this->assertSame( array( '/admin/exphelp/viewer/x.md' ), $c['browseLinks'] );
        $this->assertSame( '2 Treffer', $c['browseStatus'] );
        $this->assertSame( array(), $c['dashReplaced'], 'another page keeps its address' );
        $this->assertSame( array( '/admin/exphelp/search/(q)/cache', '/admin/exphelp/search/(q)/cach', '/admin/exphelp/search' ), $c['pageReplaced'],
                           "the search page follows the search: the server's canonical_href, its own address for an unsafe one, the base when emptied" );
    }

    /** HELPJS-11 */
    public function testContentsExpandCollapseAllAndFilter()
    {
        $c = $this->cases()['contents controls'];
        $this->assertTrue( $c['shown'], 'the control is shown once the script runs' );
        $this->assertTrue( $c['filterShown'] );
        $this->assertSame( array( false, false, false ), $c['start'], 'the folders start closed' );
        $this->assertSame( array( true, true, true ), $c['expanded'] );
        $this->assertSame( 'Alle offen.', $c['expandedStatus'], 'announced in the page language' );
        $this->assertSame( array( false, false, false ), $c['collapsed'] );
        $this->assertSame( 'Alle zu.', $c['collapsedStatus'] );
        $this->assertSame( array( true, true, false ), $c['filtered'], 'the filter opens the folders of its matches' );
        $this->assertSame( array( false, true, false, false, true, true ), $c['filteredHidden'] );
        $this->assertSame( array( false, false, false ), $c['cleared'], 'Esc empties the filter and closes what it opened' );
        $this->assertSame( array( false, false, true ), $c['filteredFromOpen'] );
        $this->assertSame( array( true, true, true ), $c['backOpen'], 'an emptied filter puts back Expand all' );
        $this->assertSame( array( true, true, false ), $c['hash'], 'an #anchor opens its folder and the folders around it' );
        $this->assertTrue( $c['otherBoxHidden'], 'only [data-exphelp-contents-controls] is shown' );
    }

    /** HELPJS-12 */
    public function testNavigationStateIsKeptFromPageToPage()
    {
        $c = $this->cases()['nav state'];
        $this->assertSame( array( false, true, true ), $c['firstOpens'], "nothing stored: the server's folders, the current page's open" );
        $this->assertTrue( $c['firstClearHidden'], 'no filter, no clear button' );
        $this->assertSame( array( 'filter' => '', 'open' => array( 'a' => true, 'c' => false ) ), $c['afterClicks'],
                           'a folder the reader opens or closes is stored by its data-nav-path' );
        $this->assertSame( 'upgrade', $c['typed']['filter'], 'the filter text is stored' );
        $this->assertTrue( $c['typed']['clearShown'] );
        $this->assertSame( array( false, false, true, true, true, true ), $c['typed']['shown'], "the current page's folder stays shown and open under a filter" );
        $this->assertSame( array( 'value' => 'upgrade', 'clearShown' => true, 'opens' => array( false, true, true ), 'shown' => array( false, false, true, true, true, true ) ),
                           $c['next'], 'the next page applies the stored filter' );
        $this->assertSame( array( 'value' => '', 'filter' => '', 'clearHidden' => true, 'opens' => array( true, true, false ), 'focused' => 'f' ), $c['cleared'],
                           'Clear filter empties it, stores that, puts back the stored folders and gives the field the focus' );
        $this->assertSame( array( 'value' => '', 'filter' => '', 'prevented' => true ), $c['esc'], 'Esc in the box clears it' );
        $this->assertSame( array( 'a' => false, 'c' => false, 'b' => false ), $c['collapseAll']['stored'], 'Collapse all is stored for every folder' );
        $this->assertSame( array( false, true, false ), $c['collapseAll']['opens'], "but the current page's folder stays open" );
        $this->assertSame( array( false, true, false ), $c['afterCollapseAll'] );
        $this->assertSame( array( 'opens' => array( false, true, true ), 'shown' => array( false, false, true, true, true, true ), 'clearShown' => true ), $c['blocked'],
                           'storage that throws: the page still works' );
        $this->assertSame( array( 'opens' => array( false, true, true ), 'value' => '' ), $c['broken'], 'a broken stored value and a failing write are ignored' );
        $js = self::read( self::SCRIPT );
        $this->assertSame( 3, preg_match_all( '/try \{[^}]*(localStorage|getItem|setItem)/', $js ), 'every storage access is in a try' );
        $this->assertDoesNotMatchRegularExpression( '/sessionStorage|document\.cookie/', $js );
    }

    /** HELPJS-13 */
    public function testStoredNavigationStateIsAppliedBeforeTheFirstPaint()
    {
        $c = $this->cases()['nav state before paint'];
        $this->assertSame( 1, $c['observers'], 'while the page is parsed, a stored open folder starts a watch of the parser' );
        $this->assertTrue( $c['watching'] );
        $this->assertFalse( $c['pendingWithoutFilter'], 'without a stored filter the tree is never hidden' );
        $this->assertSame( array( false, true, false ), $c['beforeParse'] );
        $this->assertSame( array( true, true, false ), $c['afterParse'], "a stored folder opens as it is inserted; the current page's stays open" );
        $this->assertSame( array( true, true, false ), $c['afterInit'] );
        $this->assertTrue( $c['stopped'], 'the watch stops once the page is parsed' );
        $this->assertSame( 0, $c['filterObservers'], 'a filter alone needs no watch' );
        $this->assertTrue( $c['pending'], 'a stored filter hides the tree until it is applied' );
        $this->assertFalse( $c['pendingAfterInit'] );
        $this->assertSame( 'upgrade', $c['filterValue'] );
        $this->assertTrue( $c['clearShown'] );
        $this->assertSame( array( 'observers' => 0, 'pending' => false ), $c['nothingStored'] );
        $this->assertSame( array( 'observers' => 0, 'pending' => false ), $c['blocked'], 'blocked storage: nothing before the paint' );
        $this->assertFalse( $c['otherPagePending'], 'the class never stays on a page without help' );
    }

    /** HELPJS-07 */
    public function testTheScriptIsCspCleanAndLoaded()
    {
        $this->assertSame( 0, $this->cases()['other pages untouched']['listeners'], 'no listeners on other pages' );
        $js = self::read( self::SCRIPT );
        foreach ( array( '/\beval\s*\(/', '/new\s+Function\b/', '/\.innerHTML\b/', '/\.outerHTML\s*=/', '/insertAdjacentHTML/',
                         '/document\.write/', '/setTimeout\s*\(\s*[\'"]/', '/\bjQuery\b|\$\(/', '/\.style\./', '/setAttribute\(\s*[\'"]style/' ) as $re )
        {
            $this->assertDoesNotMatchRegularExpression( $re, $js, "exphelp.js must not match $re" );
        }
        $root = self::root();
        // One copy, in design/standard: a copy in one design only (admin, admin4) left every other design that renders the
        // help pages (the doc site's front-end designs) without its filter, search and buttons, silently
        $copies = glob( "$root/{design/*,extension/*/design/*}/javascript/exphelp.js", GLOB_BRACE );
        $this->assertSame( array( "$root/design/standard/javascript/exphelp.js" ), $copies, 'exphelp.js lives only in design/standard' );
        foreach ( glob( "$root/{design/*,extension/*/design/*}/templates/exphelp", GLOB_BRACE | GLOB_ONLYDIR ) as $dir )
        {
            $all = '';
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $f )
            {
                if ( substr( $f->getFilename(), -4 ) === '.tpl' )
                    $all .= file_get_contents( $f->getPathname() );
            }
            if ( preg_match( '/data-exphelp-(search|content|toc)\b/', $all ) )
            {
                $this->assertMatchesRegularExpression( '/ezscript_require\(\s*[\'"]exphelp\.js[\'"]\s*\)/', $all, "$dir loads exphelp.js" );
            }
        }
    }
}
