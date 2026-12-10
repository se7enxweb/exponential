<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The ledger rules of D:add-workflow-outward-action-safeguards/4 on the throwaway database, plus a duplicate claim
 * from a second connection. Skipped without the exp_test account, like its siblings.
 *
 * @group database
 */
class expWorkflowOutwardLedgerTest extends expWorkflowDatabaseTestCase
{
    private const REF = 's1:0:webhook';
    private const WHO = 'https://example.org/hook';

    /** @var expWorkflowDbOutwardLedger */
    private $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        $db->query( 'DELETE FROM expwf_outward' );
        $this->ledger = new expWorkflowDbOutwardLedger( $db );
    }

    public function testFirstClaimDeliversAndStoresTheHash(): void
    {
        self::assertSame( 'deliver', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false ) );
        $row = $this->ledger->row( 1, self::REF, self::WHO );
        self::assertSame( 'claimed', $row['state'] );
        self::assertSame( sha1( self::WHO ), $row['recipient_hash'] );
    }

    public function testDeliveredIsSkipped(): void
    {
        $this->ledger->claim( 1, self::REF, self::WHO, 'j1', true );
        $this->ledger->markDelivered( 1, self::REF, self::WHO, 'remote-42' );
        self::assertSame( 'skip', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', true ) );
        self::assertSame( 'skip', $this->ledger->claim( 1, self::REF, self::WHO, 'j2', true ) );
        self::assertSame( 'remote-42', $this->ledger->row( 1, self::REF, self::WHO )['detail'] );
    }

    public function testFailedSameJobAgainOtherJobSkipped(): void
    {
        $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false );
        $this->ledger->markFailed( 1, self::REF, self::WHO, 'HTTP 500' );
        self::assertSame( 'skip', $this->ledger->claim( 1, self::REF, self::WHO, 'j2', false ) );
        self::assertSame( 'deliver', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'claimed', $this->ledger->row( 1, self::REF, self::WHO )['state'] );
    }

    public function testClaimedSameJobDependsOnRepeatSafe(): void
    {
        $this->ledger->claim( 1, self::REF, self::WHO, 'j1', true );
        self::assertSame( 'deliver', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', true ) );
        self::assertSame( 'unknown', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'unknown', $this->ledger->row( 1, self::REF, self::WHO )['state'] );
        self::assertSame( 'skip', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false ) );
    }

    public function testClaimedOtherJobIsSkipped(): void
    {
        $this->ledger->claim( 1, self::REF, self::WHO, 'j1', true );
        self::assertSame( 'skip', $this->ledger->claim( 1, self::REF, self::WHO, 'j2', true ) );
    }

    public function testDetailIsCutToTwoKilobytes(): void
    {
        $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false );
        $this->ledger->markFailed( 1, self::REF, self::WHO, str_repeat( 'x', 5000 ) );
        self::assertSame( 2048, strlen( $this->ledger->row( 1, self::REF, self::WHO )['detail'] ) );
    }

    public function testDuplicateClaimFromSecondConnectionIsTaken(): void
    {
        $first = eZDB::instance();
        if ( !( $first instanceof eZMySQLiDB ) )
            self::markTestSkipped( 'The second connection of this test is MySQL only' );
        $second = new eZMySQLiDB( array(
            'server' => $first->Server, 'port' => $first->Port, 'user' => $first->User, 'password' => $first->Password,
            'database' => $first->DB, 'socket' => $first->SocketPath, 'charset' => $first->Charset,
            'is_internal_charset' => $first->IsInternalCharset, 'builtin_encoding' => $first->UseBuiltinEncoding,
            'connect_retries' => 0, 'use_persistent_connection' => 'disabled', 'use_slave_server' => false,
            'slave_server' => '', 'slave_port' => '', 'slave_user' => '', 'slave_password' => '', 'slave_database' => '' ) );
        self::assertTrue( $second->isConnected() );
        $other = new expWorkflowDbOutwardLedger( $second );
        self::assertSame( 'deliver', $this->ledger->claim( 1, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'skip', $other->claim( 1, self::REF, self::WHO, 'j2', false ) );
        self::assertSame( 'unknown', $other->claim( 1, self::REF, self::WHO, 'j1', false ) );
    }
}
