<?php
/**
 * On MongoDB the content fetches read every translation of a version and pick the language in PHP, the way the SQL
 * language filter does on the other databases. Without that, the attributes of a version fetched without a language
 * held every translation (the last one won in the data map: a newsletter edition rendered in its German translation
 * on an English siteaccess), and fetchIDArray took the name row of any language. No database.
 *
 *  ML-01 - Attributes: one per class attribute, in the most prioritized language
 *  ML-02 - Attributes: no prioritized language present, the always-available translation (bit 1 of language_id)
 *  ML-03 - Attributes: the order of the rows is kept
 *  ML-04 - Name rows: the language asked for first, then the prioritized languages, then the initial language
 *  ML-05 - Name rows: none, no row
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZContentObjectMongoLanguagePickTest extends PHPUnit\Framework\TestCase
{
    private static function attr( $classAttributeID, $code, $languageID )
    {
        return array( 'contentclassattribute_id' => $classAttributeID, 'language_code' => $code, 'language_id' => $languageID,
                      'data_text' => $code . '-' . $classAttributeID );
    }

    /** ML-01 */
    public function testAttributesInTheMostPrioritizedLanguage()
    {
        $rows = array( self::attr( 10, 'ger-DE', 4 ), self::attr( 10, 'eng-US', 3 ), self::attr( 11, 'eng-US', 3 ), self::attr( 11, 'ger-DE', 4 ) );
        $picked = eZContentObjectVersion::mongoPickAttributeLanguage( $rows, array( 'eng-GB', 'eng-US', 'ger-DE' ) );
        $this->assertSame( array( 'eng-US-10', 'eng-US-11' ), array_column( $picked, 'data_text' ) );
        $picked = eZContentObjectVersion::mongoPickAttributeLanguage( $rows, array( 'ger-DE', 'eng-US' ) );
        $this->assertSame( array( 'ger-DE-10', 'ger-DE-11' ), array_column( $picked, 'data_text' ) );
    }

    /** ML-02 */
    public function testWithoutAPrioritizedLanguageTheAlwaysAvailableTranslation()
    {
        // eng-US was the initial language, published always available: language_id 2 | 1
        $rows = array( self::attr( 10, 'ger-DE', 4 ), self::attr( 10, 'eng-US', 3 ) );
        $picked = eZContentObjectVersion::mongoPickAttributeLanguage( $rows, array( 'eng-GB' ) );
        $this->assertSame( array( 'eng-US-10' ), array_column( $picked, 'data_text' ) );
        $picked = eZContentObjectVersion::mongoPickAttributeLanguage( array( self::attr( 10, 'ger-DE', 4 ) ), array( 'eng-GB' ) );
        $this->assertSame( array( 'ger-DE-10' ), array_column( $picked, 'data_text' ), 'a single translation is kept' );
    }

    /** ML-03 */
    public function testTheOrderOfTheRowsIsKept()
    {
        $rows = array( self::attr( 12, 'eng-US', 3 ), self::attr( 10, 'eng-US', 3 ), self::attr( 11, 'eng-US', 3 ) );
        $this->assertSame( array( 12, 10, 11 ), array_column( eZContentObjectVersion::mongoPickAttributeLanguage( $rows, array( 'eng-US' ) ), 'contentclassattribute_id' ) );
    }

    /** ML-04 */
    public function testNameRows()
    {
        $rows = array( array( 'name' => 'Titel', 'real_translation' => 'ger-DE' ), array( 'name' => 'Title', 'real_translation' => 'eng-US' ) );
        $this->assertSame( 'Titel', eZContentObject::mongoPickNameRow( $rows, 'ger-DE', 0, array( 'eng-US' ) )['name'], 'the language asked for' );
        $this->assertSame( 'Title', eZContentObject::mongoPickNameRow( $rows, false, 0, array( 'eng-GB', 'eng-US', 'ger-DE' ) )['name'] );
        $this->assertSame( 'Title', eZContentObject::mongoPickNameRow( $rows, false, 0, array( 'fre-FR' ), 'eng-US' )['name'], 'the initial language' );
        $this->assertSame( 'Titel', eZContentObject::mongoPickNameRow( $rows, false, 0, array( 'fre-FR' ), 'nor-NO' )['name'], 'else the first row' );
    }

    /** ML-05 */
    public function testNoNameRows()
    {
        $this->assertNull( eZContentObject::mongoPickNameRow( array(), 'eng-US', 0, array( 'eng-US' ) ) );
    }
}
