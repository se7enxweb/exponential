<?php
/**
 * File containing the expVelocityStartTimeoutTest class.
 *
 * [ControlSettings] StartTimeout: how long a restart waits for the new server
 * to answer an HTTP request. It was a fixed 30 seconds, and a server whose
 * warm-up took longer failed every restart and every deploy although it came
 * up shortly after (2026-12-25). No server and no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class expVelocityStartTimeoutTest extends ezpTestCase
{
    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    /**
     * @param string $value
     * @return int
     */
    protected function timeoutFor( $value )
    {
        ezpINIHelper::setINISetting( 'velocity.ini', 'ControlSettings', 'StartTimeout', $value );
        return expVelocity::create( 'velocity.ini', 'qbix' )->startTimeout();
    }

    public function testStartTimeoutSetting()
    {
        $this->assertSame( 300, $this->timeoutFor( '300' ) );
        $this->assertSame( 45, $this->timeoutFor( ' +45 ' ) );
        $this->assertSame( 5, $this->timeoutFor( '1' ), 'at least one attempt of answers()' );
        $this->assertSame( 5, $this->timeoutFor( '0' ) );
        $this->assertSame( 3600, $this->timeoutFor( '86400' ), 'at most an hour' );
        $this->assertSame( 120, $this->timeoutFor( '' ), 'empty: the default' );
        $this->assertSame( 120, $this->timeoutFor( 'two minutes' ), 'not a number: the default' );
        $this->assertSame( 120, $this->timeoutFor( '-10' ), 'negative: the default' );
        $this->assertSame( 120, $this->timeoutFor( '1.5' ), 'not whole: the default' );
    }

    public function testShippedDefaultCoversAWarmUp()
    {
        $ini = eZINI::instance( 'velocity.ini', 'settings', null, null, false, true );
        $this->assertSame( '120', $ini->variable( 'ControlSettings', 'StartTimeout' ),
            'settings/velocity.ini ships the same default as startTimeout()' );
    }
}
