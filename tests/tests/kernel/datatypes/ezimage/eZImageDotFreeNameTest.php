<?php
/**
 * Stored image file names have no dot in their base name. No database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** An alias handler whose alternative text is the name under test */
class eZImageDotFreeNameTestHandler extends eZImageAliasHandler
{
    /** @var string */
    public $name = '';

    public function __construct()
    {
        $this->ContentObjectAttributeData = array( 'id' => 0, 'contentobject_id' => 0, 'version' => 0 );
    }

    function attribute( $name )
    {
        return $name === 'alternative_text' ? $this->name : null;
    }
}

class eZImageDotFreeNameTest extends PHPUnit\Framework\TestCase
{
    private function stored( $name )
    {
        $handler = new eZImageDotFreeNameTestHandler();
        $handler->name = $name;
        return $handler->imageName( array( 'language_code' => 'eng-GB' ), false );
    }

    public function testObjectNameWithAScriptExtension()
    {
        $this->assertSame( 'shell-php1', $this->stored( 'shell.php' ) );
        $this->assertStringNotContainsString( '.', $this->stored( 'a.php.jpg' ) );
    }

    public function testObjectNameWithoutDotsIsUnchanged()
    {
        $this->assertSame(
            ( new eZImageDotFreeNameTestHandler() )->normalizeImageName( 'Summer Party' ) . '1',
            $this->stored( 'Summer Party' )
        );
    }

    public function testObjectNameMadeOfDotsOnlyTakesTheDefaultName()
    {
        $name = $this->stored( '...' );
        $this->assertStringNotContainsString( '.', $name );
        $this->assertMatchesRegularExpression( '/^[^.]+1$/', $name );
        $this->assertNotSame( '1', $name );
    }

    public function testRunsOfDotsAndHyphensBecomeOneHyphen()
    {
        $this->assertSame( 'a-b-c1', $this->stored( 'a..b-.-c' ) );
        $method = new ReflectionMethod( 'eZImageAliasHandler', 'dotFreeImageName' );
        $this->assertSame( 'a-b-c', $method->invoke( new eZImageDotFreeNameTestHandler(), 'a..b-.-c' ) );
    }

    public function testHelperFallsBackToTheDefaultNameWhenNothingIsLeft()
    {
        $method = new ReflectionMethod( 'eZImageAliasHandler', 'dotFreeImageName' );
        $handler = new eZImageDotFreeNameTestHandler();
        $default = $handler->normalizeImageName( ezpI18n::tr( 'kernel/classes/datatypes', 'image', 'Default image name' ) );
        $expected = trim( preg_replace( '/-*\.[.-]*/', '-', $default ), '-' );
        if ( $expected === '' )
            $expected = 'image';
        foreach ( array( '.', '...', '-.-', '.-.' ) as $input )
        {
            $result = $method->invoke( $handler, $input );
            $this->assertSame( $expected, $result );
            $this->assertStringNotContainsString( '.', $result );
        }
        $this->assertSame( 'shell-php', $method->invoke( $handler, 'shell.php' ) );
    }
}
