<?php
/**
 * The set i18n (doc/eng-us/headless/i18n.md): valid descriptors, coverage only for content/translations and never
 * public, the status of translations (outdated, missing), coverage percentages.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiI18nTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiI18nOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiI18nOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'i18n.' ) === 0; } ) );
    }

    protected static function check( expApiOperationCatalogue $catalogue, $id, $answer )
    {
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'i18n.coverage', 'i18n.languages', 'i18n.status' ), self::ids( $catalogue ) );
        $this->assertContains( 'expApiI18nOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'i18n', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'i18nStatus', $document['paths']['/i18n/status/{contentId}']['get']['operationId'] );
    }

    public function testCoverageIsForTranslatorsAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array( 'i18n.languages', 'i18n.status' ), self::ids( $catalogue->visibleTo( new expApiI18nTestUser( array(), true ), true ) ) );
        $translator = new expApiI18nTestUser( array( 'content/translations' => 'yes' ) );
        $this->assertSame( array( 'i18n.coverage', 'i18n.languages', 'i18n.status' ), self::ids( $catalogue->visibleTo( $translator, false ) ) );
        $this->assertNotContains( 'i18n.coverage', self::ids( $catalogue->visibleTo( $translator, true ) ) );
    }

    public function testStatusMarksOutdatedAndMissingTranslations()
    {
        $status = expApiI18nOperations::statusOf( 57, 'eng-GB', true,
            array( 'ger-DE' => 'Startseite', 'eng-GB' => 'Home', 'fre-FR' => 'Accueil' ),
            array( 'eng-GB' => 2000, 'ger-DE' => 1000, 'fre-FR' => 3000 ),
            array( 'eng-GB', 'ger-DE', 'nor-NO' ) );
        $this->assertSame( array( 'eng-GB', 'fre-FR', 'ger-DE' ), array_column( $status['translations'], 'locale' ), 'main first' );
        $this->assertSame( array( false, false, true ), array_column( $status['translations'], 'outdated' ) );
        $this->assertSame( array( true, false, false ), array_column( $status['translations'], 'main' ) );
        $this->assertSame( array( 'nor-NO' ), $status['missing'] );
        $this->assertSame( gmdate( 'c', 2000 ), $status['translations'][0]['modified'] );
        $this->assertSame( array(), self::check( self::catalogue(), 'i18n.status', $status ) );

        $never = expApiI18nOperations::statusOf( 58, 'eng-GB', false, array( 'eng-GB' => 'A', 'ger-DE' => 'B' ), array( 'eng-GB' => 5 ), array() );
        $this->assertTrue( $never['translations'][1]['outdated'], 'a translation with no known edit is outdated once the main language was edited' );
        $this->assertNull( $never['translations'][1]['modified'] );
    }

    public function testCoveragePercentages()
    {
        $coverage = expApiI18nOperations::coverageOf( 2, 8, array( 'eng-GB' => 8, 'ger-DE' => 3 ) );
        $this->assertSame( array( array( 'locale' => 'eng-GB', 'translated' => 8, 'percent' => 100.0 ),
                                  array( 'locale' => 'ger-DE', 'translated' => 3, 'percent' => 37.5 ) ), $coverage['languages'] );
        $this->assertSame( 0.0, expApiI18nOperations::coverageOf( 2, 0, array( 'eng-GB' => 0 ) )['languages'][0]['percent'] );
        $this->assertSame( array(), self::check( self::catalogue(), 'i18n.coverage', $coverage ) );
    }
}

?>
