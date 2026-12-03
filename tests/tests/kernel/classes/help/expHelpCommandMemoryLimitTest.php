<?php
/**
 * The console builds of the help raise PHP's memory_limit themselves (exphelp.ini [HelpSettings] CommandMemoryLimit):
 *
 *  HM-01 - sizes are read as PHP reads them (128M, 1G, 512K, bytes, -1); anything else is no size
 *  HM-02 - a lower limit is raised to the one asked for
 *  HM-03 - a higher limit, and no limit (-1), are never lowered; an empty or invalid setting changes nothing
 *  HM-04 - the shipped setting is 1G, and exp:help index and exp:help:content cache raise it
 *
 * No database. The process's own memory_limit is put back after each test.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expHelpCommandMemoryLimitTest extends PHPUnit\Framework\TestCase
{
    private $saved;

    protected function setUp(): void
    {
        $this->saved = (string)ini_get( 'memory_limit' );
    }

    protected function tearDown(): void
    {
        ini_set( 'memory_limit', $this->saved );
    }

    /** HM-01 */
    public function testSizes()
    {
        $this->assertSame( 128 * 1048576, expHelpDocumentIndex::memoryBytes( '128M' ) );
        $this->assertSame( 1073741824, expHelpDocumentIndex::memoryBytes( '1g' ) );
        $this->assertSame( 524288, expHelpDocumentIndex::memoryBytes( '512K' ) );
        $this->assertSame( 4096, expHelpDocumentIndex::memoryBytes( '4096' ) );
        $this->assertSame( -1, expHelpDocumentIndex::memoryBytes( '-1' ) );
        foreach ( array( '', 'lots', '1T', '-2' ) as $value )
            $this->assertNull( expHelpDocumentIndex::memoryBytes( $value ), $value );
    }

    /**
     * A limit in megabytes above what this process already uses: PHP refuses to set memory_limit below the memory in
     * use (the full test run uses several hundred MB), so a fixed small limit such as 256M cannot be set there.
     *
     * @param int $aboveMB
     * @return string
     */
    private static function limitAboveUsage( $aboveMB )
    {
        return ( (int)ceil( memory_get_usage( true ) / 1048576 ) + $aboveMB ) . 'M';
    }

    /** HM-02 */
    public function testALowerLimitIsRaised()
    {
        $low = self::limitAboveUsage( 64 );
        $high = self::limitAboveUsage( 1024 );
        $this->assertNotFalse( ini_set( 'memory_limit', $low ) );
        $this->assertSame( $high, expHelpDocumentIndex::raiseCommandMemoryLimit( $high ) );
        $this->assertSame( $high, ini_get( 'memory_limit' ) );
    }

    /** HM-03 */
    public function testAHigherLimitOrNoneIsKept()
    {
        $kept = self::limitAboveUsage( 2048 );
        $this->assertNotFalse( ini_set( 'memory_limit', $kept ) );
        $this->assertSame( $kept, expHelpDocumentIndex::raiseCommandMemoryLimit( self::limitAboveUsage( 1024 ) ) );
        $this->assertNotFalse( ini_set( 'memory_limit', '-1' ) );
        // "no limit" as PHP grants it: -1, or PHP 8.5's max_memory_limit when that is set (memory_limit is held to it)
        $none = (string)ini_get( 'memory_limit' );
        $this->assertSame( $none, expHelpDocumentIndex::raiseCommandMemoryLimit( '1G' ) );
        $this->assertNotFalse( ini_set( 'memory_limit', $kept ) );
        $this->assertSame( $kept, expHelpDocumentIndex::raiseCommandMemoryLimit( '' ) );
        $this->assertSame( $kept, expHelpDocumentIndex::raiseCommandMemoryLimit( 'lots' ) );
        $this->assertSame( $none, expHelpDocumentIndex::raiseCommandMemoryLimit( '-1' ), 'no limit asked for: none (or the most PHP grants)' );
    }

    /** HM-04 */
    public function testTheShippedSettingAndTheCommands()
    {
        $root = dirname( __DIR__, 5 );
        $this->assertMatchesRegularExpression( '/^CommandMemoryLimit=1G$/m', (string)file_get_contents( "$root/settings/exphelp.ini" ) );
        foreach ( array( 'exphelp.php', 'exphelpcontent.php' ) as $command )
            $this->assertStringContainsString( 'expHelpDocumentIndex::raiseCommandMemoryLimit()',
                (string)file_get_contents( "$root/kernel/private/classes/commands/$command" ), $command );
    }
}
