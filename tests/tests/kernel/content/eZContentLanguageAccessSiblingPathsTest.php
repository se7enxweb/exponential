<?php
/**
 * File containing the eZContentLanguageAccessSiblingPathsTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * The paths next to the translation view, the edit view and the upload that act on a language check that language
 * (checked on the files alone; the behaviour of the kernel checks themselves is covered by the database tests
 * eZContentObjectTranslationAccessTest, eZContentTranslationLanguageAccessTest, eZContentEditLanguageAccessTest and
 * eZContentUploadLanguageAccessTest):
 *
 *  LS-01 - eZContentObjectVersion::checkAccess() maps a locale that is no content language to 0, as
 *          eZContentObject::checkAccess() does, so it matches no Language limitation
 *  LS-02 - content/multiedit asks edit access in the language the draft is opened in, before opening it
 *  LS-03 - REST: removing a translation asks canRemoveTranslation(), making a language the main one asks the
 *          translation view's initialLanguageCheck(), and a translation draft (translate with copy_from_language,
 *          copyLanguage) asks edit access in its language before createNewVersionIn()
 *  LS-04 - an upload refuses a locale that is no content language before any version is made
 */
class eZContentLanguageAccessSiblingPathsTest extends PHPUnit\Framework\TestCase
{
    private static function read( $path )
    {
        $file = dirname( __DIR__, 4 ) . '/' . $path;
        if ( !is_file( $file ) )
        {
            self::markTestSkipped( "$path is not in this checkout" );
        }
        return file_get_contents( $file );
    }

    private static function body( $source, $function )
    {
        $start = strpos( $source, 'function ' . $function . '(' );
        self::assertNotFalse( $start, "function $function not found" );
        $next = strpos( $source, "\n    public static function ", $start + 1 );
        $next2 = strpos( $source, "\n    function ", $start + 1 );
        $ends = array_filter( array( $next, $next2 ), function ( $p ) { return $p !== false; } );
        return substr( $source, $start, $ends ? min( $ends ) - $start : strlen( $source ) - $start );
    }

    public function testVersionCheckAccessUnknownLocaleMatchesNoLanguage()
    {
        $body = self::body( self::read( 'kernel/classes/ezcontentobjectversion.php' ), 'checkAccess' );
        $this->assertMatchesRegularExpression(
            '/\$language = eZContentLanguage::idByLocale\( \$language \);\s*(?:\/\/[^\n]*\n\s*)*if \( \$language === false \)\s*\{\s*\$language = 0;/',
            $body );
    }

    public function testMultieditChecksTheDraftLanguage()
    {
        $body = self::body( self::read( 'kernel/content/multiedit_functions.php' ), 'openDrafts' );
        $language = strpos( $body, '$editLanguage = ' );
        $check = strpos( $body, '$object->editAccess( null, $editLanguage )' );
        $draft = strpos( $body, 'createNewVersionIn( $editLanguage' );
        $this->assertNotFalse( $language );
        $this->assertNotFalse( $check, 'edit access in the edit language' );
        $this->assertNotFalse( $draft );
        $this->assertTrue( $language < $check && $check < $draft, 'language, then check, then draft' );
        $this->assertStringNotContainsString( '$object->editAccess()', $body );
    }

    public function testRestTranslationServicesCheckTheLanguage()
    {
        $source = self::read( 'extension/expservices/classes/content/exptranslationservices.php' );

        $remove = self::body( $source, 'remove' );
        $check = strpos( $remove, '$o->canRemoveTranslation( $langId )' );
        $this->assertNotFalse( $check );
        $this->assertLessThan( strpos( $remove, "self::operation( 'removetranslation'" ), $check );

        $translate = self::body( $source, 'translate' );
        $check = strpos( $translate, '$o->editAccess( null, $lang )' );
        $this->assertNotFalse( $check );
        $this->assertLessThan( strpos( $translate, 'createNewVersionIn( $lang' ), $check );

        $copy = self::body( $source, 'copyLanguage' );
        $check = strpos( $copy, '$o->editAccess( null, $to )' );
        $this->assertNotFalse( $check );
        $this->assertLessThan( strpos( $copy, 'createNewVersionIn( $to' ), $check );

        $initial = self::body( self::read( 'extension/expservices/classes/content/expobjectservices.php' ), 'setInitialLanguage' );
        $check = strpos( $initial, 'Translation::initialLanguageCheck( $o, $langId )' );
        $this->assertNotFalse( $check );
        $this->assertLessThan( strpos( $initial, "self::operation( 'updateinitiallanguage'" ), $check );
    }

    public function testUploadRefusesAnUnknownLocale()
    {
        $source = self::read( 'kernel/classes/ezcontentupload.php' );
        $this->assertStringContainsString(
            'return eZContentLanguage::fetchByLocale( $localeCode ) instanceof eZContentLanguage ? $localeCode : false;',
            self::body( $source, 'uploadLanguage' ) );
        $this->assertSame( 2, substr_count( $source, 'if ( $localeCode === false && !is_object( $existingNode ) )' ), 'new object, local and HTTP upload' );
        $this->assertSame( 2, substr_count( $source, 'if ( $localeCode === false || $existingNode->canEdit( ) != \'1\'' ), 'existing node, local and HTTP upload' );
    }
}
