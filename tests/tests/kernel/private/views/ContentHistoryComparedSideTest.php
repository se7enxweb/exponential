<?php
/**
 * File containing the ContentHistoryComparedSideTest class.
 *
 * Which language each side of a version comparison reads, without the database:
 * \Exponential\View\Kernel\Content\History::comparedSide() and compareLayout().
 *
 * @copyright Copyright (C) CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Content\History;

class ContentHistoryComparedSideTest extends ezpTestCase
{
    private function version( $initial, array $translations = array() )
    {
        return new ContentHistoryComparedSideVersionStub( $initial, $translations );
    }

    public function testSideWithTheLanguageIsOk()
    {
        $version = $this->version( 'ger-DE', array( 'ger-DE', 'fre-FR' ) );
        $side = History::comparedSide( $version, 'fre-FR', array( 'ger-DE', 'fre-FR' ) );
        $this->assertSame( array( 'ok' => true, 'locale' => 'fre-FR', 'reason' => '' ), $side );
    }

    public function testVersionWithoutTheLanguageIsMissing()
    {
        $version = $this->version( 'ger-DE', array( 'ger-DE' ) );
        $side = History::comparedSide( $version, 'fre-FR', array( 'ger-DE', 'fre-FR' ) );
        $this->assertFalse( $side['ok'] );
        $this->assertSame( 'fre-FR', $side['locale'] );
        $this->assertSame( 'language-missing', $side['reason'] );
    }

    public function testLocaleOutsideTheObjectIsMissing()
    {
        $version = $this->version( 'ger-DE', array( 'ger-DE', 'xx-XX' ) );
        foreach ( array( 'xx-XX', '', 'ger-DE ' ) as $locale )
        {
            $side = History::comparedSide( $version, $locale, array( 'ger-DE', 'fre-FR' ) );
            $this->assertFalse( $side['ok'], var_export( $locale, true ) );
            $this->assertSame( 'language-missing', $side['reason'], var_export( $locale, true ) );
        }
    }

    public function testUnreadableLanguageIsDenied()
    {
        $version = $this->version( 'ger-DE', array( 'ger-DE', 'fre-FR' ) );
        $asked = array();
        $mayRead = function ( $locale ) use ( &$asked )
        {
            $asked[] = $locale;
            return $locale !== 'fre-FR';
        };
        $objectLocales = array( 'ger-DE', 'fre-FR' );

        $denied = History::comparedSide( $version, 'fre-FR', $objectLocales, $mayRead );
        $this->assertFalse( $denied['ok'] );
        $this->assertSame( 'language-denied', $denied['reason'] );

        $allowed = History::comparedSide( $version, 'ger-DE', $objectLocales, $mayRead );
        $this->assertTrue( $allowed['ok'] );

        // a language the version lacks is reported as missing, the read check is not asked for it
        $asked = array();
        $missing = History::comparedSide( $this->version( 'ger-DE' ), 'fre-FR', $objectLocales, $mayRead );
        $this->assertSame( 'language-missing', $missing['reason'] );
        $this->assertSame( array(), $asked );
    }

    public function testNullMayReadAllows()
    {
        $version = $this->version( 'ger-DE', array( 'fre-FR' ) );
        $side = History::comparedSide( $version, 'fre-FR', array( 'ger-DE', 'fre-FR' ), null );
        $this->assertTrue( $side['ok'] );
    }

    public function testLayoutEqualLocalesIsInline()
    {
        $this->assertSame( 'inline', History::compareLayout( 'ger-DE', 'ger-DE' ) );
        $this->assertSame( 'inline', History::compareLayout( false, false ) );
    }

    public function testLayoutDifferentLocalesIsLanguages()
    {
        $this->assertSame( 'languages', History::compareLayout( 'ger-DE', 'fre-FR' ) );
    }

    public function testBareLanguageKeepsTheFallbackRule()
    {
        $this->assertSame( array( 'fre-FR', 'fre-FR', false ), History::sideLocales( '', '', 'fre-FR' ) );
        $this->assertSame( array( 'fre-FR', 'fre-FR', false ), History::sideLocales( null, null, 'fre-FR' ) );
    }

    public function testOneSideGivenTheOtherFromLanguage()
    {
        $this->assertSame( array( 'ger-DE', 'fre-FR', true ), History::sideLocales( 'ger-DE', '', 'fre-FR' ) );
        $this->assertSame( array( 'fre-FR', 'ger-DE', true ), History::sideLocales( '', 'ger-DE', 'fre-FR' ) );
    }

    public function testOneSideGivenWithoutLanguageLeavesTheOtherFalse()
    {
        $this->assertSame( array( 'ger-DE', false, true ), History::sideLocales( 'ger-DE', null, null ) );
    }

    public function testBothSidesGivenIgnoreLanguage()
    {
        $this->assertSame( array( 'ger-DE', 'fre-FR', true ), History::sideLocales( 'ger-DE', 'fre-FR', 'eng-GB' ) );
    }

    public function testNothingGivenIsFalse()
    {
        $this->assertSame( array( false, false, false ), History::sideLocales( '', '', '' ) );
        $this->assertSame( array( false, false, false ), History::sideLocales( null, null, null ) );
    }

    public function testNonStringsCountAsNotGiven()
    {
        $this->assertSame( array( false, false, false ), History::sideLocales( array( 'ger-DE' ), 5, array() ) );
        $this->assertSame( array( 'fre-FR', 'fre-FR', false ), History::sideLocales( array( 'x' ), 7, 'fre-FR' ) );
        $this->assertSame( array( 'ger-DE', false, true ), History::sideLocales( 'ger-DE', array( 'x' ), 5 ) );
    }

    public function testIdenticalTextIsMarked()
    {
        $marks = History::languageMarks( new ContentHistoryMarkAttributeStub( 'Hello' ), new ContentHistoryMarkAttributeStub( 'Hello' ), true, 'ezstring' );
        $this->assertSame( array( 'identical' => true, 'translatable' => true ), $marks );
    }

    public function testDifferentTextIsNotMarked()
    {
        $marks = History::languageMarks( new ContentHistoryMarkAttributeStub( 'Hello' ), new ContentHistoryMarkAttributeStub( 'Bonjour' ), true, 'ezstring' );
        $this->assertSame( array( 'identical' => false, 'translatable' => true ), $marks );
    }

    public function testDatatypeOutsideTheListHasNoMark()
    {
        $marks = History::languageMarks( new ContentHistoryMarkAttributeStub( 'a.png' ), new ContentHistoryMarkAttributeStub( 'a.png' ), true, 'ezimage' );
        $this->assertNull( $marks['identical'] );
        $this->assertTrue( $marks['translatable'] );
    }

    public function testUnsupportedToStringHasNoMark()
    {
        $marks = History::languageMarks( new ContentHistoryMarkAttributeStub( false ), new ContentHistoryMarkAttributeStub( false ), true, 'ezstring' );
        $this->assertNull( $marks['identical'] );
    }

    public function testNotTranslatableIsSharedAndNeverIdentical()
    {
        $marks = History::languageMarks( new ContentHistoryMarkAttributeStub( 'Same' ), new ContentHistoryMarkAttributeStub( 'Same' ), false, 'ezstring' );
        $this->assertSame( array( 'identical' => null, 'translatable' => false ), $marks );
    }

    public function testFieldMissingOnOneSide()
    {
        $present = new ContentHistoryMarkAttributeStub( 'Hello' );
        $this->assertNull( History::languageMarks( $present, null, true, 'ezstring' )['identical'] );
        $this->assertNull( History::languageMarks( null, $present, true, 'ezstring' )['identical'] );
    }
}

/** An attribute whose toString() gives a fixed value. */
class ContentHistoryMarkAttributeStub
{
    private $value;

    public function __construct( $value )
    {
        $this->value = $value;
    }

    public function toString()
    {
        return $this->value;
    }
}

/** A version that knows its initial language and its translations. */
class ContentHistoryComparedSideVersionStub
{
    private $initial;
    private $translations;

    public function __construct( $initial, array $translations )
    {
        $this->initial = $initial;
        $this->translations = $translations;
    }

    public function initialLanguageCode()
    {
        return $this->initial;
    }

    public function translations( $asObjects = true )
    {
        return $this->translations;
    }
}
