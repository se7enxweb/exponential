<?php
/**
 * eZContentClass, reading a class when the database does not answer: the caller is told so. "No such class" would be
 * wrong, and count( null ) ended with a TypeError that did not name the reason.
 *
 *  FQ-01 a failed query stops with an eZDBException
 *  FQ-02 a class that is not there is answered as before
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** Answers every query with the same result: false after an error, an empty list without rows */
class eZContentClassFailedQueryTestDB extends eZNullDB
{
    private $result;

    function __construct( $result )
    {
        $this->result = $result;
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        return $this->result;
    }
}

class eZContentClassFailedQueryTest extends PHPUnit\Framework\TestCase
{
    private $previousDB;

    public function setUp(): void
    {
        parent::setUp();
        $this->previousDB = $GLOBALS['eZDBGlobalInstance'] ?? null;
    }

    public function tearDown(): void
    {
        eZDB::setInstance( $this->previousDB );
        parent::tearDown();
    }

    public static function readers()
    {
        return array(
            'fetch' => array( 'fetch', 987654321, null ),
            'fetchByRemoteID' => array( 'fetchByRemoteID', 'no-such-remote-id', null ),
            'fetchByIdentifier' => array( 'fetchByIdentifier', 'no_such_class', null ),
            'exists' => array( 'exists', 987654321, false ),
        );
    }

    /**
     * FQ-01
     *
     * @dataProvider readers
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'readers' )]
    public function testFailedQueryIsReported( $method, $argument, $none )
    {
        eZDB::setInstance( new eZContentClassFailedQueryTestDB( false ) );
        $this->expectException( eZDBException::class );
        eZContentClass::$method( $argument );
    }

    /**
     * FQ-02
     *
     * @dataProvider readers
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'readers' )]
    public function testMissingClassIsAnsweredAsNone( $method, $argument, $none )
    {
        eZDB::setInstance( new eZContentClassFailedQueryTestDB( array() ) );
        $this->assertSame( $none, eZContentClass::$method( $argument ) );
    }
}
