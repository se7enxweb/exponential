<?php
/**
 * Setup > Custom tags without a database: the catalog rows and filters, what a switch writes, the presets, the usage
 * report and the sample text of the live preview (expCustomTagAdmin, expCustomTagPresets, expCustomTagUsage).
 *
 *  CA-01  rows: one per library tag with family, default set, state, aliases and uses; tags that are not library tags
 *         are not listed
 *  CA-02  filter: family, words of the search (id, label, description, alias), state; the search is cleaned
 *  CA-03  switchLists: the fewest entries for on and off in every mode; "none" cannot switch a tag on alone
 *  CA-04  classAttributeList: refusing a tag in an attribute without a list lists the other offered tags; allowing it
 *         there changes nothing
 *  CA-05  applyChange: the lines of content.ini the INI editor writes for each change, nothing else
 *  CA-06  presets: read from [CustomTagPreset_<id>] sections, checked against the tag's attributes, written and
 *         removed through the INI editor
 *  CA-07  usage: tags counted per text and object, unknown tags, aliases, library tags used but switched off
 *  CA-08  preview: valid values kept, refused values replaced by a sample and named, the XML escapes every value
 *  CA-09  the views, the policy and the menu entry are declared
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagAdminTest extends PHPUnit\Framework\TestCase
{
    /** @var string a settings root of the test */
    private $root;

    private static function blocks( array $settings = array() )
    {
        return array(
            'CustomTagSettings' => $settings + array(
                'AvailableCustomTags' => array( 'factbox', 'box', 'note', 'banner' ),
                'IsInline' => array( 'note' => 'true' ),
            ),
            'factbox' => array( 'CustomAttributes' => array( 'title' ) ),
            'box' => array( 'Label' => 'Box', 'Description' => 'A framed box', 'Family' => 'layout', 'InDefaultSet' => 'true',
                            'CustomAttributes' => array( 'title', 'variant' ), 'AttributeType' => array( 'title' => 'text', 'variant' => 'select' ),
                            'AttributeOptions' => array( 'variant' => 'info;warning' ), 'AttributeMax' => array( 'title' => '20' ),
                            'Aliases' => array( 'Kiste' ), 'Contains' => 'block' ),
            'note' => array( 'Label' => 'Note', 'Family' => 'layout', 'CustomAttributes' => array( 'kind' ), 'Contains' => 'inline' ),
            'banner' => array( 'Label' => 'Banner', 'Description' => 'Promotes an offer', 'Family' => 'commerce',
                               'CustomAttributes' => array( 'url' ), 'AttributeType' => array( 'url' => 'url' ) ),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir() . '/expcustomtagadmin-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) ) . '/';
        mkdir( $this->root . 'settings/override', 0775, true );
    }

    protected function tearDown(): void
    {
        // the settings root of the test, with the backups the INI editor made below it
        if ( is_dir( $this->root ) )
        {
            $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->root, FilesystemIterator::SKIP_DOTS ),
                                                    RecursiveIteratorIterator::CHILD_FIRST );
            foreach ( $items as $item )
                $item->isDir() ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() );
            @rmdir( $this->root );
        }
        parent::tearDown();
    }

    private function scope()
    {
        return new expIniScope( 'global', expIniScope::KIND_GLOBAL, 'settings/override', $this->root, 'Global override (settings/override)' );
    }

    /** CA-01 */
    public function testRowsListLibraryTags()
    {
        $rows = expCustomTagAdmin::rows( expCustomTagRegistry::fromBlocks( self::blocks() ), array( 'box' => 4 ) );
        $this->assertSame( array( 'banner', 'box', 'note' ), array_keys( $rows ) );
        $this->assertTrue( $rows['box']['on'] );
        $this->assertTrue( $rows['box']['default_set'] );
        $this->assertFalse( $rows['banner']['on'] );
        $this->assertSame( array( 'Kiste' ), $rows['box']['aliases'] );
        $this->assertSame( 4, $rows['box']['used'] );
        $this->assertSame( 0, $rows['note']['used'] );
        $this->assertTrue( $rows['note']['inline'] );
        $this->assertSame( array( 'commerce' => 1, 'layout' => 2 ), expCustomTagAdmin::families( $rows ) );
    }

    /** CA-02 */
    public function testFilter()
    {
        $rows = expCustomTagAdmin::rows( expCustomTagRegistry::fromBlocks( self::blocks() ), array( 'box' => 1 ) );
        $this->assertSame( array( 'box', 'note' ), array_keys( expCustomTagAdmin::filter( $rows, 'layout' ) ) );
        $this->assertSame( array( 'banner' ), array_keys( expCustomTagAdmin::filter( $rows, '', 'OFFER' ) ) );
        $this->assertSame( array( 'box' ), array_keys( expCustomTagAdmin::filter( $rows, '', 'kiste' ) ) );
        $this->assertSame( array( 'box' ), array_keys( expCustomTagAdmin::filter( $rows, '', 'framed box' ) ) );
        $this->assertSame( array(), array_keys( expCustomTagAdmin::filter( $rows, '', 'framed offer' ) ) );
        $this->assertSame( array( 'banner', 'note' ), array_keys( expCustomTagAdmin::filter( $rows, '', '', 'off' ) ) );
        $this->assertSame( array( 'box' ), array_keys( expCustomTagAdmin::filter( $rows, '', '', 'used' ) ) );
        $this->assertSame( array( 'box' ), array_keys( expCustomTagAdmin::filter( $rows, '', '', 'default' ) ) );
        $this->assertSame( 'a script b', expCustomTagAdmin::cleanSearch( "  a<script>  \n b " ) );
        $this->assertSame( 'all', expCustomTagAdmin::oneOf( 'bogus', expCustomTagAdmin::STATES ) );
        $this->assertFalse( expCustomTagAdmin::isName( '../x' ) );
    }

    /** CA-03 */
    public function testSwitchLists()
    {
        $default = array( 'mode' => 'default', 'enabled' => array( 'x' ), 'disabled' => array() );
        $this->assertSame( array( 'x', 'banner' ), expCustomTagAdmin::switchLists( $default, 'banner', false, true )['enabled'] );
        $off = expCustomTagAdmin::switchLists( $default, 'box', true, false );
        $this->assertSame( array( 'box' ), $off['disabled'] );
        $on = expCustomTagAdmin::switchLists( array( 'mode' => 'default', 'enabled' => array(), 'disabled' => array( 'box' ) ), 'box', true, true );
        $this->assertSame( array(), $on['disabled'] );
        $this->assertSame( array(), $on['enabled'] );
        $all = expCustomTagAdmin::switchLists( array( 'mode' => 'all', 'enabled' => array( 'banner' ), 'disabled' => array() ), 'banner', false, true );
        $this->assertSame( array(), $all['enabled'], 'all needs no entry' );
        $this->assertTrue( expCustomTagAdmin::switchLists( array( 'mode' => 'none' ), 'box', true, true )['blocked'] );
        $this->assertFalse( expCustomTagAdmin::switchLists( array( 'mode' => 'none', 'enabled' => array( 'box' ) ), 'box', true, false )['blocked'] );

        // the result really switches: compiled again with the new lists
        foreach ( array( array( 'box', true, false ), array( 'banner', false, true ) ) as $case )
        {
            list( $name, $inDefault, $on ) = $case;
            $lists = expCustomTagAdmin::switchLists( array( 'mode' => 'default', 'enabled' => array(), 'disabled' => array() ), $name, $inDefault, $on );
            $registry = expCustomTagRegistry::fromBlocks( self::blocks( array( 'EnabledLibraryTags' => $lists['enabled'], 'DisabledLibraryTags' => $lists['disabled'] ) ) );
            $this->assertSame( $on, in_array( $name, $registry->offeredLibraryTags(), true ), $name );
        }
    }

    /** CA-04 */
    public function testClassAttributeList()
    {
        $this->assertNull( expCustomTagAdmin::classAttributeList( array(), 'article/body', 'box', true, array( 'box', 'note' ) ) );
        $this->assertSame( array( 'note' ), expCustomTagAdmin::classAttributeList( array(), 'article/body', 'box', false, array( 'box', 'note' ) ) );
        $this->assertSame( array( 'note', 'box' ), expCustomTagAdmin::classAttributeList( array( 'article/body' => array( 'note' ) ), 'article/body', 'box', true, array() ) );
        $this->assertTrue( expCustomTagAdmin::isClassAttributeKey( 'article/body' ) );
        $this->assertFalse( expCustomTagAdmin::isClassAttributeKey( 'article/body/x' ) );
        $this->assertFalse( expCustomTagAdmin::isClassAttributeKey( 'art-icle/body' ) );
    }

    /** CA-05 */
    public function testApplyChange()
    {
        $editor = new expIniEditor( $this->scope(), 'content' );
        expCustomTagAdmin::applyChange( $editor, array( 'lists' => array( 'enabled' => array( 'banner' ), 'disabled' => array( 'box' ) ) ) );
        expCustomTagAdmin::applyChange( $editor, array( 'class_attribute' => 'article/body', 'list' => array( 'note', 'box' ) ) );
        expCustomTagAdmin::applyChange( $editor, array( 'mode' => 'bogus', 'role_policy' => true ) );
        $content = $editor->content();
        $this->assertStringContainsString( '[CustomTagSettings]', $content );
        $this->assertStringContainsString( "EnabledLibraryTags[]\nEnabledLibraryTags[]=banner", $content );
        $this->assertStringContainsString( "DisabledLibraryTags[]\nDisabledLibraryTags[]=box", $content );
        $this->assertStringContainsString( 'ClassAttributeLibraryTags[article/body]=note;box', $content );
        $this->assertStringContainsString( 'LibraryTagSet=default', $content );
        $this->assertStringContainsString( 'LibraryRolePolicy=enabled', $content );

        // the written file compiles to what the page promised
        $result = expCustomTagAdmin::write( $this->scope(), array( 'lists' => array( 'enabled' => array( 'banner' ), 'disabled' => array() ) ) );
        $this->assertTrue( $result['ok'], $result['error'] );
        $this->assertSame( 'settings/override/content.ini.append.php', $result['file'] );
        $again = new expIniEditor( $this->scope(), 'content' );
        expCustomTagAdmin::applyChange( $again, array( 'class_attribute' => 'article/body', 'list' => null ) );
        $this->assertStringNotContainsString( 'ClassAttributeLibraryTags[article/body]', $again->content() );
    }

    /** CA-06 */
    public function testPresets()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $blocks = self::blocks() + array(
            'CustomTagPreset_warning_box' => array( 'Tag' => 'box', 'Label' => 'Warning', 'AttributeValues' => array( 'variant' => 'warning' ) ),
            'CustomTagPreset_broken' => array( 'Tag' => 'box', 'AttributeValues' => array( 'variant' => 'nope', 'color' => 'x' ) ),
            'CustomTagPreset_Bad-Id' => array( 'Tag' => 'box' ),
            'CustomTagPreset_old' => array( 'Tag' => 'factbox', 'Label' => 'Old' ),
        );
        $presets = expCustomTagPresets::fromBlocks( $blocks );
        $this->assertSame( array( 'broken', 'old', 'warning_box' ), array_keys( $presets ) );
        $this->assertSame( 'broken', $presets['broken']['label'], 'the id when there is no label' );
        $this->assertSame( array(), expCustomTagPresets::problems( $presets['warning_box'], $registry ) );
        $this->assertCount( 2, expCustomTagPresets::problems( $presets['broken'], $registry ) );
        $this->assertCount( 1, expCustomTagPresets::problems( $presets['old'], $registry ), 'not a library tag' );
        $this->assertSame( array( 'warning_box' ), array_keys( expCustomTagPresets::forTag( 'box', $registry, $presets ) ) );

        $form = expCustomTagPresets::fromForm( array( 'id' => 'Info_Box', 'tag' => 'box', 'label' => " Info\n box ",
                                                      'values' => array( 'variant' => 'info', 'title' => ' ' ) ), $registry );
        $this->assertSame( array(), $form['errors'] );
        $this->assertSame( 'info_box', $form['preset']['id'] );
        $this->assertSame( 'Info  box', $form['preset']['label'] );
        $this->assertSame( array( 'variant' => 'info' ), $form['preset']['values'] );
        $bad = expCustomTagPresets::fromForm( array( 'id' => '9', 'tag' => 'box', 'label' => '', 'values' => array( 'variant' => 'x' ) ), $registry );
        $this->assertNull( $bad['preset'] );
        $this->assertCount( 3, $bad['errors'] );

        $written = expCustomTagPresets::write( $this->scope(), 'info_box', $form['preset'] );
        $this->assertTrue( $written['ok'], $written['error'] );
        $file = (string)file_get_contents( $this->root . 'settings/override/content.ini.append.php' );
        $this->assertStringContainsString( "[CustomTagPreset_info_box]\nTag=box\nLabel=Info  box", $file );
        $this->assertStringContainsString( 'AttributeValues[variant]=info', $file );
        $removed = expCustomTagPresets::write( $this->scope(), 'info_box', null );
        $this->assertTrue( $removed['ok'], $removed['error'] );
        $this->assertStringNotContainsString( 'CustomTagPreset_info_box', (string)file_get_contents( $this->root . 'settings/override/content.ini.append.php' ) );
        $this->assertSame( array( 'variant' => 'warning', 'title' => 'a = b' ),
                           \Exponential\View\Kernel\Customtag\Presets::parseValues( "variant=warning\r\n title = a = b \nnothing\n=x" ) );
    }

    /** CA-07 */
    public function testUsageReport()
    {
        $this->assertSame( array(), expCustomTagUsage::tagsInXml( '<section><paragraph>none</paragraph></section>' ) );
        $this->assertSame( array( 'box' => 2, 'a&b' => 1 ),
                           expCustomTagUsage::tagsInXml( '<custom name="box" custom:title="x"><custom name="box"/></custom><custom custom:x="1" name="a&amp;b"/>' ) );
        $found = expCustomTagUsage::start();
        expCustomTagUsage::add( $found, 10, '<section><custom name="box">a</custom><custom name="Kiste">b</custom></section>' );
        expCustomTagUsage::add( $found, 11, '<section><custom name="box">a</custom><custom name="gone">b</custom><custom name="banner"/></section>' );
        expCustomTagUsage::add( $found, 12, '<section/>' );
        expCustomTagUsage::add( $found, 10, '<section><custom name="box">c</custom></section>' );
        $report = expCustomTagUsage::report( $found, expCustomTagRegistry::fromBlocks( self::blocks() ) );
        $this->assertSame( expCustomTagUsage::SCHEMA, $report['schema'] );
        $this->assertSame( 4, $report['attributes'] );
        $this->assertSame( 3, $report['attributes_with_tags'] );
        $this->assertSame( 6, $report['uses'] );
        $this->assertSame( 3, $report['rows']['box']['count'] );
        $this->assertSame( 2, $report['rows']['box']['objects'] );
        $this->assertSame( array( 10, 11 ), $report['rows']['box']['object_ids'] );
        $this->assertSame( 'box', $report['rows']['Kiste']['alias_of'] );
        $this->assertSame( array( 'gone' ), $report['unknown'] );
        $this->assertSame( array( 'banner' ), $report['off'], 'banner is not in the default set' );
        $this->assertFalse( $report['rows']['box']['off'] );

        $file = $this->root . 'settings/override/usage.json';
        $this->assertTrue( expCustomTagUsage::save( $report, $file ) );
        $this->assertSame( $report['rows'], expCustomTagUsage::load( $file )['rows'] );
        file_put_contents( $file, '{"schema":"other"}' );
        $this->assertNull( expCustomTagUsage::load( $file ) );
    }

    /** CA-08 */
    public function testPreviewSample()
    {
        $definition = expCustomTagRegistry::fromBlocks( self::blocks() )->definition( 'box' );
        $sample = expCustomTagAdmin::sampleValues( $definition, array( 'variant' => 'warning', 'title' => str_repeat( 'x', 30 ), 'other' => 'y' ) );
        $this->assertSame( 'warning', $sample['values']['variant'] );
        $this->assertSame( 'Title', $sample['values']['title'], 'too long: the sample of the type' );
        $this->assertArrayHasKey( 'title', $sample['errors'] );
        $this->assertArrayNotHasKey( 'other', $sample['values'] );

        $xml = expCustomTagAdmin::sampleXml( $definition, array( 'title' => '"><script>' ), '<b>&' );
        $dom = new DOMDocument();
        $this->assertTrue( $dom->loadXML( $xml ) );
        $custom = $dom->getElementsByTagName( 'custom' )->item( 0 );
        $this->assertSame( 'box', $custom->getAttribute( 'name' ) );
        $this->assertSame( '"><script>', $custom->getAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'title' ) );
        $this->assertSame( '<b>&', $custom->textContent );
        $this->assertSame( 'paragraph', $custom->firstChild->nodeName, 'a block tag holds paragraphs' );
        $inline = expCustomTagAdmin::sampleXml( expCustomTagRegistry::fromBlocks( self::blocks() )->definition( 'note' ), array(), '' );
        $this->assertStringContainsString( '<custom name="note">Note</custom>', $inline );
    }

    /** CA-10: the preview links only the style sheets the siteaccess's design has */
    public function testPreviewStyleSheetsExistInTheDesign()
    {
        mkdir( $this->root . 'design/site/stylesheets/libs', 0775, true );
        mkdir( $this->root . 'design/standard/stylesheets', 0775, true );
        touch( $this->root . 'design/site/stylesheets/libs/icons.css' );
        touch( $this->root . 'design/site/stylesheets/main.css' );
        touch( $this->root . 'design/standard/stylesheets/customtags-preview.css' );
        $bases = array( $this->root . 'design/site', $this->root . 'design/standard' );
        $this->assertSame( array( 'main.css', 'libs/icons.css', 'customtags-preview.css' ), expCustomTagAdmin::existingStyleSheets(
            array( 'main.css', 'missing.css', '', array(), 'libs/icons.css', 'libs', 'main.css', 'customtags-preview.css' ), $bases ) );
        $this->assertSame( array(), expCustomTagAdmin::existingStyleSheets( array( 'main.css' ), array( $this->root . 'design/standard' ) ) );
    }

    /** CA-11: another siteaccess loaded in the same request gets its own design directories */
    public function testDesignBasesAreForgottenWithTheDesignSettings()
    {
        $names = array( 'eZTemplateDesignResourceBases', 'eZTemplateDesignSetting' );
        $before = array_intersect_key( $GLOBALS, array_flip( $names ) );
        try
        {
            $GLOBALS['eZTemplateDesignResourceBases'] = array( 'design/admin' );
            eZTemplateDesignResource::clearInMemoryCache();
            $this->assertArrayNotHasKey( 'eZTemplateDesignResourceBases', $GLOBALS );
        }
        finally
        {
            foreach ( $names as $name )
            {
                unset( $GLOBALS[$name] );
                if ( array_key_exists( $name, $before ) )
                    $GLOBALS[$name] = $before[$name];
            }
        }
    }

    /** CA-12: a role with several policies is one row */
    public function testRolesAreListedOnce()
    {
        $policy = array( 'role_id' => '2', 'role' => 'Administrator', 'module_name' => '*', 'function_name' => '*', 'tags' => array() );
        $editor = array( 'role_id' => '5', 'role' => 'Editor', 'module_name' => 'customtag', 'function_name' => 'use' );
        $rows = expCustomTagAdmin::roleRows( array( $policy, $policy, $editor + array( 'tags' => array( 'box' ) ), $editor + array( 'tags' => array( 'note', 'box' ) ) ), 'note' );
        $this->assertSame( array(
            array( 'role_id' => 2, 'role' => 'Administrator', 'function' => '*/*', 'tags' => array(), 'grants' => true ),
            array( 'role_id' => 5, 'role' => 'Editor', 'function' => 'customtag/use', 'tags' => array( 'box', 'note' ), 'grants' => true ) ), $rows );
        $this->assertFalse( expCustomTagAdmin::roleRows( array( $editor + array( 'tags' => array( 'box' ) ) ), 'banner' )[0]['grants'] );
        $all = expCustomTagAdmin::roleRows( array( $editor + array( 'tags' => array( 'box' ) ), array( 'function_name' => '*', 'tags' => array() ) + $editor ), 'banner' );
        $this->assertSame( array( 'customtag/use, customtag/*', array(), true ), array( $all[0]['function'], $all[0]['tags'], $all[0]['grants'] ) );
    }

    /** CA-09 */
    public function testViewsPolicyAndMenu()
    {
        $root = dirname( __DIR__, 5 ) . '/';
        $ViewList = $FunctionList = array();
        include $root . 'kernel/customtag/module.php';
        foreach ( array( 'catalog', 'tag', 'preview', 'usage', 'presets' ) as $view )
        {
            $this->assertArrayHasKey( $view, $ViewList );
            $this->assertSame( array( 'manage' ), $ViewList[$view]['functions'], $view );
            $this->assertFileExists( $root . 'kernel/customtag/' . $ViewList[$view]['script'] );
        }
        $this->assertArrayHasKey( 'manage', $FunctionList );
        $menu = (string)file_get_contents( $root . 'settings/menu.ini' );
        $this->assertStringContainsString( 'Links[custom_tags]=customtag/catalog', $menu );
        $this->assertStringContainsString( 'PolicyList_custom_tags[]=customtag/manage', $menu );
        $this->assertStringContainsString( "GroupLinks_system[]=image_aliases\nGroupLinks_system[]=custom_tags", $menu );
        foreach ( array( 'catalog', 'tag', 'usage', 'presets', 'messages', 'objects', 'state_text', 'family_text' ) as $template )
            $this->assertFileEquals( $root . 'design/admin4/templates/customtag/' . $template . '.tpl', $root . 'design/admin/templates/customtag/' . $template . '.tpl' );
        $this->assertFileEquals( $root . 'design/admin4/javascript/page/customtag_preview.js', $root . 'design/admin/javascript/page/customtag_preview.js' );
    }
}
