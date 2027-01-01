<?php
/**
 * File containing the eZUserPasswordTimeTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group database
 */

/**
 * Another system that shares the database keeps the time of the last password in ezuser.password_updated_at.
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZUserPasswordTimeTest extends ezpDatabaseTestCase
{
    const USER = 14;

    public function testANewPasswordSetsTheTime()
    {
        $this->addColumn();
        $start = time();
        $user = eZUser::fetch( self::USER );
        $user->setInformation( self::USER, $user->attribute( 'login' ), $user->attribute( 'email' ), 'A-new-Passw0rd', 'A-new-Passw0rd' );
        $user->store();
        $this->assertGreaterThanOrEqual( $start, $this->time() );
    }

    public function testAnotherChangeLeavesTheTime()
    {
        $this->addColumn();
        $user = eZUser::fetch( self::USER );
        $user->setAttribute( 'email', 'another@example.com' );
        $user->store();
        $this->assertSame( 1000, $this->time() );
    }

    /** Every test of the class uses the same database: the column is there once. */
    private function addColumn()
    {
        $db = eZDB::instance();
        if ( !array_key_exists( 'password_updated_at', $db->arrayQuery( 'SELECT * FROM ezuser WHERE contentobject_id=' . self::USER )[0] ) )
            $db->query( 'ALTER TABLE ezuser ADD password_updated_at INTEGER' );
        $db->query( 'UPDATE ezuser SET password_updated_at=1000 WHERE contentobject_id=' . self::USER );
    }

    private function time()
    {
        return (int)eZDB::instance()->arrayQuery( 'SELECT password_updated_at FROM ezuser WHERE contentobject_id=' . self::USER )[0]['password_updated_at'];
    }
}
