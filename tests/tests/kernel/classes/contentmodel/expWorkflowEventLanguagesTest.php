<?php
/**
 * The languages an approval or multiplexer event is limited to, stored and read again, in the database of
 * fixtures/language_test_database.php: SQLite in memory, or MySQL, PostgreSQL, Oracle or MongoDB with
 * EXP_LANGUAGE_TEST_DSN.
 *
 *  WL-01  every language that has a place can be chosen, stored and read again, also from bit 31 on, where the 32 bits of
 *         data_int2 end; the classes of a multiplexer stay
 *  WL-02  the event applies to versions in its languages, and to no other
 *  WL-03  an event stored as 2147483647 is listed by exp:language:purge-leftovers and never changed, also when no language
 *         was removed; a language with a code goes on holding an event whose other language was removed
 *  WL-04  the form of an event with the languages every site has is read without the list of languages, so without a
 *         database; the others need it for their code
 *  WL-05  a language that was removed while the form was open is left out; if it was the only one, nothing is saved and it is
 *         named: the event would apply to all languages, or to those whose bits its id has
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentmodel/expWorkflowEventLanguagesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/fixtures/own_cache_directory.php';
require_once __DIR__ . '/fixtures/language_test_database.php';

class expWorkflowEventLanguagesTestDB extends expLanguageTestDriver
{
    use expLanguageTestLog;
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expWorkflowEventLanguagesTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    const LANGUAGES = array( 2 => 'eng-US', 4 => 'ger-DE', 1073741824 => 'fre-FR', 2147483648 => 'por-PT', 1099511627776 => 'ita-IT', 4611686018427387904 => 'pol-PL' );

    private $db;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        $this->db = expLanguageTestDatabase::create( 'expWorkflowEventLanguagesTestDB' );
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $this->db );
        foreach ( self::LANGUAGES as $id => $code )
            $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( $id, '$code', 'Name of $code', 0 )" );
        eZContentLanguage::expireCache();
    }

    protected function tearDown(): void
    {
        $this->removeOwnCacheDirectory();
    }

    private function event( $id, $type, array $values = array() )
    {
        return new eZWorkflowEvent( $values + array( 'id' => $id, 'version' => 0, 'workflow_id' => 3, 'workflow_type_string' => $type, 'description' => '', 'placement' => 1,
                                                     'data_int1' => 0, 'data_int2' => 0, 'data_int3' => 0, 'data_int4' => 0,
                                                     'data_text1' => '', 'data_text2' => '', 'data_text3' => '', 'data_text4' => '', 'data_text5' => '' ) );
    }

    /** Sends the form with these languages, stores the event and reads it again */
    private function stored( $type, eZWorkflowEvent $event, array $languages )
    {
        $name = substr( $event->attribute( 'workflow_type_string' ), 6 );
        $_POST = array( 'StoreButton' => 'OK', "WorkflowEvent_event_{$name}_languages_" . $event->attribute( 'id' ) => array_map( 'strval', $languages ) );
        $type->fetchHTTPInput( eZHTTPTool::instance(), 'WorkflowEvent', $event );
        $event->store();
        $again = eZPersistentObject::fetchObject( eZWorkflowEvent::definition(), null, array( 'id' => (int)$event->attribute( 'id' ), 'version' => 0 ) );
        $this->assertInstanceOf( 'eZWorkflowEvent', $again );
        return $again;
    }

    public static function types()
    {
        return array( 'approval' => array( 'eZApproveType', 'event_ezapprove', '' ), 'multiplexer' => array( 'eZMultiplexerType', 'event_ezmultiplexer', '12,90' ) );
    }

    /** WL-04 */
    public function testOnlyLanguagesWithACodeNeedTheList()
    {
        unset( $GLOBALS['eZContentLanguageList'] );
        $this->assertSame( array( 1073741830, array() ), expWorkflowEventLanguages::split( array( '2', '4', '1073741824' ) ) );
        $this->assertArrayNotHasKey( 'eZContentLanguageList', $GLOBALS );
        $this->assertSame( array( 2, array( 'por-PT' ) ), expWorkflowEventLanguages::split( array( '2', '2147483648' ) ) );
        $this->assertArrayHasKey( 'eZContentLanguageList', $GLOBALS );
    }

    /** WL-05 */
    public function testARemovedLanguageOfTheFormIsNotSaved()
    {
        // without a bit, beyond bit 30, and what a form should never send
        foreach ( array( '1000000005', '8589934592', '3', '0', '-6', 'jpn-JP' ) as $removed )
        {
            $this->assertSame( array( 2, array() ), expWorkflowEventLanguages::split( array( '2', $removed ) ), $removed );
            $this->assertSame( array( 0, array( 'por-PT' ) ), expWorkflowEventLanguages::split( array( $removed, '2147483648' ) ), $removed );
            try
            {
                expWorkflowEventLanguages::split( array( $removed ) );
                $this->fail( "$removed was taken" );
            }
            catch ( RuntimeException $e )
            {
                $this->assertStringContainsString( " $removed ", $e->getMessage() );
            }
        }
        $this->assertSame( array( 0, array() ), expWorkflowEventLanguages::split( array() ), 'all languages' );
    }

    /** WL-05 the stored event stays as it is */
    #[\PHPUnit\Framework\Attributes\DataProvider('types')]
    public function testAnEventIsNotChangedForARemovedLanguage( $class, $name, $classes )
    {
        $event = $this->stored( new $class(), $this->event( 9, $name, array( 'data_text5' => $classes ) ), array( 4, 2147483648 ) );
        $before = array( $event->attribute( 'data_int2' ), $event->attribute( 'data_text5' ) );
        try
        {
            $this->stored( new $class(), $event, array( 1000000005 ) );
            $this->fail( 'it was stored' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( '1000000005', $e->getMessage() );
        }
        $this->assertSame( $before, array( $event->attribute( 'data_int2' ), $event->attribute( 'data_text5' ) ) );
    }

    /** WL-01, WL-02 */
    #[\PHPUnit\Framework\Attributes\DataProvider('types')]
    public function testEveryLanguageCanBeChosen( $class, $name, $classes )
    {
        $type = new $class();
        $all = array_keys( self::LANGUAGES );
        $choices = array_merge( array_map( function ( $id ) { return array( $id ); }, $all ), array( array( 2, 2147483648 ), array( 4, 1099511627776, 4611686018427387904 ), $all, array( 2 ) ) );
        $event = $this->event( 7, $name, array( 'data_text5' => $classes ) );
        foreach ( $choices as $chosen )
        {
            $what = implode( ' ', array_intersect_key( self::LANGUAGES, array_flip( $chosen ) ) );
            $event = $this->stored( $type, $event, $chosen );
            $read = array_keys( $type->attributeDecoder( $event, 'language_list' ) );
            sort( $read );
            $this->assertSame( $chosen, $read, $what );
            $this->assertLessThan( 2147483648, (int)$event->attribute( 'data_int2' ), $what );
            if ( $classes !== '' )
                $this->assertSame( array( '12', '90' ), $type->attributeDecoder( $event, 'selected_classes' ), $what );
            foreach ( $all as $id )
            {
                $version = new eZContentObjectVersion( array( 'initial_language_id' => $id ) );
                $this->assertSame( in_array( $id, $chosen, true ),
                                   expWorkflowEventLanguages::match( $event->attribute( 'data_int2' ), expWorkflowEventLanguages::codes( $event->attribute( 'data_text5' ) ), $version ),
                                   "limited to $what, a version in " . self::LANGUAGES[$id] );
            }
        }
        $event = $this->stored( $type, $event, array( -1 ) );
        $this->assertSame( array(), $type->attributeDecoder( $event, 'language_list' ), 'all languages' );
        $this->assertSame( $classes, (string)$event->attribute( 'data_text5' ) );
        $this->assertTrue( expWorkflowEventLanguages::match( 0, array(), new eZContentObjectVersion( array( 'initial_language_id' => 2147483648 ) ) ) );
    }

    /** WL-01 a language with a code that was removed: the event does not turn into one for all languages */
    public function testARemovedLanguageWithACodeStaysInTheEvent()
    {
        $this->assertSame( array( 'jpn-JP' => 'jpn-JP' ), expWorkflowEventLanguages::names( 0, array( 'jpn-JP' ) ) );
        $this->assertFalse( expWorkflowEventLanguages::match( 0, array( 'jpn-JP' ), new eZContentObjectVersion( array( 'initial_language_id' => 2 ) ) ) );
        $this->assertSame( '12,90', expWorkflowEventLanguages::withoutCodes( '12,90,jpn-JP' ) );
    }

    /** WL-03 */
    public function testAnEventThatLostItsLanguagesIsListedAndNotChanged()
    {
        $this->event( 1, 'event_ezapprove', array( 'data_int2' => 2147483647 ) )->store();
        $this->event( 1, 'event_ezapprove', array( 'version' => 1, 'data_int2' => 2147483647 ) )->store();
        $this->event( 2, 'event_ezapprove', array( 'data_int2' => 2 ) )->store();
        $this->event( 3, 'event_ezwaituntildate', array( 'data_int2' => 2147483647 ) )->store();
        $lost = 'workflow event 1 of workflow 3 has lost the languages chosen for it, its column could not store them';

        // every language up to bit 30 is there: nothing is left of a removed one
        for ( $bit = 8; $bit < 1073741824; $bit *= 2 )
            $this->db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( $bit, 'x$bit', 'x', 0 )" );
        eZContentLanguage::expireCache();
        foreach ( array( false, true ) as $apply )
        {
            $report = expContentLanguageLeftovers::purge( $apply, $this->db );
            $this->assertNull( $report['error'] );
            $this->assertSame( array( array(), array(), array( $lost ) ), array( $report['leftovers'], $report['changes'], $report['kept'] ) );
        }
        $lines = Exponential\Command\Kernel\Explanguagepurgeleftovers::lines( $report, false );
        $this->assertSame( 'No removed content language left anything behind.', $lines[0] );
        $this->assertContains( "WARN stays: $lost; choose its languages in the workflow (without one it applies to every language), then run the command again", $lines );

        // German is removed: an event for German and Portuguese is one for Portuguese then, the lost one stays
        $this->event( 4, 'event_ezapprove', array( 'data_int2' => 4, 'data_text5' => 'por-PT' ) )->store();
        $this->db->query( 'DELETE FROM ezcontent_language WHERE id = 4' );
        eZContentLanguage::expireCache();
        $report = expContentLanguageLeftovers::purge( true, $this->db );
        $this->assertNull( $report['error'] );
        $this->assertSame( array( $lost ), $report['kept'] );
        $values = array();
        foreach ( $this->db->arrayQuery( 'SELECT id, version, data_int2, data_text5 FROM ezworkflow_event ORDER BY id, version' ) as $row )
            $values[] = (int)$row['id'] . '.' . (int)$row['version'] . '=' . (int)$row['data_int2'] . ( (string)$row['data_text5'] === '' ? '' : ' ' . $row['data_text5'] );
        $this->assertSame( array( '1.0=2147483647', '1.1=2147483647', '2.0=2', '3.0=2147483647', '4.0=0 por-PT' ), $values );
    }
}
