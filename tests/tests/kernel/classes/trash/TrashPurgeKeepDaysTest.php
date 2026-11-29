<?php
/**
 * content.ini [TrashSettings] KeepItemsForDays: how long the cronjob trashpurge keeps items in the trash.
 *
 *  - Missing, empty or 0: the cronjob purges the whole trash, as before.
 *  - A whole number of days: only what has been in the trash that long is purged.
 *  - Anything else ("90 days", -1, 1.5, more than 36500 days): nothing is purged and an error is reported, so a
 *    typo cannot empty the trash.
 *  - eZScriptTrashPurge (also bin/php/trashpurge.php --trashed-days) refuses an age whose date overflows into the
 *    future, which matched every item.
 *
 * No database: the purge itself is replaced by a recording stand-in.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** The cronjob part with the purge recorded instead of run */
class expTestTrashpurgeKeepDays extends \Exponential\Cronjob\Kernel\Trashpurge
{
    /** @var array the $keepDays of each purge */
    public static $purges = array();

    /** @var string[] the errors reported */
    public static $errors = array();

    protected function purge( $keepDays )
    {
        self::$purges[] = $keepDays;
        return true;
    }

    protected function reportError( $message )
    {
        self::$errors[] = $message;
    }
}

class TrashPurgeKeepDaysTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expTestTrashpurgeKeepDays::$purges = array();
        expTestTrashpurgeKeepDays::$errors = array();
    }

    /** @var string|null an override directory of this test, with a content.ini.append.php */
    private $overrideDir = null;

    protected function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        if ( $this->overrideDir !== null )
        {
            eZINI::instance()->removeOverrideDir( 'trashpurgekeepdaystest', 'override' );
            @unlink( $this->overrideDir . '/content.ini.append.php' );
            @rmdir( $this->overrideDir );
            $this->overrideDir = null;
        }
    }

    /**
     * Runs the cronjob part with KeepItemsForDays set to $value in an override directory of its own (a file the
     * INI cache has never seen, as when an administrator adds the setting) and returns the $keepDays its purge got.
     *
     * @param string $value
     * @return array
     */
    private function runWith( $value )
    {
        // the shared instance is read before the file exists, as a server that has been running a while has it
        eZINI::instance( 'content.ini' );
        $this->overrideDir = sys_get_temp_dir() . '/trashpurgekeepdays-' . getmypid() . '-' . mt_rand();
        mkdir( $this->overrideDir );
        file_put_contents( $this->overrideDir . '/content.ini.append.php',
                           "<?php /* #?ini charset=\"utf-8\"?\n[TrashSettings]\nKeepItemsForDays=$value\n*/ ?>\n" );
        eZINI::instance()->appendOverrideDir( $this->overrideDir, true, 'trashpurgekeepdaystest', 'override' );
        $part = new expTestTrashpurgeKeepDays();
        $part->run( array() );
        return expTestTrashpurgeKeepDays::$purges;
    }

    public function testKeepDaysReadsTheSetting()
    {
        $ini = eZINI::instance( 'content.ini' );
        foreach ( array( '90' => 90, ' 30 ' => 30, '1' => 1, '0036500' => 36500, '' => null, '0' => null, '000' => null,
                         '90 days' => false, '-1' => false, '1.5' => false, 'abc' => false, '36501' => false,
                         '10000000000000' => false, '99999999999999999999' => false ) as $value => $expected )
        {
            ezpINIHelper::setINISetting( 'content.ini', 'TrashSettings', 'KeepItemsForDays', (string)$value );
            $this->assertSame( $expected, expTestTrashpurgeKeepDays::keepDays( $ini ), var_export( (string)$value, true ) );
        }
        ezpINIHelper::setINISetting( 'content.ini', 'TrashSettings', 'KeepItemsForDays', array( '90' ) );
        $this->assertFalse( expTestTrashpurgeKeepDays::keepDays( $ini ), 'an array' );
    }

    public function testTheShippedSettingKeepsTheOldBehaviour()
    {
        // settings/content.ini alone, whatever the overrides of this installation say (direct access: no
        // settings/override, no siteaccess)
        $shipped = new eZINI( 'content.ini', 'settings', null, false, null, true );
        $this->assertNull( expTestTrashpurgeKeepDays::keepDays( $shipped ) );
    }

    public function testAMissingSettingKeepsTheOldBehaviour()
    {
        // a content.ini without the setting (an installation's own copy from before 6.0.15); an instance of its own,
        // so the shared one is left as it is
        $ini = new eZINI( 'content.ini', 'settings', null, false, null, true );
        $ini->removeSetting( 'TrashSettings', 'KeepItemsForDays' );
        $this->assertFalse( $ini->hasVariable( 'TrashSettings', 'KeepItemsForDays' ) );
        $this->assertNull( expTestTrashpurgeKeepDays::keepDays( $ini ) );
    }

    public function testTheCronjobPurgesWhatIsOldEnough()
    {
        $this->assertSame( array( 90 ), $this->runWith( '90' ) );
    }

    public function testTheCronjobSeesASettingTheINICacheHasNot()
    {
        // A purge cannot be undone: a KeepItemsForDays just added (a new override file, or an edit on a server whose
        // config.php turns off the INI modification checks) must count on the next run, not purge everything
        $this->assertSame( array( 45 ), $this->runWith( '45' ) );
        $this->assertNotSame( '45', eZINI::instance( 'content.ini' )->variable( 'TrashSettings', 'KeepItemsForDays' ),
                              'the shared, cached instance does not know the new file' );
    }

    public function testTheCronjobPurgesEverythingWithoutAnAge()
    {
        $this->assertSame( array( null ), $this->runWith( '' ) );
    }

    public function testAMistypedAgePurgesNothing()
    {
        $this->assertSame( array(), $this->runWith( '90 days' ) );
        $this->assertCount( 1, expTestTrashpurgeKeepDays::$errors );
        $this->assertStringContainsString( 'KeepItemsForDays', expTestTrashpurgeKeepDays::$errors[0] );
    }

    public function testAnAgeThatOverflowsIsRefusedBeforeAnyPurge()
    {
        // returns before it fetches a user or reads the trash, so no database is needed
        $purge = new eZScriptTrashPurge( eZCLI::instance(), true );
        $this->assertFalse( $purge->run( 100, 0, 10000000000000 ) );
    }

    public function testAnAgeThatOverflowsIntoThePastIsRefused()
    {
        // strtotime() wraps this many days round to a time about 133 years back, not 16 quadrillion days: the
        // purge would have run against that date instead of refusing (a check for a future time does not see it)
        $now = 1791500000;
        $wrapped = strtotime( '-16606740002445557 days', $now );
        $this->assertTrue( is_int( $wrapped ) && $wrapped < $now, 'the overflow this test is about still happens' );
        $this->assertFalse( eZScriptTrashPurge::trashedBefore( 16606740002445557, $now ) );

        $purge = new eZScriptTrashPurge( eZCLI::instance(), true );
        $this->assertFalse( $purge->run( 100, 0, 16606740002445557 ) );
    }

    public function testTrashedBeforeIsThatManyDaysBack()
    {
        $now = 1791500000; // 2026-10-09
        $this->assertNull( eZScriptTrashPurge::trashedBefore( null, $now ) );
        foreach ( array( 0, '', '0', '3o', '1.5', false, ' 30', '-3', 1.5 ) as $invalid )
            $this->assertFalse( eZScriptTrashPurge::trashedBefore( $invalid, $now ), var_export( $invalid, true ) );
        $this->assertSame( strtotime( '-30 days', $now ), eZScriptTrashPurge::trashedBefore( '30', $now ) );
        $this->assertSame( strtotime( '-1 days', $now ), eZScriptTrashPurge::trashedBefore( 1, $now ) );
        $this->assertSame( strtotime( '-36500 days', $now ), eZScriptTrashPurge::trashedBefore( 36500, $now ) );
        // calendar days: across a change of daylight saving time an hour more or less than 90 * 86400 seconds
        foreach ( array( 1791500000, 1774000000, 1800000000 ) as $at )
            $this->assertEqualsWithDelta( 90 * 86400, $at - eZScriptTrashPurge::trashedBefore( 90, $at ), 3600 );
        $this->assertFalse( eZScriptTrashPurge::trashedBefore( -5, $now ), 'a negative age is a future date' );
        $this->assertFalse( eZScriptTrashPurge::trashedBefore( 'abc', $now ) );
    }

    public function testRunRefusesAZeroAge()
    {
        $purge = new eZScriptTrashPurge( eZCLI::instance(), true );
        $this->assertFalse( $purge->run( 100, 0, 0 ) );
    }

    public function testTrashedDaysOption()
    {
        $this->assertNull( eZScriptTrashPurge::trashedDaysOption( null ) );
        foreach ( array( '30', 30, '030' ) as $value )
        {
            $this->assertSame( 30, eZScriptTrashPurge::trashedDaysOption( $value ), var_export( $value, true ) );
        }
        $this->assertSame( 36500, eZScriptTrashPurge::trashedDaysOption( '36500' ) );
        foreach ( array( '', '0', 0, 'abc', '-3', '3o', '1.5', ' 30', '36501', 36501, '1' . str_repeat( '0', 18 ) ) as $value )
        {
            $this->assertFalse( eZScriptTrashPurge::trashedDaysOption( $value ), var_export( $value, true ) );
        }
    }
}
