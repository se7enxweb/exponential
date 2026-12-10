<?php
/**
 * mbstring's internal encoding is set from the site's internal charset only when mbstring supports that charset:
 *   - eZTextCodec::updateSettings() with a charset mbstring does not know (windows-1250) raises nothing and leaves
 *     the encoding as it is, while the codec still converts through its own code pages
 *   - a charset mbstring knows (iso-8859-1), and a charset known only under the name of eZCharsetInfo (latin9)
 *   - eZTextCodec::mbstringSupportsCharset() and eZTextCodec::mbstringCharsetFor()
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezi18n
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezi18n')]
class eZTextCodecInternalEncodingTest extends PHPUnit\Framework\TestCase
{
    private $savedEncoding;
    private $savedGlobals;

    protected function setUp(): void
    {
        $this->savedEncoding = mb_internal_encoding();
        $this->savedGlobals = array();
        foreach ( $GLOBALS as $key => $value )
        {
            if ( strpos( $key, 'eZTextCodec' ) === 0 )
                $this->savedGlobals[$key] = $value;
        }
    }

    protected function tearDown(): void
    {
        mb_internal_encoding( $this->savedEncoding );
        foreach ( array_keys( $GLOBALS ) as $key )
        {
            if ( strpos( $key, 'eZTextCodec' ) === 0 && !array_key_exists( $key, $this->savedGlobals ) )
                unset( $GLOBALS[$key] );
        }
        foreach ( $this->savedGlobals as $key => $value )
            $GLOBALS[$key] = $value;
    }

    private function settings( $charset )
    {
        return array( 'internal-charset' => $charset, 'http-charset' => '', 'mbstring-extension' => true );
    }

    public function testUnknownCharsetLeavesTheEncoding()
    {
        mb_internal_encoding( 'UTF-8' );
        eZTextCodec::updateSettings( $this->settings( 'windows-1250' ) );

        $this->assertSame( 'UTF-8', mb_internal_encoding() );
        $this->assertSame( 'windows-1250', eZTextCodec::internalCharset() );
        $this->assertSame( 'čř', eZTextCodec::instance( 'windows-1250', 'utf-8' )->convertString( "\xE8\xF8" ) );
        $this->assertSame( "\xE8\xF8", eZTextCodec::instance( 'utf-8', 'windows-1250' )->convertString( 'čř' ) );
    }

    public function testKnownCharsetIsSet()
    {
        mb_internal_encoding( 'UTF-8' );
        eZTextCodec::updateSettings( $this->settings( 'iso-8859-1' ) );

        $this->assertSame( 'ISO-8859-1', mb_internal_encoding() );
    }

    public function testAliasOfTheSystem()
    {
        mb_internal_encoding( 'UTF-8' );
        eZTextCodec::updateSettings( $this->settings( 'latin9' ) );

        $this->assertSame( 'ISO-8859-15', mb_internal_encoding() );
    }

    public function testMissingCharsetSetting()
    {
        mb_internal_encoding( 'UTF-8' );
        eZTextCodec::updateSettings( $this->settings( false ) );

        $this->assertSame( 'UTF-8', mb_internal_encoding() );
    }

    public static function charsetForProvider()
    {
        return array(
            'alias' => array( 'latin9', 'iso-8859-15' ),
            'uhc' => array( 'uhc', 'uhc' ),
            'gbk' => array( 'gbk', 'gbk' ),
            'windows-1250' => array( 'windows-1250', false ),
            'empty' => array( '', false ),
            'false' => array( false, false ),
        );
    }

    /**
     * @dataProvider charsetForProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('charsetForProvider')]
    public function testCharsetFor( $charset, $expected )
    {
        $this->assertSame( $expected, eZTextCodec::mbstringCharsetFor( $charset ) );
    }

    public static function supportProvider()
    {
        return array(
            'utf-8' => array( 'utf-8', true ),
            'UTF8' => array( 'UTF8', true ),
            'gbk' => array( 'gbk', true ),
            'windows-1252' => array( 'windows-1252', true ),
            'windows-1250' => array( 'windows-1250', false ),
            'latin9' => array( 'latin9', false ),
            'empty' => array( '', false ),
            'false' => array( false, false ),
            'null' => array( null, false ),
        );
    }

    /**
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testSupportCheck( $charset, $expected )
    {
        $this->assertSame( $expected, eZTextCodec::mbstringSupportsCharset( $charset ) );
    }

    public function testSupportCheckRaisesNothingForBase64()
    {
        $messages = array();
        set_error_handler( function ( $no, $message ) use ( &$messages ) {
            // a handler that honours the @ operator, as the kernel's does
            if ( error_reporting() & $no )
                $messages[] = $message;
            return true;
        } );
        try
        {
            $result = eZTextCodec::mbstringSupportsCharset( 'base64' );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertTrue( $result );
        $this->assertSame( array(), $messages );
    }
}
