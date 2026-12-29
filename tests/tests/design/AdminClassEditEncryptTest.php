<?php
/**
 * The "Encrypt" part of the class edit pages (admin, admin4), rendered: a datatype that can be encrypted has the checkbox,
 * one that was not made for it (expEncryptionContent::UNSUITED_DATATYPES) says so and posts nothing, unless Encrypt is on
 * from before: then the checkbox is there to turn it off, with a note that this is final. Every other datatype shows nothing.
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminClassEditEncryptTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminClassEditEncryptTest extends PHPUnit\Framework\TestCase
{
    const REFUSED = 'Encrypt (not possible for this datatype)';
    const FINAL_NOTE = 'Once Encrypt is off, it cannot be turned on again for this datatype.';

    private $savedGlobals = array();
    private $file;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 3 ) );
        foreach ( array( 'eZTemplateCompilerSettings', 'eZSiteBasics' ) as $name )
            $this->savedGlobals[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
        $GLOBALS['eZTemplateCompilerSettings']['compile'] = false;
        $GLOBALS['eZSiteBasics']['no-cache-adviced'] = true;
        if ( !is_dir( 'var/tmp' ) )
            mkdir( 'var/tmp', 0777, true );
        $this->file = 'var/tmp/phpunit-class-edit-encrypt-' . getmypid() . '.tpl';
    }

    protected function tearDown(): void
    {
        if ( is_file( $this->file ) )
            unlink( $this->file );
        eZTemplate::resetInstance();
        foreach ( $this->savedGlobals as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
    }

    private function render( $design, $encryptable, $refused, $enabled )
    {
        $source = AdminFiles::read( dirname( __DIR__, 3 ) . "/design/$design/templates/class/edit.tpl" );
        $this->assertSame( 1, preg_match( '#^ *\{if or\( \$Attributes\.item\.data_type\.is_encryptable.*?^    \{/if\}\n(?=</div>)#ms', $source, $m ), 'the Encrypt part' );
        file_put_contents( $this->file, $m[0] );
        $tpl = eZTemplate::factory();
        $tpl->setVariable( 'Attributes', array( 'item' => array( 'id' => 505, 'encryption' => array( 'enabled' => $enabled, 'search' => 'none', 'cache' => '' ),
            'data_type' => array( 'is_encryptable' => $encryptable, 'is_encryption_refused' => $refused, 'information' => array( 'name' => 'Matrix' ) ) ) ) );
        return trim( $tpl->fetch( $this->file ) );
    }

    public static function designs()
    {
        return array( 'admin' => array( 'admin' ), 'admin4' => array( 'admin4' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'designs' )]
    public function testWhatTheClassEditorShows( $design )
    {
        foreach ( array( false, true ) as $enabled )
        {
            $html = $this->render( $design, true, false, $enabled );
            $this->assertStringContainsString( 'name="ContentAttribute_exp_encrypt_checked[505]"', $html );
            $this->assertSame( $enabled, strpos( $html, 'checked="checked"' ) !== false );
            $this->assertStringNotContainsString( self::REFUSED, $html );
            $this->assertStringNotContainsString( self::FINAL_NOTE, $html );
        }

        $html = $this->render( $design, false, true, false );
        $this->assertStringContainsString( self::REFUSED, $html );
        $this->assertStringContainsString( 'The values of the &lt;Matrix&gt; datatype cannot be encrypted.', $html );
        $this->assertStringContainsString( 'disabled="disabled"', $html );
        $this->assertStringNotContainsString( 'name=', $html, 'nothing is posted' );

        $html = $this->render( $design, false, true, true );
        $this->assertStringContainsString( 'name="ContentAttribute_exp_encrypt_exists[505]"', $html );
        $this->assertStringContainsString( 'checked="checked"', $html );
        $this->assertStringContainsString( self::FINAL_NOTE, $html );
        $this->assertStringNotContainsString( self::REFUSED, $html );

        $this->assertSame( '', $this->render( $design, false, false, false ), 'every other datatype' );
    }
}
