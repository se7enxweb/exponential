<?php
/**
 * File containing the expMongoDBTransaction class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * One transaction of expMongoDB on a replica set or a sharded cluster, from begin() to commit() or rollback().
 *
 * MongoDB ends a whole transaction where an SQL server fails one statement or lets it wait:
 *
 *  - any error of a statement (a duplicate key) ends the transaction in the server;
 *  - a document another open transaction has changed is a write conflict at once, where MySQL waits for the row;
 *  - a transaction older than transactionLifetimeLimitSeconds (60 seconds) is ended by the server.
 *
 * So every write is kept here with a checksum of the documents it changes, as they were in this transaction. When the
 * server ends the transaction, a new one is started and the writes are made again, but only while those documents are
 * unchanged: a repeated write never replaces a newer state of a document. When one has changed, or the time to wait is
 * over, the transaction fails and nothing of it is stored. A document that was only read is not checked, as on MySQL
 * at its default isolation.
 *
 * Fields in VOLATILE do not count as a change: every publication raises them on all parents of the published node, so
 * two editors would always be in each other's way. Repeated, they are only raised, never lowered.
 *
 * Counters (ezsequence), index lists and collection lists are used outside the transaction, as an SQL server's
 * auto_increment is.
 *
 * @since 6.0.15
 */
class expMongoDBTransaction
{
    /** Seconds one statement or the commit waits for the documents another transaction holds */
    const WAIT_SECONDS = 30.0;

    /** The writes kept at most; a longer transaction cannot be repeated any more */
    const MAX_WRITES = 100000;

    /** Fields that may differ when the writes are made again, by collection: times that only ever grow */
    const VOLATILE = array( 'ezcontentobject_tree' => array( 'modified_subnode' ) );

    /** The error number of a transaction that failed because of another one: MongoDB's own number of a WriteConflict */
    const CONFLICT = 112;

    /** MongoDB's error number for an operation it does not take in a transaction */
    const NOT_SUPPORTED = 263;

    /** @var MongoDB\Client */
    private $client;

    /** @var string */
    private $database;

    /** @var float */
    private $wait;

    /** @var MongoDB\Driver\Session|null */
    private $session = null;

    /** @var array[] the writes so far: collection, method, arguments, before */
    private $writes = array();

    /** @var bool more than MAX_WRITES writes were made: they were not kept */
    private $tooMany = false;

    /** @var Exception|null why the transaction can only be rolled back */
    private $failure = null;

    /** @var int how often the writes were made again */
    private $repeats = 0;

    /** @var int the process the transaction belongs to */
    private $pid;

    /**
     * @param MongoDB\Client $client
     * @param string $database
     * @param float|null $wait seconds to wait for another transaction, null for WAIT_SECONDS
     */
    public function __construct( $client, $database, $wait = null )
    {
        $this->client = $client;
        $this->database = $database;
        $this->wait = $wait === null ? self::WAIT_SECONDS : (float)$wait;
        $this->pid = getmypid();
        $this->start();
    }

    /** @return bool false in a process forked after begin(): the transaction is the parent's */
    public function isOwn()
    {
        return $this->pid === getmypid();
    }

    /** @return int how often the writes were made again */
    public function repeats()
    {
        return $this->repeats;
    }

    /** @return string[] the collections written to */
    public function collections()
    {
        $names = array();
        foreach ( $this->writes as $write )
            $names[$write['collection']] = true;
        return array_map( 'strval', array_keys( $names ) );
    }

    /**
     * Runs one reading operation.
     *
     * @param string $collection
     * @param callable $operation gets the collection and the options with the session
     * @return mixed
     */
    public function read( $collection, $operation )
    {
        return $this->attempt( function () use ( $collection, $operation )
        {
            return $operation( $this->collection( $collection ), array( 'session' => $this->session ) );
        } );
    }

    /**
     * Runs one writing operation and keeps it.
     *
     * @param string $collection
     * @param string $method a method of MongoDB\Collection
     * @param array $arguments its arguments, the options last
     * @return mixed
     */
    public function write( $collection, $method, array $arguments )
    {
        $write = array( 'collection' => $collection, 'method' => $method, 'arguments' => self::withDocumentId( $method, $arguments ), 'before' => null );
        $first = true;
        $result = $this->attempt( function () use ( &$write, &$first )
        {
            $before = $this->before( $write );
            if ( $first )
                $write['before'] = $before;
            elseif ( $before !== $write['before'] )
                throw $this->changed( $write );
            $first = false;
            return $this->perform( $write, $this->repeats > 0 );
        }, $collection );
        if ( count( $this->writes ) < self::MAX_WRITES )
            $this->writes[] = $write;
        else
            $this->tooMany = true;
        return $result;
    }

    /**
     * Stores everything the transaction wrote.
     *
     * @throws Exception when nothing of it was stored
     */
    public function commit()
    {
        if ( $this->failure )
            throw $this->failure;
        if ( !$this->writes )
        {
            $this->abort();
            return;
        }
        $until = microtime( true ) + $this->wait;
        while ( true )
        {
            try
            {
                $this->session->commitTransaction();
                $this->session = null;
                return;
            }
            catch ( Exception $e )
            {
                // The answer was lost, or the write concern not reached yet: asking again is safe
                if ( self::hasLabel( $e, 'UnknownTransactionCommitResult' ) && microtime( true ) < $until )
                {
                    usleep( 50000 );
                    continue;
                }
                if ( !self::isTransient( $e ) )
                {
                    $this->failure = $e;
                    throw $e;
                }
                $this->repeat( $e, $until );
            }
        }
    }

    /** Drops everything the transaction wrote. */
    public function abort()
    {
        $session = $this->session;
        $this->session = null;
        if ( !$session || !$this->isOwn() )
            return;
        try
        {
            if ( $session->isInTransaction() )
                $session->abortTransaction();
        }
        catch ( Exception $e )
        {
            // The server ended it already, or cannot be reached and ends it by itself
        }
    }

    /**
     * Whether the server ended the transaction for a reason that may be gone at the next try (a write conflict, the
     * time limit, a new primary).
     *
     * @param Throwable $e
     * @return bool
     */
    public static function isTransient( $e )
    {
        return self::hasLabel( $e, 'TransientTransactionError' );
    }

    /**
     * An update as it is made again: a volatile field is raised, not set. Pure.
     *
     * @param string $collection
     * @param array $update
     * @return array
     */
    public static function updateForRepeat( $collection, array $update )
    {
        $fields = isset( self::VOLATILE[$collection] ) ? self::VOLATILE[$collection] : array();
        foreach ( $fields as $field )
        {
            if ( !isset( $update['$set'] ) || !is_array( $update['$set'] ) || !isset( $update['$set'][$field] ) )
                continue;
            $update['$max'][$field] = $update['$set'][$field];
            unset( $update['$set'][$field] );
            if ( !$update['$set'] )
                unset( $update['$set'] );
        }
        return $update;
    }

    /**
     * Whether an update writes a value that may have been computed from the document: an $inc is the server's own sum,
     * and a volatile field only grows. Pure.
     *
     * @param string $collection
     * @param array $update
     * @return bool
     */
    public static function dependsOnDocument( $collection, array $update )
    {
        $update = self::updateForRepeat( $collection, $update );
        unset( $update['$inc'], $update['$max'], $update['$setOnInsert'] );
        return (bool)$update;
    }

    /**
     * A new _id. The driver makes its ids from the host name, the process id and the time: two containers with the same
     * host name and the same process ids can get the same one, and the server refuses the second document. So the part
     * after the seconds is random here.
     *
     * @return MongoDB\BSON\ObjectId
     */
    public static function newDocumentID()
    {
        return new MongoDB\BSON\ObjectId( sprintf( '%08x', time() & 0xFFFFFFFF ) . bin2hex( random_bytes( 8 ) ) );
    }

    /**
     * The arguments of a write with the _id of the documents it inserts. Without it every repetition would insert them under
     * a new _id, and the rows this transaction inserted and changed would look changed by someone else.
     *
     * @param string $method
     * @param array $arguments the options last
     * @return array
     */
    public static function withDocumentId( $method, array $arguments )
    {
        $identified = function ( $document )
        {
            if ( is_array( $document ) && !array_key_exists( '_id', $document ) )
                return array( '_id' => self::newDocumentID() ) + $document;
            if ( $document instanceof ArrayObject && !$document->offsetExists( '_id' ) )
                $document['_id'] = self::newDocumentID();
            return $document;
        };
        if ( $method === 'insertOne' )
            $arguments[0] = $identified( $arguments[0] );
        elseif ( $method === 'insertMany' )
            $arguments[0] = array_map( $identified, $arguments[0] );
        elseif ( strncmp( $method, 'update', 6 ) === 0 && !empty( $arguments[2]['upsert'] )
                 && !isset( $arguments[0]['_id'] ) && !isset( $arguments[1]['$setOnInsert']['_id'] ) )
            $arguments[1]['$setOnInsert']['_id'] = self::newDocumentID();
        return $arguments;
    }

    /**
     * The checksum of documents, without the volatile fields. Pure.
     *
     * @param string $collection
     * @param iterable $documents arrays
     * @return string
     */
    public static function checksum( $collection, $documents )
    {
        $volatile = array_flip( isset( self::VOLATILE[$collection] ) ? self::VOLATILE[$collection] : array() );
        $context = hash_init( 'sha256' );
        foreach ( $documents as $document )
            hash_update( $context, serialize( array_diff_key( (array)$document, $volatile ) ) );
        return hash_final( $context );
    }

    private static function hasLabel( $e, $label )
    {
        for ( ; $e; $e = $e->getPrevious() )
            if ( $e instanceof MongoDB\Driver\Exception\RuntimeException && $e->hasErrorLabel( $label ) )
                return true;
        return false;
    }

    private function start()
    {
        $this->session = $this->client->startSession( array( 'causalConsistency' => false ) );
        // "local": a transaction may make a collection only with it, and on a replica set it reads from one snapshot
        // all the same. The write concern stays the connection's.
        $this->session->startTransaction( array( 'readConcern' => new MongoDB\Driver\ReadConcern( 'local' ),
                                                 'readPreference' => new MongoDB\Driver\ReadPreference( 'primary' ) ) );
    }

    private function collection( $name )
    {
        return $this->client->selectCollection( $this->database, $name );
    }

    /**
     * Runs an operation until it succeeds, fails for good, or the time to wait is over.
     *
     * @param callable $operation
     * @param string|null $written the collection it writes to
     * @return mixed
     */
    private function attempt( $operation, $written = null )
    {
        if ( $this->failure )
            throw $this->failure;
        $until = microtime( true ) + $this->wait;
        $created = false;
        while ( true )
        {
            try
            {
                return $operation();
            }
            catch ( expMongoDBTransactionException $e )
            {
                $this->fail( $e );
            }
            catch ( Exception $e )
            {
                if ( $written !== null && !$created && (int)$e->getCode() === self::NOT_SUPPORTED )
                {
                    // A sharded cluster makes no collection in a transaction over several shards: made before it
                    $created = true;
                    $this->abort();
                    $this->createCollection( $written );
                }
                elseif ( !self::isTransient( $e ) )
                {
                    // Only this statement failed for the caller, as on an SQL server: the ones before it stand
                    $this->repeat( $e, $until );
                    throw $e;
                }
                $this->repeat( $e, $until );
            }
        }
    }

    /** Starts the transaction again and makes its writes again, until that succeeds or $until has passed. */
    private function repeat( $cause, $until )
    {
        $pause = 10000;
        while ( true )
        {
            $this->abort();
            if ( $this->tooMany )
                $this->fail( new expMongoDBTransactionException( 'The transaction was ended by the server and has too many '
                    . 'changes to be repeated: ' . $cause->getMessage(), self::CONFLICT, $cause ) );
            if ( self::isTransient( $cause ) )
            {
                if ( microtime( true ) >= $until )
                    $this->fail( new expMongoDBTransactionException( 'Another change of the same content was not finished in time; '
                        . 'nothing was stored, please try again: ' . $cause->getMessage(), self::CONFLICT, $cause ) );
                // Nothing is held while waiting; a random pause, so that two transactions do not meet again
                usleep( mt_rand( (int)( $pause / 2 ), $pause ) );
                $pause = min( 500000, $pause * 2 );
            }
            $this->repeats++;
            try
            {
                $this->start();
                foreach ( $this->writes as $write )
                {
                    if ( $this->before( $write ) !== $write['before'] )
                        throw $this->changed( $write );
                    $this->perform( $write, true );
                }
                return;
            }
            catch ( expMongoDBTransactionException $e )
            {
                $this->fail( $e );
            }
            catch ( Exception $e )
            {
                if ( !self::isTransient( $e ) )
                    $this->fail( $e );
                $cause = $e;
            }
        }
    }

    private function fail( $e )
    {
        $this->abort();
        $this->failure = $e;
        throw $e;
    }

    private function changed( array $write )
    {
        return new expMongoDBTransactionException( 'A document of ' . $write['collection'] . ' was changed by someone else in the '
            . 'meantime; nothing was stored, please try again', self::CONFLICT );
    }

    private function perform( array $write, $again )
    {
        $arguments = $write['arguments'];
        $options = array_pop( $arguments );
        $options['session'] = $this->session;
        if ( $again && strncmp( $write['method'], 'update', 6 ) === 0 )
            $arguments[1] = self::updateForRepeat( $write['collection'], $arguments[1] );
        $arguments[] = $options;
        return call_user_func_array( array( $this->collection( $write['collection'] ), $write['method'] ), $arguments );
    }

    /**
     * The checksum of the documents a write changes, null when its values cannot come from them (an insert, a
     * delete, a sum made by the server).
     *
     * @param array $write
     * @return string|null
     */
    private function before( array $write )
    {
        if ( strncmp( $write['method'], 'update', 6 ) !== 0
             || !self::dependsOnDocument( $write['collection'], $write['arguments'][1] ) )
            return null;
        $options = array( 'session' => $this->session, 'sort' => array( '_id' => 1 ),
                          'typeMap' => array( 'root' => 'array', 'document' => 'array', 'array' => 'array' ) );
        return self::checksum( $write['collection'], $this->collection( $write['collection'] )->find( $write['arguments'][0], $options ) );
    }

    private function createCollection( $name )
    {
        try
        {
            $this->client->selectDatabase( $this->database )->createCollection( $name );
        }
        catch ( Exception $e )
        {
            // Another process made it: the statement that follows tells whether something is wrong
        }
    }
}
