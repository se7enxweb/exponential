<?php
/**
 * begin(), commit() and rollback() of the MongoDB driver, against a real server:
 *
 *  TX-L1  a rollback drops everything, a commit stores everything, and nobody sees it before
 *  TX-L2  nested begin and commit are one transaction
 *  TX-L3  a refused write rolls the transaction back and is reported, as on the SQL engines
 *  TX-L4  a refused write whose error the caller handles undoes only itself
 *  TX-L5  two publications under one parent do not stop each other, and its time never goes back
 *  TX-L6  a document someone else changed is never overwritten by a repeated write
 *  TX-L7  ids given out in a transaction are not given out again after a rollback
 *  TX-L8  a new collection inside a transaction; an index definition stores what was written before it
 *  TX-L9  a transaction the server ended for its age is made again
 *  TX-L10 several savers at once lose nothing
 *  TX-L12 a row inserted and changed in one transaction is not taken for a change of someone else when it is repeated
 *  TX-L13 the _id of a new document does not depend on the host name and the process id
 *  TX-L14 the cluster setup stops at documents that are not its own, also when the server's statistics say there are none
 *  TX-L11 a standalone server works as before and says that it has no transactions
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string); all but TX-L11 a replica set (one member is
 * enough), TX-L11 a standalone server. Everything is written to a database of its own, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live --group mongodb-live --filter expMongoDBTransactionLiveTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBTransactionLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var expMongoDB|null */
    private $db = null;

    /** @var string */
    private $database = '';

    protected function setUp(): void
    {
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( !extension_loaded( 'mongodb' ) || $uri === '' )
            $this->markTestSkipped( 'needs the PHP extension mongodb and EXP_TEST_MONGO_URI (a mongodb:// connection string)' );
        $this->database = 'exp_test_tx_' . getmypid();
        $this->db = $this->connect();
        if ( !$this->db->IsConnected )
            $this->markTestSkipped( 'Cannot connect to MongoDB' );
        $this->db->getClient()->dropDatabase( $this->database );
    }

    protected function tearDown(): void
    {
        if ( $this->db && $this->db->IsConnected )
        {
            if ( $this->db->transactionCounter() > 0 )
                $this->db->rollback();
            $this->db->getClient()->dropDatabase( $this->database );
        }
    }

    private function connect()
    {
        $parts = parse_url( trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) ) );
        $db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                     'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                     'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                     'database' => $this->database,
                                     'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                     'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                     'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                     'use_persistent_connection' => false, 'show_errors' => false ) );
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        return $db;
    }

    /** What the server says about itself, not what the driver makes of it */
    private function isReplicaSet()
    {
        $hello = current( $this->db->getClient()->selectDatabase( 'admin' )->command( array( 'hello' => 1 ) )->toArray() );
        return !empty( $hello['setName'] );
    }

    private function needsReplicaSet()
    {
        if ( !$this->isReplicaSet() )
            $this->markTestSkipped( 'needs a replica set' );
    }

    /** What everybody sees: read outside any transaction */
    private function stored( $collection, array $filter = array() )
    {
        $rows = array();
        foreach ( $this->db->getClient()->selectCollection( $this->database, $collection )->find( $filter, array( 'sort' => array( 'id' => 1 ) ) ) as $row )
            $rows[] = $row->getArrayCopy();
        return $rows;
    }

    /** A change made by someone else, in no transaction */
    private function elsewhere( $collection, array $filter, array $set )
    {
        $this->db->getClient()->selectCollection( $this->database, $collection )->updateOne( $filter, array( '$set' => $set ) );
    }

    private function unique( $collection )
    {
        $this->db->getClient()->selectCollection( $this->database, $collection )->createIndex( array( 'id' => 1 ), array( 'unique' => true, 'name' => 'PRIMARY' ) );
    }

    /** TX-L1 */
    public function testARollbackDropsEverythingACommitStoresEverything()
    {
        $this->needsReplicaSet();
        $this->unique( 'exp_tx_a' );
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'before' ) );

        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'new' ) );
        $this->db->query( "UPDATE exp_tx_a SET name = 'changed' WHERE id = 1" );
        $this->db->query( "INSERT INTO exp_tx_b ( id, name ) VALUES ( 1, 'other' )" );
        $this->assertCount( 2, $this->db->arrayQuery( 'SELECT id, name FROM exp_tx_a' ), 'the transaction reads what it wrote' );
        $this->assertCount( 1, $this->stored( 'exp_tx_a' ), 'nobody else sees it yet' );
        $this->db->rollback();
        $this->assertSame( array( 'before' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
        $this->assertCount( 0, $this->stored( 'exp_tx_b' ) );

        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'new' ) );
        $this->db->deleteWhere( 'exp_tx_a', array( 'id' => 1 ) );
        $this->assertTrue( $this->db->commit() );
        $this->assertSame( array( 'new' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
    }

    /** TX-L2 */
    public function testNestedTransactionsAreOne()
    {
        $this->needsReplicaSet();
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'outer' ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'inner' ) );
        $this->db->commit();
        $this->assertCount( 0, $this->stored( 'exp_tx_a' ), 'the inner commit stores nothing' );
        $this->db->commit();
        $this->assertCount( 2, $this->stored( 'exp_tx_a' ) );

        $this->db->begin();
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 3, 'name' => 'inner' ) );
        $this->db->rollback();
        $this->assertSame( 0, $this->db->transactionCounter() );
        $this->assertCount( 2, $this->stored( 'exp_tx_a' ) );
    }

    /** TX-L3 */
    public function testARefusedWriteRollsBackAndIsReported()
    {
        $this->needsReplicaSet();
        $this->unique( 'exp_tx_a' );
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'before' ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'new' ) );
        try
        {
            $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'twice' ) );
            $this->fail( 'a duplicate key inside a transaction has to be reported' );
        }
        catch ( eZDBException $e )
        {
            $this->assertSame( 11000, $e->getCode() );
        }
        $this->assertSame( 0, $this->db->transactionCounter() );
        $this->assertSame( array( 'before' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
    }

    /** TX-L4 */
    public function testAHandledErrorUndoesOnlyItsStatement()
    {
        $this->needsReplicaSet();
        $this->unique( 'exp_tx_a' );
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'before' ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'new' ) );
        $this->db->RecordError = false;
        $this->assertFalse( $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'twice' ) ) );
        $this->db->RecordError = true;
        $this->db->insert( 'exp_tx_a', array( 'id' => 3, 'name' => 'after' ) );
        $this->db->commit();
        $this->assertSame( array( 'before', 'new', 'after' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
    }

    /** TX-L5 */
    public function testTwoPublicationsUnderOneParentDoNotStopEachOther()
    {
        $this->needsReplicaSet();
        $this->db->insert( 'ezcontentobject_tree', array( 'node_id' => 2, 'name' => 'root', 'modified_subnode' => 100 ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'article' ) );
        // the snapshot of the transaction is taken; another publication ends in between, with a later time
        $this->elsewhere( 'ezcontentobject_tree', array( 'node_id' => 2 ), array( 'modified_subnode' => 300 ) );
        $this->db->query( 'UPDATE ezcontentobject_tree SET modified_subnode = 200 WHERE node_id IN ( 2 )' );
        $this->db->commit();
        $this->assertCount( 1, $this->stored( 'exp_tx_a' ) );
        $this->assertSame( 300, $this->stored( 'ezcontentobject_tree' )[0]['modified_subnode'] );
    }

    /** TX-L6 */
    public function testANewerDocumentIsNotOverwritten()
    {
        $this->needsReplicaSet();
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'before' ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_b', array( 'id' => 1, 'name' => 'mine' ) );
        $this->elsewhere( 'exp_tx_a', array( 'id' => 1 ), array( 'name' => 'theirs' ) );
        try
        {
            $this->db->query( "UPDATE exp_tx_a SET name = 'mine' WHERE id = 1" );
            $this->db->commit();
            $this->fail( 'the change of someone else was overwritten' );
        }
        catch ( eZDBException $e )
        {
            $this->assertSame( expMongoDBTransaction::CONFLICT, $e->getCode() );
        }
        $this->assertSame( array( 'theirs' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
        $this->assertCount( 0, $this->stored( 'exp_tx_b' ), 'nothing of the transaction is stored' );

        // the next transaction works
        $this->db->begin();
        $this->db->query( "UPDATE exp_tx_a SET name = 'mine' WHERE id = 1" );
        $this->db->commit();
        $this->assertSame( array( 'mine' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
    }

    /** TX-L7 */
    public function testIdsAreNotGivenOutTwice()
    {
        $this->needsReplicaSet();
        $this->unique( 'exp_tx_a' );
        $this->db->insert( 'exp_tx_a', array( 'id' => 40, 'name' => 'before' ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 50, 'name' => 'own id' ) );
        $this->db->insert( 'exp_tx_a', array( 'name' => 'first' ) );
        $first = (int)$this->db->lastSerialID( 'exp_tx_a', 'id' );
        $this->assertSame( 51, $first, 'the counter starts after the rows of this transaction' );
        $this->db->rollback();
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'name' => 'second' ) );
        $this->db->commit();
        $this->assertSame( 52, (int)$this->db->lastSerialID( 'exp_tx_a', 'id' ) );
    }

    /** TX-L8 */
    public function testCollectionsAndIndexesInsideATransaction()
    {
        $this->needsReplicaSet();
        $this->db->begin();
        $this->db->insert( 'exp_tx_new', array( 'id' => 1, 'name' => 'x' ) );
        $this->assertContains( 'exp_tx_new', $this->db->listCollectionNames() );
        // would wait for the transaction, which waits for it
        $this->assertTrue( $this->db->query( 'CREATE TABLE exp_tx_new ( id INT NOT NULL, name VARCHAR(20), PRIMARY KEY ( id ) )' ) );
        $this->assertCount( 1, $this->stored( 'exp_tx_new' ), 'stored before the index, as on MySQL' );
        $this->db->insert( 'exp_tx_new', array( 'id' => 2, 'name' => 'y' ) );
        $this->db->rollback();
        $this->assertCount( 1, $this->stored( 'exp_tx_new' ) );
    }

    /** TX-L9 */
    public function testATransactionEndedForItsAgeIsMadeAgain()
    {
        $this->needsReplicaSet();
        $admin = $this->db->getClient()->selectDatabase( 'admin' );
        $admin->command( array( 'setParameter' => 1, 'transactionLifetimeLimitSeconds' => 1 ) );
        try
        {
            $this->db->begin();
            $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'early' ) );
            sleep( 4 );
            $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'late' ) );
            sleep( 4 );
            $this->db->commit();
        }
        finally
        {
            $admin->command( array( 'setParameter' => 1, 'transactionLifetimeLimitSeconds' => 60 ) );
        }
        $this->assertSame( array( 'early', 'late' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
    }

    /** TX-L10 */
    public function testSeveralSaversAtOnceLoseNothing()
    {
        $this->needsReplicaSet();
        if ( !function_exists( 'pcntl_fork' ) )
            $this->markTestSkipped( 'needs pcntl' );
        $savers = 6;
        $saves = 10;
        $this->db->insert( 'ezcontentobject_tree', array( 'node_id' => 2, 'name' => 'root', 'modified_subnode' => 1 ) );
        $this->db->insert( 'exp_tx_word', array( 'id' => 1, 'word' => 'common', 'object_count' => 0 ) );
        $children = array();
        for ( $saver = 0; $saver < $savers; $saver++ )
        {
            $pid = pcntl_fork();
            if ( $pid === 0 )
            {
                $failed = 0;
                try
                {
                    $db = $this->connect();
                    for ( $save = 0; $save < $saves; $save++ )
                    {
                        $id = $db->nextAtomicID( 'exp_tx_object.id', 'exp_tx_object' );
                        $db->begin();
                        $db->insert( 'exp_tx_object', array( 'id' => $id, 'name' => "saver $saver" ) );
                        $db->query( 'UPDATE ezcontentobject_tree SET modified_subnode = ' . ( 1000 + $id ) . ' WHERE node_id IN ( 2 )' );
                        $db->query( 'UPDATE exp_tx_word SET object_count = ( object_count + 1 ) WHERE id = 1' );
                        usleep( 5000 );
                        $db->insert( 'exp_tx_attribute', array( 'id' => $id, 'data_text' => "text of $id" ) );
                        $db->commit();
                    }
                }
                catch ( Throwable $e )
                {
                    fwrite( STDERR, "saver $saver: " . $e->getMessage() . "\n" );
                    $failed = 1;
                }
                // no shutdown functions, no tearDown() of the parent's test in a child
                posix_kill( getmypid(), $failed ? SIGTERM : SIGKILL );
            }
            $children[] = $pid;
        }
        $failures = 0;
        foreach ( $children as $pid )
        {
            pcntl_waitpid( $pid, $status );
            if ( pcntl_wtermsig( $status ) !== SIGKILL )
                $failures++;
        }
        $this->assertSame( 0, $failures );
        $this->assertCount( $savers * $saves, $this->stored( 'exp_tx_object' ) );
        $this->assertCount( $savers * $saves, $this->stored( 'exp_tx_attribute' ) );
        $this->assertSame( $savers * $saves, $this->stored( 'exp_tx_word' )[0]['object_count'] );
        $this->assertSame( 1000 + $savers * $saves, $this->stored( 'ezcontentobject_tree' )[0]['modified_subnode'] );
    }

    /** TX-L12: what a publication does with its workflow process */
    public function testARowInsertedAndChangedInTheTransactionIsRepeated()
    {
        $this->needsReplicaSet();
        $this->db->insert( 'ezcontentobject_tree', array( 'node_id' => 2, 'name' => 'root', 'modified_subnode' => 100 ) );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'new' ) );
        $this->db->query( "INSERT INTO exp_tx_a ( id, name ) VALUES ( 2, 'new' ), ( 3, 'new' )" );
        $this->db->upsert( 'exp_tx_b', array( 'id' => 1 ), array( 'id' => 1, 'name' => 'new' ) );
        $this->db->query( "UPDATE exp_tx_a SET name = 'changed' WHERE id IN ( 1, 2, 3 )" );
        $this->db->query( "UPDATE exp_tx_b SET name = 'changed' WHERE id = 1" );
        $this->elsewhere( 'ezcontentobject_tree', array( 'node_id' => 2 ), array( 'modified_subnode' => 300 ) );
        $this->db->query( 'UPDATE ezcontentobject_tree SET modified_subnode = 200 WHERE node_id IN ( 2 )' );
        $this->db->commit();
        $this->assertSame( array( 'changed', 'changed', 'changed' ), array_column( $this->stored( 'exp_tx_a' ), 'name' ) );
        $this->assertSame( array( 'changed' ), array_column( $this->stored( 'exp_tx_b' ), 'name' ) );
        $this->assertSame( 300, $this->stored( 'ezcontentobject_tree' )[0]['modified_subnode'] );
    }

    /** TX-L11 */
    public function testAStandaloneServerWorksAsBefore()
    {
        if ( $this->isReplicaSet() )
            $this->markTestSkipped( 'needs a standalone server' );
        $this->assertSame( array( 'active' => false, 'topology' => 'standalone', 'reason' => 'standalone' ), $this->db->transactionSupport() );
        $this->unique( 'exp_tx_a' );
        $this->assertTrue( $this->db->begin() );
        $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'x' ) );
        $this->assertFalse( $this->db->insert( 'exp_tx_a', array( 'id' => 1, 'name' => 'twice' ) ), 'no exception, as before' );
        $this->assertCount( 1, $this->stored( 'exp_tx_a' ), 'stored at once' );
        $this->assertTrue( $this->db->commit() );
        $this->db->begin();
        $this->db->insert( 'exp_tx_a', array( 'id' => 2, 'name' => 'y' ) );
        $this->assertTrue( $this->db->rollback() );
        $this->assertCount( 2, $this->stored( 'exp_tx_a' ) );
    }

    // TX-L13: within one process, the ids of the driver differ only in their last three bytes
    public function testNewDocumentsGetAnIDOfTheirOwn()
    {
        $this->db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( 'one', '1' )" );
        $this->db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( 'two', '2' ), ( 'three', '3' )" );
        $this->assertTrue( $this->db->insert( 'ezsite_data', array( 'name' => 'four', 'value' => '4' ) ) );
        $this->db->begin();
        $this->db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( 'five', '5' )" );
        $this->db->commit();

        $middle = array();
        foreach ( $this->db->getClient()->selectCollection( $this->database, 'ezsite_data' )->find() as $document )
        {
            $this->assertInstanceOf( MongoDB\BSON\ObjectId::class, $document['_id'] );
            $this->assertEqualsWithDelta( time(), $document['_id']->getTimestamp(), 60 );
            $middle[] = substr( (string)$document['_id'], 8, 10 );
        }
        $this->assertCount( 5, $middle );
        $this->assertSame( $middle, array_values( array_unique( $middle ) ) );
    }

    /** TX-L14: an open transaction that deletes them makes the statistics say 0 while the documents are there */
    public function testTheClusterSetupStopsAtForeignDocuments()
    {
        $this->needsReplicaSet();
        $root = dirname( __DIR__, 5 );
        $parts = parse_url( trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) ) );
        $plan = array( 'host' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017, 'socket' => '',
                       'db' => array( 'Database' => $this->database, 'User' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                      'Password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '' ) );
        $setup = new ReflectionMethod( 'expClusterSetup', 'mongoCollections' );
        $this->assertSame( 0, $setup->invoke( null, $root, $plan, false ), 'the collections are made, nothing is in them' );

        $client = $this->db->getClient();
        foreach ( array( 'ezdfsfile', 'ezdfsfile_cache' ) as $name )
        {
            $files = $client->selectCollection( $this->database, $name );
            $files->insertMany( array( array( 'name_hash' => 'a', 'name' => 'a' ), array( 'name_hash' => 'b', 'name' => 'b' ) ) );
            $session = $client->startSession();
            $session->startTransaction();
            try
            {
                $files->deleteMany( array(), array( 'session' => $session ) );
                $this->assertSame( 0, $files->estimatedDocumentCount(), 'the statistics' );
                $result = $setup->invoke( null, $root, $plan, false );
            }
            finally
            {
                $session->abortTransaction();
            }
            $this->assertIsString( $result, $name );
            $this->assertStringContainsString( 'hold documents that are not from a switch of ours', $result );
            $this->assertSame( 2, $files->countDocuments(), 'they are still there' );
            $files->deleteMany( array() );
        }
    }
}
