<?php
/**
 * exp:template:check: a .stpl that uses a template operator only an inactive extension registers (sevenx_themes_media's
 * ng_render_field on installations that do not activate the theme) is a NOTE naming the extension
 * (STPL-INACTIVE-EXTENSION-OPERATOR), not an ERROR; an operator no extension has stays STPL-SYNTAX-001.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expSmartyInactiveExtensionOperatorTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/exp-inactive-op-' . getmypid() . '-' . mt_rand();
        foreach ( array( 'mediatheme' => array( 'ng_render_field', 'ng_query' ), 'activeone' => array( 'active_only_op' ) ) as $ext => $ops )
        {
            mkdir( "{$this->dir}/$ext/autoloads", 0777, true );
            file_put_contents( "{$this->dir}/$ext/autoloads/eztemplateautoload.php",
                "<?php\n\$eZTemplateOperatorArray = array();\n\$eZTemplateOperatorArray[] = array( 'script' => 'x.php', 'class' => 'X',\n    \"operator_names\" => array( '" . implode( "', '", $ops ) . "' ) );\n" );
        }
        mkdir( "{$this->dir}/nooperators/autoloads", 0777, true );
        file_put_contents( "{$this->dir}/nooperators/autoloads/eztemplateautoload.php", "<?php\n// 'unrelated_name' but no operator list\n" );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'mediatheme', 'activeone', 'nooperators' ) as $ext )
        {
            @unlink( "{$this->dir}/$ext/autoloads/eztemplateautoload.php" );
            @rmdir( "{$this->dir}/$ext/autoloads" );
            @rmdir( "{$this->dir}/$ext" );
        }
        @rmdir( $this->dir );
    }

    public function testTheInactiveExtensionThatListsTheOperatorIsNamed()
    {
        $this->assertSame( 'mediatheme', expTemplateBridge::inactiveExtensionOperator( 'ng_render_field', $this->dir, array( 'activeone' ) ) );
        $this->assertNull( expTemplateBridge::inactiveExtensionOperator( 'ng_render_field', $this->dir, array( 'activeone', 'mediatheme' ) ), 'active: the template system has it' );
        $this->assertNull( expTemplateBridge::inactiveExtensionOperator( 'active_only_op', $this->dir, array( 'activeone' ) ), 'its extension is active' );
        $this->assertNull( expTemplateBridge::inactiveExtensionOperator( 'nobody_has_this', $this->dir, array() ) );
        $this->assertNull( expTemplateBridge::inactiveExtensionOperator( 'unrelated_name', $this->dir, array() ), 'a file without an operator list' );
        $this->assertNull( expTemplateBridge::inactiveExtensionOperator( "x'); //", $this->dir, array() ), 'only operator-like names are looked up' );
    }

    public function testSmartyMessagesForUnknownModifiersAndFunctions()
    {
        $this->assertSame( array( 'ng_render_field', 'mediatheme' ),
            expSmartyTemplateChecker::inactiveExtensionOf( "unknown modifier 'ng_render_field'", $this->dir, array() ) );
        $this->assertSame( array( 'ng_query', 'mediatheme' ),
            expSmartyTemplateChecker::inactiveExtensionOf( "unknown function 'ng_query'", $this->dir, array() ) );
        $this->assertNull( expSmartyTemplateChecker::inactiveExtensionOf( "unknown modifier 'nobody_has_this'", $this->dir, array() ) );
        $this->assertNull( expSmartyTemplateChecker::inactiveExtensionOf( 'unclosed {if} tag', $this->dir, array() ) );
    }

    public function testTheRuleIsANote()
    {
        $this->assertSame( 'NOTE', expTemplateChecker::RULES['STPL-INACTIVE-EXTENSION-OPERATOR'][0] );
        $this->assertSame( 'ERROR', expTemplateChecker::RULES['STPL-SYNTAX-001'][0], 'an unknown operator of no extension stays an error' );
    }
}
