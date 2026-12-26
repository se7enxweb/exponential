<?php
/**
 * Packing at level 2 or higher without the optimizer settings: when ezjscore.ini of the extension is not read (a test
 * run without the extension's settings, a siteaccess that leaves the extension out), CssOptimizer[] and
 * JavaScriptOptimizer[] are not set. ezjscPacker is autoloaded even when the extension is not active (the custom tag
 * assets call it whenever the class exists), so this happens outside tests too. The files are packed without an optimizer and nothing warns.
 *
 *  MO-01 - a style sheet packs with no warning when CssOptimizer[] is not set
 *  MO-02 - the same with an empty CssOptimizer[]: no optimizer runs, the content is the source
 *
 * No database; the files written under var/tmp and the packed cache file are removed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ezjscPackerMissingOptimizerSettingTest extends ezpTestCase
{
    /** @var array|false|null */
    private $saved = null;

    /** @var bool */
    private $had = false;

    protected function setUp(): void
    {
        parent::setUp();
        $ini = eZINI::instance( 'ezjscore.ini' );
        $this->had = $ini->hasVariable( 'eZJSCore', 'CssOptimizer' );
        $this->saved = $this->had ? $ini->variable( 'eZJSCore', 'CssOptimizer' ) : null;
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        if ( $this->had )
            $ini->setVariable( 'eZJSCore', 'CssOptimizer', $this->saved );
        else if ( $ini->hasVariable( 'eZJSCore', 'CssOptimizer' ) )
            $ini->removeSetting( 'eZJSCore', 'CssOptimizer' );
        parent::tearDown();
    }

    /**
     * @return array( warnings, http paths )
     */
    private function pack( $css )
    {
        $file = 'var/tmp/ezjsc-missing-optimizer-' . getmypid() . '-' . md5( $css ) . '.css';
        file_put_contents( eZSys::rootDir() . '/' . $file, $css );
        $warnings = array();
        // only the packer's own optimizer loop is checked here (a missing setting made foreach() warn)
        set_error_handler( function ( $errno, $message, $file ) use ( &$warnings ) { if ( substr( $file, -15 ) === 'ezjscpacker.php' ) $warnings[] = $message; return true; }, E_WARNING | E_NOTICE | E_DEPRECATED );
        try
        {
            $http = ezjscPacker::buildStylesheetFiles( array( $file ), 3 );
        }
        finally
        {
            restore_error_handler();
            @unlink( eZSys::rootDir() . '/' . $file );
        }
        return array( $warnings, (array)$http );
    }

    /** MO-01 */
    public function testNoWarningWithoutTheSetting()
    {
        if ( eZINI::instance( 'ezjscore.ini' )->hasVariable( 'eZJSCore', 'CssOptimizer' ) )
            eZINI::instance( 'ezjscore.ini' )->removeSetting( 'eZJSCore', 'CssOptimizer' );
        $this->assertFalse( eZINI::instance( 'ezjscore.ini' )->hasVariable( 'eZJSCore', 'CssOptimizer' ) );
        list( $warnings, $http ) = $this->pack( "/* mo-01 */\n.a { color: red; }\n" );
        $this->assertSame( array(), $warnings );
        $this->assertNotEmpty( $http );
    }

    /** MO-02 */
    public function testEmptySettingRunsNoOptimizer()
    {
        eZINI::instance( 'ezjscore.ini' )->setVariable( 'eZJSCore', 'CssOptimizer', array() );
        list( $warnings, $http ) = $this->pack( "/* mo-02 */\n.b   {   color : blue ; }\n" );
        $this->assertSame( array(), $warnings );
        $this->assertNotEmpty( $http );
    }
}
