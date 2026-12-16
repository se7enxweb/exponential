<?php
/**
 * content.ini [HistorySettings] VersionRowTemplates[]: the templates an extension shows as badges in a row of the version
 * list of the admin4 design (content/history.tpl). Checked on the files alone:
 *
 *  VR-01 - settings/content.ini declares the list, empty by default
 *  VR-02 - history.tpl reads it once, collects the version numbers of the page once before the rows, includes each
 *          template inside the row's badge list with the row as $row, the object as $object and the page's versions as
 *          $versions (one lookup for the page), and undefines its variables
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminHistoryRowTemplatesTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminHistoryRowTemplatesTest extends PHPUnit\Framework\TestCase
{
    private static function read( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    public function testTheListIsDeclaredEmpty()
    {
        $ini = self::read( 'settings/content.ini' );
        $this->assertMatchesRegularExpression( '/^\[HistorySettings\]$(?:\n(?!\[).*)*\n^VersionRowTemplates\[\]$/m', $ini );
        $this->assertDoesNotMatchRegularExpression( '/^VersionRowTemplates\[\]=/m', $ini, 'no template by default' );
    }

    public function testTheVersionListIncludesTheListInEachRowsBadges()
    {
        $tpl = self::read( 'design/admin4/templates/content/history.tpl' );
        $this->assertSame( 1, substr_count( $tpl, "ezini( 'HistorySettings', 'VersionRowTemplates', 'content.ini' )" ), 'the list is read once' );
        $this->assertStringContainsString( "ezini_hasvariable( 'HistorySettings', 'VersionRowTemplates', 'content.ini' )", $tpl, 'a settings tree without it' );
        $collect = '{foreach $rows as $exp_row_item}{set $exp_row_versions = $exp_row_versions|append( $exp_row_item.version )}{/foreach}';
        $this->assertSame( 1, substr_count( $tpl, $collect ), 'the versions of the page, collected once' );
        $include = '{foreach $exp_row_templates as $exp_row_template}{include uri=concat( \'design:\', $exp_row_template ) row=$row object=$object versions=$exp_row_versions}{/foreach}';
        $this->assertSame( 1, substr_count( $tpl, $include ) );
        $this->assertLessThan( strpos( $tpl, $include ), strpos( $tpl, $collect ), 'collected before the rows' );
        $badges = substr( $tpl, strpos( $tpl, '<ul class="a4-badges">' ) );
        $badges = substr( $badges, 0, strpos( $badges, '</ul>' ) );
        $this->assertStringContainsString( $include, $badges, 'inside the badge list of the row' );
        $this->assertStringContainsString( '{undef $exp_row_templates $exp_row_versions}', $tpl );
    }
}
