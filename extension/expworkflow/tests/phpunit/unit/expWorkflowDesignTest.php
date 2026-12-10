<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The extension's templates run under a Content Security Policy without 'unsafe-inline': no inline script, no
 * style attribute, no on...= handler. D:add-workflow-runtime/9
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDesignTest extends TestCase
{
    private function templates(): array
    {
        $files = array();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/design', FilesystemIterator::SKIP_DOTS ) );
        foreach ( $it as $file )
        {
            if ( substr( $file->getFilename(), -4 ) === '.tpl' )
                $files[] = $file->getPathname();
        }
        sort( $files );
        return $files;
    }

    public function testInboxTemplatesExist(): void
    {
        $names = array_map( static function ( $p ) { return substr( $p, strpos( $p, 'templates/' ) + 10 ); }, $this->templates() );
        foreach ( array( 'view/full', 'view/line', 'icon/small' ) as $dir )
            $this->assertContains( 'collaboration/handlers/' . $dir . '/expworkflow.tpl', $names );
    }

    public function testNoInlineScriptStyleOrEventHandler(): void
    {
        $found = array();
        foreach ( $this->templates() as $path )
        {
            $source = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $path ) );
            $count = preg_match_all( '/\son[a-z]+\s*=/i', $source );
            $count += preg_match_all( '/\sstyle\s*=/i', $source );
            $count += preg_match_all( '/<script\b(?![^>]*\ssrc\s*=)/i', $source );
            if ( $count )
                $found[] = basename( $path ) . " ($count)";
        }
        $this->assertSame( array(), $found );
    }

    public function testWebhookTemplatesExistWithoutSelectOrInlineCode(): void
    {
        foreach ( array( 'list', 'edit', 'log', 'test' ) as $name )
        {
            $path = dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks/' . $name . '.tpl';
            $this->assertFileExists( $path );
            $source = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $path ) );
            $this->assertSame( 0, preg_match( '/<select\b/i', $source ), $name );
            $this->assertSame( 0, preg_match( '/<script\b/i', $source ), $name );
        }
    }

    public function testDesignIsRegistered(): void
    {
        $ini = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/design.ini.append.php' );
        $this->assertStringContainsString( 'DesignExtensions[]=expworkflow', $ini );
    }

    public function testApiScriptExistsWithoutUnsafeConstructs(): void
    {
        $path = dirname( __DIR__, 3 ) . '/design/admin4/javascript/expworkflow_api.js';
        $this->assertFileExists( $path );
        $source = (string) file_get_contents( $path );
        $this->assertStringContainsString( 'ezjscore/call', $source );
        $this->assertStringContainsString( 'X-CSRF-Token', $source );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|setAttribute\(\s*["\']style/', $source ) );
    }

    public function testListScriptExistsWithoutUnsafeConstructs(): void
    {
        $path = dirname( __DIR__, 3 ) . '/design/admin4/javascript/expworkflow_list.js';
        $this->assertFileExists( $path );
        $source = (string) file_get_contents( $path );
        $this->assertStringContainsString( 'data-expwf-action', $source );
        $this->assertStringContainsString( 'expwf-list-result', $source );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|setAttribute\(\s*["\']style|\bon[a-z]+\s*=/', $source ) );
    }

    public function testServerFunctionsAreRegisteredAndGuarded(): void
    {
        $root = dirname( __DIR__, 3 );
        $ini = (string) file_get_contents( $root . '/settings/ezjscore.ini.append.php' );
        $this->assertStringContainsString( 'FunctionList[]=expworkflow', $ini );
        $this->assertStringContainsString( 'Class=expWorkflowServerFunctions', $ini );
        $source = (string) file_get_contents( $root . '/classes/expworkflowserverfunctions.php' );
        $this->assertStringContainsString( "'POST'", $source );
        $this->assertStringContainsString( "'design'", $source );
        foreach ( array( 'validate', 'save', 'publish', 'duplicate', 'archive', 'move', 'testRun' ) as $function )
            $this->assertStringContainsString( 'public static function ' . $function . '(', $source );
    }

    public function testListTemplateWiring(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/list.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b/i', $source ) );
        foreach ( array( 'expworkflow_api.js', 'expworkflow_list.js', 'expworkflow_list_boot.js' ) as $script )
        {
            $this->assertStringContainsString( $script, $tpl );
            $this->assertFileExists( $root . '/design/admin4/javascript/' . $script );
        }
        $this->assertFileExists( $root . '/design/admin4/stylesheets/expworkflow.css' );
        $this->assertStringContainsString( 'expworkflow.css', $tpl );
        foreach ( array( 'duplicate', 'archive', 'move' ) as $action )
            $this->assertStringContainsString( 'data-expwf-action="' . $action . '"', $tpl );
        $this->assertStringContainsString( 'data-expwf-new-identifier', $tpl );
        $this->assertStringContainsString( 'id="expwf-list-result"', $tpl );
        $boot = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_list_boot.js' );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|\bon[a-z]+\s*=/', $boot ) );
    }

    public function testListActionsWrapAndDuplicateIsADetails(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/list.tpl' );
        $css = (string) file_get_contents( $root . '/design/admin4/stylesheets/expworkflow.css' );
        $this->assertStringContainsString( '<details class="expwf-duplicate">', $tpl );
        $this->assertSame( 1, preg_match( '#<details class="expwf-duplicate">.*data-expwf-new-identifier.*data-expwf-action="duplicate".*</details>#s', $tpl ) );
        $this->assertSame( 0, preg_match( '/td\.expwf-actions[^{]*\{[^}]*white-space:\s*nowrap/', $css ) );
        $this->assertSame( 1, preg_match( '/\.expwf-actions-row\s*\{[^}]*flex-wrap:\s*wrap/', $css ) );
    }

    /** X6 with autoResize takes the container's height; a container sized by its own content grew without end. */
    public function testEditorCanvasHasADefiniteHeight(): void
    {
        $root = dirname( __DIR__, 3 );
        $css = (string) file_get_contents( $root . '/design/admin4/stylesheets/expworkflow.css' );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/edit.tpl' );
        $this->assertStringContainsString( '<div class="expwf-canvas-box"><div id="expwf-canvas" class="expwf-canvas"></div><div id="expwf-overview" class="expwf-map" role="group"></div></div>', $tpl, 'the sized parent holds the canvas and the absolute overview only' );
        $this->assertSame( 1, preg_match( '/\.expwf-map\s*\{[^}]*position:\s*absolute/', $css ), 'the overview does not count for the parent\'s size' );
        $this->assertSame( 1, preg_match( '/\.expwf-canvas-box\s*\{[^}]*(?<![-\w])height:\s*clamp\(/', $css ) );
        $this->assertSame( 1, preg_match( '/\.expwf-minigraph-box\s*\{[^}]*(?<![-\w])height:\s*200px/', $css ) );
        $tab = (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' );
        $this->assertSame( 1, preg_match( '#<div class="expwf-minigraph-box"><div class="expwf-minigraph" [^>]*></div></div>#', $tab ), 'the tab graph is the only child of its sized parent' );
    }

    public function testListLabelsMatchScriptKeys(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/list.tpl' );
        preg_match_all( "/^\s*'(?:|)?(\w+)', '[^']*'\|i18n/m", $tpl, $m );
        preg_match( '/DEFAULT_LABELS = \{(.*?)\}/s', (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_list.js' ), $js );
        preg_match_all( '/^\s*(\w+):/m', $js[1], $keys );
        $given = array_map( 'trim', array_map( static function ( $k ) { return trim( $k, "', " ); }, $m[1] ) );
        sort( $given );
        $expected = $keys[1];
        sort( $expected );
        $this->assertSame( $expected, $given );
    }

    public function testOverviewViewAndTemplate(): void
    {
        $root = dirname( __DIR__, 3 );
        $view = (string) file_get_contents( $root . '/modules/expworkflow/overview.php' );
        $this->assertStringContainsString( "hasAccessTo( 'expworkflow', 'design' )", $view );
        $this->assertStringContainsString( 'design:expworkflow/overview.tpl', $view );
        foreach ( array( 'definitions()', 'kernel()', 'running()' ) as $call )
            $this->assertStringContainsString( '->' . $call, $view );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/overview.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b|<script\b|<form\b|\sstyle=|\bon[a-z]+\s*=/i', $source ) );
        foreach ( array( 'definitions.warnings', 'kernel.warnings', 'kernel.triggers', 'running.stages', 'running.overdue_timers',
                         'running.long_waiting', 'running.dead', 'running.drift' ) as $part )
            $this->assertStringContainsString( '$' . $part, $source );
        $this->assertStringContainsString( 'expworkflow.css', $tpl );
    }

    public function testTabScriptTemplateAndLabels(): void
    {
        $root = dirname( __DIR__, 3 );
        $js = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_tab.js' );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|setAttribute\(\s*["\']style|\bon[a-z]+\s*=/', $js ) );
        $this->assertStringContainsString( 'readOnly: true', $js );
        $this->assertStringContainsString( 'expwf-current-stage', $js );
        $boot = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_tab_boot.js' );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|innerHTML|cssText|\bon[a-z]+\s*=/', $boot ) );

        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b|<script\b|<style\b|\sstyle=/i', $source ) );
        foreach ( array( 'vendor/x6/x6.min.js', 'expworkflow_convert.js', 'expworkflow_api.js', 'expworkflow_canvas.js', 'expworkflow_tab.js', 'expworkflow_tab_boot.js' ) as $script )
            $this->assertStringContainsString( "'" . $script . "'", $tpl );
        $this->assertStringContainsString( "'vendor/x6/x6.css'", $tpl );
        $this->assertStringContainsString( 'class="expwf-minigraph" data-definition=', $tpl );
        $this->assertStringContainsString( 'data-labels=', $tpl );

        preg_match_all( "/^\s*'(\w+)', '[^']*'\|i18n/m", $tpl, $m );
        preg_match( '/DEFAULT_LABELS = \{(.*?)\}/s', $js, $labels );
        preg_match_all( '/^\s*(\w+):/m', $labels[1], $keys );
        $given = $m[1];
        $expected = $keys[1];
        sort( $given );
        sort( $expected );
        $this->assertSame( $expected, $given );

        $functions = (string) file_get_contents( $root . '/classes/expworkflowserverfunctions.php' );
        foreach ( array( 'fire', 'start' ) as $function )
        {
            $this->assertStringContainsString( "fn = '" . $function . "'", $js );
            $this->assertStringContainsString( 'public static function ' . $function . '(', $functions );
        }
    }

    public function testContentTabTemplatesAndSettings(): void
    {
        $root = dirname( __DIR__, 3 );
        $ini = (string) file_get_contents( $root . '/settings/admininterface.ini.append.php' );
        $this->assertStringContainsString( "AdditionalTabs[]=expworkflow\n", $ini );
        $this->assertStringContainsString( "[AdditionalTab_expworkflow]\nNavigationPartName=ezcontentnavigationpart\n", $ini );
        $this->assertStringContainsString( "HeaderTemplate=expworkflow_header.tpl\n", $ini );
        foreach ( array( 'expworkflow.tpl', 'expworkflow_header.tpl' ) as $name )
            $this->assertFileExists( $root . '/design/admin4/templates/tabs/' . $name );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        foreach ( array( 'expworkflow.tpl', 'expworkflow_header.tpl' ) as $name )
        {
            $t = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $root . '/design/admin4/templates/tabs/' . $name ) );
            $this->assertSame( 0, preg_match( '/<select\b|<script\b|\sstyle\s*=|\son[a-z]+\s*=/i', $t ), $name );
        }
        foreach ( array( 'data-expwf-action="fire"', 'data-expwf-action="start"', 'data-comment-mode=', 'data-expwf-comment=' ) as $needle )
            $this->assertStringContainsString( $needle, $tpl );
        $this->assertStringContainsString( 'expqueue/job/', (string) file_get_contents( $root . '/classes/expworkflowcontenttab.php' ) );
    }

    public function testEditorTemplateWiring(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/edit.tpl' );
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b/i', $source ) );
        foreach ( array( 'vendor/x6/x6.min.js', 'expworkflow_convert.js', 'expworkflow_api.js', 'expworkflow_canvas.js', 'expworkflow_editor.js', 'vendor/x6/x6.css', 'expworkflow.css' ) as $file )
            $this->assertStringContainsString( $file, $tpl );
        foreach ( array( 'vendor/x6/x6.min.js', 'expworkflow_convert.js', 'expworkflow_api.js', 'expworkflow_canvas.js', 'expworkflow_editor.js' ) as $file )
            $this->assertFileExists( $root . '/design/admin4/javascript/' . $file );
        $this->assertFileExists( $root . '/design/admin4/stylesheets/vendor/x6/x6.css' );
        $this->assertStringContainsString( 'data-conf=', $tpl );
        $this->assertStringContainsString( 'data-labels=', $tpl );
        $js = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_editor.js' );
        $this->assertSame( 0, preg_match( '/eval\(|new Function|cssText|insertAdjacentHTML|innerHTML\s*=(?!\s*\'\')/', $js ) );
        $this->assertStringContainsString( 'id="expwf-panel"', $tpl );
        $this->assertSame( 0, preg_match( '/<select\b|type=["\']color["\']|createElement\(\s*[\'"]select[\'"]|type\s*=\s*["\']color/i', $js . $source ) );
    }

    public function testEditorLabelsMatchScriptKeys(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) file_get_contents( $root . '/design/admin4/templates/expworkflow/edit.tpl' );
        preg_match_all( "/^\s*(?:\\{def \\\$labels = hash\\(\\s*)?'(\\w+)', '[^']*'\\|i18n/m", $tpl, $m );
        preg_match( '/DEFAULT_LABELS = \{(.*?)\}/s', (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_editor.js' ), $js );
        preg_match_all( '/^\s*(\w+):/m', $js[1], $keys );
        $given = $m[1];
        sort( $given );
        $expected = $keys[1];
        sort( $expected );
        $this->assertSame( $expected, $given );
        $script = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_editor.js' );
        preg_match_all( "/\bt\( '(\w+)' \)/", $script, $used );
        foreach ( array_unique( $used[1] ) as $key )
            $this->assertContains( $key, $expected );
        foreach ( $expected as $key )
            $this->assertContains( $key, $used[1] );
    }

    /** Every server function the editor posts to is a public static method of the server functions class. */
    public function testEditorCallsOnlyExistingServerFunctions(): void
    {
        $root = dirname( __DIR__, 3 );
        $js = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_editor.js' );
        preg_match_all( "/post\( '(\w+)'/", $js, $m );
        preg_match_all( '/public static function (\w+)\(/', (string) file_get_contents( $root . '/classes/expworkflowserverfunctions.php' ), $methods );
        $this->assertNotEmpty( $m[1] );
        foreach ( array_unique( $m[1] ) as $fn )
            $this->assertContains( $fn, $methods[1] );
    }

    public function testServerFunctionsAreHardenedAndStartChecksTheDraft(): void
    {
        $code = (string) file_get_contents( dirname( __DIR__, 3 ) . '/classes/expworkflowserverfunctions.php' );
        $this->assertStringContainsString( 'protected static function hasPolicy(', $code );
        $this->assertStringNotContainsString( 'public static function hasPolicy(', $code );
        $this->assertStringContainsString( 'catch ( Throwable $e )', $code );
        $this->assertStringContainsString( 'expWorkflowContentTab::DRAFT', $code );
        $this->assertStringContainsString( "attribute( 'creator_id' )", $code );
    }

    /** Scenario: Editor without the design permission: the button is drawn per instance with canCancel, the function decides per instance. D:fix-workflow-security-hardening/4 */
    public function testCancelIsWiredFromTabToServerFunction(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' ) );
        $this->assertSame( 1, substr_count( $tpl, 'data-expwf-action="cancel"' ) );
        $this->assertMatchesRegularExpression( '/\{if \$instance\.canCancel\}(?:(?!\{\/if\}).)*data-expwf-action="cancel"/s', $tpl );
        $js = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_tab.js' );
        $this->assertStringContainsString( "send( yes, 'cancel', { instance: button.getAttribute( 'data-instance' ), comment:", $js );
        foreach ( array( 'cancel_confirm', 'cancel_comment', 'cancel_yes', 'cancel_no', 'done_cancel' ) as $key )
            $this->assertStringContainsString( "t( '" . $key . "' )", $js );
        $this->assertSame( 0, preg_match( '/\bconfirm\s*\(|\balert\s*\(|\bprompt\s*\(/', $js ), 'no browser dialogs' );
        $code = (string) file_get_contents( $root . '/classes/expworkflowserverfunctions.php' );
        $this->assertMatchesRegularExpression( '/public static function cancel\( \$args \).*?self::mayCancel\( \$instance, \$user \).*?\}, \'none\' \);/s', $code );
        $this->assertStringContainsString( "hasAccessTo( 'expworkflow', 'cancel' )", $code );
    }

    public function testVoteCountsAndSeenModifiedReachTabAndInbox(): void
    {
        $root = dirname( __DIR__, 3 );
        $tab = (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' );
        $inbox = (string) file_get_contents( $root . '/design/admin4/templates/collaboration/handlers/view/full/expworkflow.tpl' );
        $js = (string) file_get_contents( $root . '/design/admin4/javascript/expworkflow_tab.js' );
        $this->assertStringContainsString( 'data-modified="{$instance.modified|int}"', $tab );
        $this->assertStringContainsString( '{$transition.votes|int}/{$transition.needed|int}', $tab );
        $this->assertStringContainsString( "seen: button.getAttribute( 'data-modified' )", $js );
        $this->assertStringContainsString( 'name="Collaboration_SeenModified"', $inbox );
        $this->assertStringContainsString( '{$t.votes|int}/{$t.needed|int}', $inbox );
        $this->assertStringContainsString( "(int) self::post( 'seen' )", (string) file_get_contents( $root . '/classes/expworkflowserverfunctions.php' ) );
        $this->assertStringContainsString( 'Collaboration_SeenModified', (string) file_get_contents( $root . '/collaboration/expworkflow/expworkflowcollaborationhandler.php' ) );
    }

    /** @return array colour (#rrggbb) => true: Tailwind CSS 3.4's palette, white, black and the logo's orange (as AdminTokenPaletteTest) */
    private function palette(): array
    {
        $fixture = json_decode( (string) file_get_contents( dirname( __DIR__, 5 ) . '/tests/tests/design/fixtures/tailwind-palette-3.4.17.json' ), true );
        $this->assertIsArray( $fixture, 'Tailwind palette fixture' );
        $out = array( '#ffffff' => true, '#000000' => true, '#f15a28' => true );
        foreach ( $fixture['colors'] as $steps )
            foreach ( $steps as $hex )
                $out[strtolower( $hex )] = true;
        return $out;
    }

    private static function longHex( string $hex ): string
    {
        $hex = strtolower( $hex );
        return strlen( $hex ) === 4 ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
    }

    /** @return array token name => light value, the first definition in admin4's components.css */
    private function lightTokens(): array
    {
        $css = preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( dirname( __DIR__, 5 ) . '/design/admin4/stylesheets/components.css' ) );
        preg_match_all( '/(--a4-[a-z0-9-]+)\s*:\s*([^;]+);/', $css, $m, PREG_SET_ORDER );
        $tokens = array();
        foreach ( $m as $hit )
            if ( !isset( $tokens[$hit[1]] ) )
                $tokens[$hit[1]] = trim( $hit[2] );
        return $tokens;
    }

    /**
     * expworkflow.css takes its colours from the admin4 tokens: a hex value only as the fallback of var(--a4-…), equal
     * to the token's light value and a colour of the Tailwind palette; no other colour literal.
     */
    public function testStylesheetColoursComeOnlyFromAdmin4Tokens(): void
    {
        $css = preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/stylesheets/expworkflow.css' ) );
        $palette = $this->palette();
        $tokens = $this->lightTokens();
        preg_match_all( '/var\(\s*(--a4-[a-z0-9-]+)\s*(?:,\s*([^()]*?))?\s*\)/', $css, $m, PREG_SET_ORDER );
        $this->assertNotEmpty( $m );
        foreach ( $m as $hit )
        {
            $this->assertArrayHasKey( $hit[1], $tokens, 'unknown token ' . $hit[1] );
            if ( !isset( $hit[2] ) || $hit[2] === '' )
                continue;
            $this->assertMatchesRegularExpression( '/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/i', $hit[2], 'fallback of ' . $hit[1] . ' is a hex colour' );
            $this->assertArrayHasKey( self::longHex( $hit[2] ), $palette, $hit[2] . ' (' . $hit[1] . ') is not in the Tailwind palette' );
            $this->assertSame( self::longHex( $tokens[$hit[1]] ), self::longHex( $hit[2] ), 'fallback of ' . $hit[1] . ' equals its light value' );
        }
        $rest = preg_replace( '/var\(\s*--a4-[a-z0-9-]+\s*,\s*#[0-9a-f]{3,6}\s*\)/i', '', $css );
        preg_match_all( '/:([^;{}]*)/', $rest, $values );
        $literals = array();
        foreach ( $values[1] as $value )
            if ( preg_match( '/#[0-9a-f]{3,8}\b|\brgba?\(|\bhsla?\(|\b(?:white|black|red|blue|green|gray|grey)\b/i', $value ) )
                $literals[] = trim( $value );
        $this->assertSame( array(), $literals );
        $this->assertSame( 0, preg_match( '/data-a4-theme/', $css ), 'no private dark mode block: the tokens switch' );
    }

    /** The scripts and templates set no colour; the editor's swatch values are stored data, drawn by class. */
    public function testScriptsAndTemplatesSetNoColour(): void
    {
        $root = dirname( __DIR__, 3 ) . '/design/admin4';
        $files = array_merge( glob( $root . '/javascript/*.js' ), $this->templates() );
        $found = array();
        foreach ( $files as $path )
        {
            $source = (string) file_get_contents( $path );
            $source = preg_replace( '/var SWATCHES = \[[^\]]*\];/', '', $source );
            if ( preg_match( '/#[0-9a-f]{6}\b|#[0-9a-f]{3}\b|\brgba?\(/i', $source ) )
                $found[] = basename( $path );
            if ( preg_match( "/setProperty\(\s*'(?:color|background|background-color|border-color|fill|stroke)'/", $source ) )
                $found[] = basename( $path ) . ' (colour set by script)';
        }
        $this->assertSame( array(), $found );
        $css = (string) file_get_contents( $root . '/stylesheets/expworkflow.css' );
        for ( $n = 0; $n < 6; $n++ )
            $this->assertMatchesRegularExpression( '/\.expwf-swatch-' . $n . ' \{ background: var\(--a4-[a-z0-9-]+, #[0-9a-f]+\); \}/', $css );
    }

    /** Buttons of the list and the dashboard carry an icon of the shipped Bootstrap Icons set (a class of components.css). */
    public function testIconsExistInTheShippedSet(): void
    {
        $known = array();
        preg_match_all( '/\.(a4-bi-[a-z0-9-]+)\s*\{/', (string) file_get_contents( dirname( __DIR__, 5 ) . '/design/admin4/stylesheets/components.css' ), $m );
        foreach ( $m[1] as $name )
            $known[$name] = true;
        $root = dirname( __DIR__, 3 ) . '/design/admin4';
        $used = array();
        foreach ( array_merge( glob( $root . '/javascript/*.js' ), $this->templates() ) as $path )
        {
            $source = (string) file_get_contents( $path );
            preg_match_all( '/a4-bi-([a-z0-9-]+)/', $source, $hits );
            foreach ( $hits[1] as $name )
                $used['a4-bi-' . $name] = basename( $path );
            // the icon of button( cls, text, icon[, true] ) and withIcon( tag, cls, text, icon ): a literal closing the call, not a t( 'key' )
            preg_match_all( "/\b(?:button|withIcon)\(.*?(?<!t\( )'([a-z0-9-]+)'(?:, true)? \)/", $source, $calls );
            foreach ( $calls[1] as $name )
                $used['a4-bi-' . $name] = basename( $path );
        }
        $this->assertNotEmpty( $used );
        $missing = array_diff_key( $used, $known );
        $this->assertSame( array(), $missing );
        foreach ( array( 'list.tpl', 'dashboard.tpl' ) as $tpl )
            $this->assertStringContainsString( 'a4-icon a4-bi-', (string) file_get_contents( $root . '/templates/expworkflow/' . $tpl ), $tpl );
    }

    /** The webhook form is a card with one primary button, every button carries an icon, and "New webhook" is primary. D:fix-workflow-browser-findings/10 */
    public function testWebhookFormIsACardWithIconButtons(): void
    {
        $dir = dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/hooks/';
        $edit = (string) preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $dir . 'edit.tpl' ) );
        $this->assertStringContainsString( 'a4-card', $edit );
        $this->assertSame( 1, preg_match_all( '/a4-btn-primary/', $edit ) );
        $this->assertSame( 2, preg_match_all( '/<form\b/', $edit ) );  // the form and the test form, never nested
        preg_match_all( '/<(?:a|button)\b[^>]*class="[^"]*\ba4-btn\b[^"]*"[^>]*>.*?<\/(?:a|button)>/s', $edit, $buttons );
        $this->assertCount( 3, $buttons[0] );
        foreach ( $buttons[0] as $button )
            $this->assertStringContainsString( 'a4-icon a4-bi-', $button );
        $this->assertSame( 0, preg_match( '/<input\b[^>]*a4-btn/', $edit ) );
        $list = (string) file_get_contents( $dir . 'list.tpl' );
        $this->assertMatchesRegularExpression( '/a4-btn a4-btn-primary"[^>]*>\s*<span class="a4-icon a4-bi-plus-lg"/', $list );
    }

    /** The task page posts a comment without a transition and sets no inline script or style. D:fix-workflow-browser-findings/4 */
    public function testTaskPageOffersACommentWithoutTransition(): void
    {
        $tpl = (string) preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/templates/collaboration/handlers/view/full/expworkflow.tpl' ) );
        $this->assertStringContainsString( 'name="CollaborationAction_Comment"', $tpl );
        // Only a waiting task: a notify item or a left stage has no comment form (can_comment, built by content()).
        $this->assertStringContainsString( '{if $collab_item.content.can_comment}', $tpl );
        $this->assertStringContainsString( 'name="Collaboration_Comment"', $tpl );
        $this->assertSame( 1, preg_match( '/<form\b(?:(?!<\/form>).)*CollaborationAction_Comment(?:(?!<\/form>).)*<\/form>/s', $tpl ) );
        preg_match( '/<form\b(?:(?!<\/form>).)*CollaborationAction_Comment(?:(?!<\/form>).)*<\/form>/s', $tpl, $form );
        foreach ( array( 'CollaborationActionCustom', 'CollaborationTypeIdentifier', 'CollaborationItemID' ) as $hidden )
            $this->assertStringContainsString( 'name="' . $hidden . '"', $form[0] );
        $this->assertGreaterThan( strpos( $tpl, '{/foreach}' ), strpos( $tpl, 'CollaborationAction_Comment' ) );
        $this->assertSame( 0, preg_match( '/<script\b|\bstyle=|\bon[a-z]+=/i', $tpl ) );
    }

    /** Drafts come before the ended runs, and the ended runs sit in one closed group. D:fix-workflow-browser-findings/7 */
    public function testTabShowsDraftsBeforeOneCollapsedGroupOfEndedRuns(): void
    {
        $tpl = (string) preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/templates/tabs/expworkflow.tpl' ) );
        $drafts = strpos( $tpl, 'foreach $tab_data.drafts' );
        $ended = strpos( $tpl, 'foreach $tab_data.ended' );
        $this->assertNotFalse( $drafts );
        $this->assertNotFalse( $ended );
        $this->assertLessThan( $ended, $drafts );
        $this->assertGreaterThan( strpos( $tpl, 'foreach $tab_data.instances' ), $drafts );
        $this->assertSame( 1, substr_count( $tpl, 'expwf-ended-group' ) );
        $this->assertSame( 1, preg_match( '/<details class="a4-card expwf-ended-group">/', $tpl ) );
        $this->assertLessThan( $ended, strpos( $tpl, 'expwf-ended-group' ) );
        $this->assertStringContainsString( "'%count', \$tab_data.ended|count()", $tpl );
        $this->assertSame( 0, preg_match( '/<details[^>]*expwf-ended-group[^>]*\bopen\b/', $tpl ) );
        $this->assertSame( 0, preg_match( '/<details class="a4-card expwf-ended"/', $tpl ) );
    }

    /** Scenario: Tab text */
    public function testTabPrintsTheEditLineWashedAfterTheCurrentStage(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' ) );
        $this->assertMatchesRegularExpression( '/\{if \$instance\.editLine\}<p class="a4-meta expwf-edit-line">\{\$instance\.editLine\|wash\}<\/p>\{\/if\}/', $tpl );
        $this->assertLessThan( strpos( $tpl, 'expwf-edit-line' ), strpos( $tpl, 'expwf-current' ), 'after the current-stage paragraph' );
        $this->assertSame( 0, preg_match( '/expwf-edit-line[^>]*\sstyle\s*=/', $tpl ), 'no inline style' );
    }

    /**
     * The tab diagram is styled by tokens only, so dark mode reaches stages, ports and arrows. The look itself is checked
     * in the browser. D:fix-workflow-browser-findings/11
     */
    public function testTabMiniDiagramIsStyledByTokensOnly(): void
    {
        $root = dirname( __DIR__, 3 );
        $tpl = (string) preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $root . '/design/admin4/templates/tabs/expworkflow.tpl' ) );
        $this->assertStringContainsString( "'vendor/x6/x6.css'", $tpl );
        $this->assertStringContainsString( "'expworkflow.css'", $tpl );
        $css = (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $root . '/design/admin4/stylesheets/expworkflow.css' ) );
        foreach ( array( 'expwf-stage-holder' => 'background', 'expwf-port' => 'fill', 'expwf-edge' => 'stroke' ) as $part => $property )
        {
            $found = preg_match_all( '/\.expwf-minigraph\s+[^{}]*\.' . $part . '(?![\w-])[^{}]*\{([^{}]*)\}/', $css, $rules );
            $this->assertGreaterThan( 0, $found, '.expwf-minigraph rule for ' . $part );
            $declared = implode( ';', $rules[1] );
            $this->assertMatchesRegularExpression( '/\b' . $property . '\s*:\s*var\(\s*--a4-[a-z0-9-]+/', $declared, $part . ' takes its ' . $property . ' from a token' );
            $this->assertSame( 0, preg_match( '/:[^;]*(?:#[0-9a-f]{3,8}\b(?![^()]*\))|\brgba?\(|\bhsla?\()/i', preg_replace( '/var\([^()]*\)/', '', $declared ) ), $part . ' sets no colour literal' );
        }
    }
}
