<?php
/**
 * File containing the expObjectStateEventsTest class.
 *
 * The page of a state group tells the listeners which states were removed and that the order changed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/fixtures/own_cache_directory.php';
require_once __DIR__ . '/fixtures/language_test_database.php';

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expObjectStateEventsTest extends PHPUnit\Framework\TestCase
{
    use expContentLanguageOwnCacheDirectory;

    /** @var array the events, in order: array( name, id ) */
    private $events = array();
    private $listeners = array();
    private $group;
    private $ids = array();

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        if ( expLanguageTestDatabase::missing() !== null )
            $this->markTestSkipped( expLanguageTestDatabase::missing() );
        $this->useOwnCacheDirectory();
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        $db = expLanguageTestDatabase::create( 'expLanguageTestDriver' );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDB::setInstance( $db );
        $db->query( "INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( 2, 'eng-US', 'English', 0 )" );
        eZContentLanguage::expireCache();
        $languages = eZContentLanguage::fetchList();
        $language = reset( $languages );
        $this->group = new eZContentObjectStateGroup( array( 'identifier' => 'events', 'default_language_id' => $language->attribute( 'id' ) ) );
        self::giveName( $this->group, $language, 'Events' );
        $this->group->store();
        foreach ( array( 'first', 'second', 'third' ) as $identifier )
        {
            $state = $this->group->newState( $identifier );
            $state->setAttribute( 'default_language_id', $language->attribute( 'id' ) );
            self::giveName( $state, $language, $identifier );
            $state->store();
            $this->ids[$identifier] = (int)$state->attribute( 'id' );
        }
        foreach ( array( 'content/state/cache', 'content/state/group/cache' ) as $name )
            $this->listeners[$name] = ezpEvent::getInstance()->attach( $name, function ( $id ) use ( $name ) {
                $this->events[] = array( $name, (int)$id, $this->storedOrder() );
            } );
    }

    protected function tearDown(): void
    {
        foreach ( $this->listeners as $name => $id )
            ezpEvent::getInstance()->detach( $name, $id );
        $_POST = array();
        $this->removeOwnCacheDirectory();
    }

    private static function giveName( $item, eZContentLanguage $language, $name )
    {
        $translation = $item->translationByLocale( $language->attribute( 'locale' ) );
        $translation->setAttribute( 'name', $name );
        $translation->setAttribute( 'description', '' );
    }

    /** The identifiers of the states as the database has them: what a listener reads */
    private function storedOrder()
    {
        return array_column( eZDB::instance()->arrayQuery(
            'SELECT identifier FROM ezcobj_state WHERE group_id=' . (int)$this->group->attribute( 'id' ) . ' ORDER BY priority' ), 'identifier' );
    }

    private function post( array $variables )
    {
        $_POST = $variables;
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $module = eZModule::exists( 'state' );
        $module->run( 'group', array( 'events' ) );
    }

    public function testRemovedStates()
    {
        $groupID = (int)$this->group->attribute( 'id' );
        $this->post( array( 'RemoveButton' => '1', 'ConfirmRemove' => '1',
                            'RemoveIDList' => array( (string)$this->ids['first'], (string)$this->ids['third'], '999999' ) ) );
        // the listener sees the new state of the database, and a foreign id is not named
        $this->assertSame( array( array( 'content/state/cache', $this->ids['first'], array( 'second' ) ),
                                  array( 'content/state/cache', $this->ids['third'], array( 'second' ) ),
                                  array( 'content/state/group/cache', $groupID, array( 'second' ) ) ), $this->events );
    }

    public function testNothingIsSentBeforeTheRemovalIsConfirmed()
    {
        $this->post( array( 'RemoveButton' => '1', 'RemoveIDList' => array( (string)$this->ids['first'] ) ) );
        $this->assertSame( array(), $this->events );
        $this->assertSame( array( 'first', 'second', 'third' ), $this->storedOrder() );
    }

    public function testNewOrder()
    {
        $this->post( array( 'UpdateOrderButton' => '1',
                            'Order' => array( $this->ids['first'] => '3', $this->ids['second'] => '1', $this->ids['third'] => '2' ) ) );
        $this->assertSame( array( array( 'content/state/group/cache', (int)$this->group->attribute( 'id' ), array( 'second', 'third', 'first' ) ) ), $this->events );
    }

    public function testAnOrderThatWasNotSavedSendsNothing()
    {
        $this->post( array( 'UpdateOrderButton' => '1', 'Order' => array( $this->ids['first'] => '1' ) ) );
        $this->assertSame( array(), $this->events );
    }
}
