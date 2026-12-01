<?php
/**
 * No module stylesheet restyles a shared component class. The admin bundle packs every design's and every
 * extension's stylesheets/modules/*.css together with components.css, so a module rule on a class that components.css
 * defines reaches every admin page that uses the component, not only the module's own.
 *
 * Why: exp_code 0.0.0.1 used the shared .a4-code (monospace text) as the frame of its code workbench (flex, 70vh,
 * min-height 360px), and every .a4-code on other admin pages (ezupdate, git_manager, the App Store) became a large
 * empty box. A module gives its own element an .a4-<module>-* class instead.
 *
 * The rule:
 * - components.css defines a class when the class is in the subject (the last compound selector) of one of its rules.
 * - A selector of a module stylesheet whose subject names such a class must be scoped by the module: it also names an
 *   id or an .a4- class that components.css does not define, e.g. ".a4-setup-list .a4-btn" or "#role-list > .a4-card".
 *   A shared class on its own, with a state class (".a4-code.is-open"), under another shared class (".a4-page
 *   .a4-code") or with a descendant (".a4-code *") fails.
 * - KNOWN lists the module rules that already did this when the test was written (2026-12-01). They style classes
 *   that components.css also styles for the same element, so they are split definitions rather than clashes, but
 *   they belong in one place. The list only shrinks: a listed selector that is gone fails until it is taken off.
 *
 * Checked on the files alone; no database, no installation. Every design (design/<name>) and every extension
 * (extension/<name>/design/<name>) of the tree is read, so the test also guards the extensions installed next to
 * the kernel when it is run in an installation.
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminComponentClassClashTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminComponentClassClashTest extends PHPUnit\Framework\TestCase
{
    /**
     * Module rules that restyled a class of components.css before this test, "<file from the root>: <selector>".
     * This list only shrinks.
     */
    const KNOWN = array(
        'design/admin/stylesheets/modules/people.css: .a4-role-policies',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy',
        'design/admin/stylesheets/modules/people.css: .a4-role-policies > .a4-role-policy:where(:nth-child(even of :not([hidden])))',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy.is-full',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy.is-roles',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy.is-selected',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy.is-dragging',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy.is-moved',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy-main',
        'design/admin/stylesheets/modules/people.css: .a4-role-sentence',
        'design/admin/stylesheets/modules/people.css: .a4-role-policy-detail',
        'design/admin/stylesheets/modules/people.css: .a4-role-group-head',
        'design/admin/stylesheets/modules/people.css: .a4-role-group-head:first-child',
        'design/admin/stylesheets/modules/people.css: .a4-page .a4-figures a.a4-figure:hover',
        'design/admin/stylesheets/modules/people.css: .a4-page .a4-figures a.a4-figure',
        'design/admin/stylesheets/modules/structure.css: .a4-class-datatype',
        'design/admin/stylesheets/modules/structure.css: .a4-class-datatype:empty',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policies',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policies > .a4-role-policy:where(:nth-child(even of :not([hidden])))',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy.is-full',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy.is-roles',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy.is-selected',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy.is-dragging',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy.is-moved',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy-main',
        'design/admin4/stylesheets/modules/people.css: .a4-role-sentence',
        'design/admin4/stylesheets/modules/people.css: .a4-role-policy-detail',
        'design/admin4/stylesheets/modules/people.css: .a4-role-group-head',
        'design/admin4/stylesheets/modules/people.css: .a4-role-group-head:first-child',
        'design/admin4/stylesheets/modules/people.css: .a4-page .a4-figures a.a4-figure:hover',
        'design/admin4/stylesheets/modules/people.css: .a4-page .a4-figures a.a4-figure',
        'design/admin4/stylesheets/modules/structure.css: .a4-class-datatype',
        'design/admin4/stylesheets/modules/structure.css: .a4-class-datatype:empty',
    );

    private static $root;

    public static function setUpBeforeClass(): void
    {
        self::$root = dirname( __DIR__, 3 );
    }

    /**
     * Splits $text on $separator characters that are not inside parentheses or brackets
     */
    private static function splitTopLevel( $text, $separators )
    {
        $parts = array();
        $depth = 0;
        $current = '';
        $length = strlen( $text );
        for ( $i = 0; $i < $length; ++$i )
        {
            $char = $text[$i];
            if ( $char === '(' || $char === '[' )
            {
                ++$depth;
            }
            elseif ( $char === ')' || $char === ']' )
            {
                --$depth;
            }
            if ( $depth === 0 && strpos( $separators, $char ) !== false )
            {
                $parts[] = $current;
                $current = '';
                continue;
            }
            $current .= $char;
        }
        $parts[] = $current;
        return array_values( array_filter( array_map( 'trim', $parts ), 'strlen' ) );
    }

    /**
     * Returns the selectors of a stylesheet, one per entry, without comments and at-rule preludes
     */
    public static function selectors( $css )
    {
        $css = preg_replace( '~/\*.*?\*/~s', '', $css );
        $selectors = array();
        $start = 0;
        $length = strlen( $css );
        for ( $i = 0; $i < $length; ++$i )
        {
            $char = $css[$i];
            if ( $char === '{' )
            {
                $prelude = trim( substr( $css, $start, $i - $start ) );
                if ( $prelude !== '' && $prelude[0] !== '@' )
                {
                    $selectors = array_merge( $selectors, self::splitTopLevel( $prelude, ',' ) );
                }
                $start = $i + 1;
            }
            elseif ( $char === '}' || $char === ';' )
            {
                $start = $i + 1;
            }
        }
        return $selectors;
    }

    /**
     * Returns the .a4- class names (without the dot) of a selector; $topLevel leaves out those inside :not(), :is() ...
     */
    public static function a4Classes( $selector, $topLevel = false )
    {
        if ( $topLevel )
        {
            do
            {
                $selector = preg_replace( '/\([^()]*\)/', '', $selector, -1, $count );
            }
            while ( $count > 0 );
        }
        preg_match_all( '/\.(a4-[A-Za-z0-9_-]+)/', $selector, $matches );
        return array_values( array_unique( $matches[1] ) );
    }

    /**
     * Returns the subject of a selector: its last compound selector
     */
    public static function subject( $selector )
    {
        $compounds = self::splitTopLevel( $selector, " \t\n>+~" );
        return $compounds ? end( $compounds ) : '';
    }

    /**
     * Returns the classes components.css defines, as class => true
     */
    public static function definedClasses( $css )
    {
        $classes = array();
        foreach ( self::selectors( $css ) as $selector )
        {
            foreach ( self::a4Classes( self::subject( $selector ), true ) as $class )
            {
                $classes[$class] = true;
            }
        }
        return $classes;
    }

    /**
     * Returns the selectors of a stylesheet that restyle a defined class without a scope of the module's own
     */
    public static function clashes( $css, array $shared )
    {
        $found = array();
        foreach ( self::selectors( $css ) as $selector )
        {
            $subjectShared = array_filter( self::a4Classes( self::subject( $selector ), true ), function ( $class ) use ( $shared ) { return isset( $shared[$class] ); } );
            if ( !$subjectShared )
            {
                continue;
            }
            $ownClass = array_filter( self::a4Classes( $selector ), function ( $class ) use ( $shared ) { return !isset( $shared[$class] ); } );
            $hasId = preg_match( '/#[A-Za-z_-][\w-]*/', $selector );
            if ( !$ownClass && !$hasId )
            {
                $found[] = $selector;
            }
        }
        return array_values( array_unique( $found ) );
    }

    /**
     * Returns the module stylesheets of every design and every extension design of the tree
     */
    private static function moduleStylesheets()
    {
        $files = array_merge(
            glob( self::$root . '/design/*/stylesheets/modules/*.css' ) ?: array(),
            glob( self::$root . '/extension/*/design/*/stylesheets/modules/*.css' ) ?: array()
        );
        sort( $files );
        return $files;
    }

    /**
     * Returns every clash of the tree, "<file from the root>: <selector>"
     */
    private static function report()
    {
        $shared = self::definedClasses( AdminFiles::read( self::$root . '/design/admin4/stylesheets/components.css' ) );
        $report = array();
        foreach ( self::moduleStylesheets() as $file )
        {
            foreach ( self::clashes( AdminFiles::read( $file ), $shared ) as $selector )
            {
                $report[] = substr( $file, strlen( self::$root ) + 1 ) . ": $selector";
            }
        }
        return $report;
    }

    public function testComponentsDefineTheSharedClasses()
    {
        $shared = self::definedClasses( AdminFiles::read( self::$root . '/design/admin4/stylesheets/components.css' ) );
        foreach ( array( 'a4-card', 'a4-btn', 'a4-code' ) as $class )
        {
            $this->assertArrayHasKey( $class, $shared, "components.css defines .$class; if it was renamed, update this test" );
        }
    }

    public function testTheRuleCatchesAClash()
    {
        $shared = self::definedClasses( ".a4-code { font-family: monospace; }\n.a4-page .a4-btn:not(.a4-x) { }\nhtml.a4-js .a4-page { }\n" );
        $this->assertSame( array( 'a4-code' => true, 'a4-btn' => true, 'a4-page' => true ), $shared );
        $css = "/* .a4-code { } */\n.a4-code { display: flex; }\n.a4-code.is-aaa, .a4-code-side { }\n"
             . "@media (min-width: 1px) { .a4-page .a4-code * { } .a4-code [hidden] { } }\n"
             . ".a4-setup-list .a4-btn { }\n#role-list > .a4-btn:where(:nth-child(even of :not([hidden]))) { }\n"
             . "html.a4-code-focus .a4-code { }\n.a4-code-workbench { }\n.a4-x:is(.a, .b) { }\n";
        $this->assertSame( array( '.a4-code', '.a4-code.is-aaa' ), self::clashes( $css, $shared ) );
    }

    public function testAModuleStylesheetIsRead()
    {
        $this->assertNotEmpty( self::moduleStylesheets(), 'no module stylesheet found: the test would check nothing' );
    }

    public function testNoModuleStylesheetRestylesASharedClass()
    {
        $new = array_values( array_diff( self::report(), self::KNOWN ) );
        $this->assertSame(
            array(),
            $new,
            "A module stylesheet restyles a class of components.css; the admin bundle applies it to every admin page. "
            . "Give the module's element an .a4-<module>-* class of its own, or scope the rule under one:\n"
            . implode( "\n", $new )
        );
    }

    public function testKnownClashesOnlyShrink()
    {
        $gone = array_values( array_diff( self::KNOWN, self::report() ) );
        $this->assertSame( array(), $gone, "Take these off AdminComponentClassClashTest::KNOWN, they are fixed:\n" . implode( "\n", $gone ) );
    }
}
