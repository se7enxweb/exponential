<?php
/**
 * File containing the expMongoDBTransactionCollection class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * A collection inside an open transaction: the methods of MongoDB\Collection the driver uses, each run in the
 * transaction (expMongoDB::collection()). What defines something (an index, dropping the collection) ends the
 * transaction first, as on MySQL.
 *
 * @since 6.0.15
 */
class expMongoDBTransactionCollection
{
    /** @var expMongoDB */
    private $db;

    /** @var expMongoDBTransaction */
    private $transaction;

    /** @var string */
    private $name;

    public function __construct( $db, expMongoDBTransaction $transaction, $name )
    {
        $this->db = $db;
        $this->transaction = $transaction;
        $this->name = $name;
    }

    /** All documents, read at once: a cursor would not outlive a repeated transaction */
    public function find( $filter = array(), array $options = array() )
    {
        return $this->transaction->read( $this->name, function ( $collection, $session ) use ( $filter, $options )
        {
            return new ArrayIterator( $collection->find( $filter, $options + $session )->toArray() );
        } );
    }

    public function findOne( $filter = array(), array $options = array() )
    {
        return $this->transaction->read( $this->name, function ( $collection, $session ) use ( $filter, $options )
        {
            return $collection->findOne( $filter, $options + $session );
        } );
    }

    public function aggregate( array $pipeline, array $options = array() )
    {
        return $this->transaction->read( $this->name, function ( $collection, $session ) use ( $pipeline, $options )
        {
            return new ArrayIterator( iterator_to_array( $collection->aggregate( $pipeline, $options + $session ), false ) );
        } );
    }

    public function countDocuments( $filter = array(), array $options = array() )
    {
        return $this->transaction->read( $this->name, function ( $collection, $session ) use ( $filter, $options )
        {
            return $collection->countDocuments( $filter, $options + $session );
        } );
    }

    public function insertOne( $document, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'insertOne', array( $document, $options ) );
    }

    public function insertMany( array $documents, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'insertMany', array( $documents, $options ) );
    }

    public function updateOne( $filter, array $update, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'updateOne', array( $filter, $update, $options ) );
    }

    public function updateMany( $filter, array $update, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'updateMany', array( $filter, $update, $options ) );
    }

    public function deleteOne( $filter, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'deleteOne', array( $filter, $options ) );
    }

    public function deleteMany( $filter, array $options = array() )
    {
        return $this->transaction->write( $this->name, 'deleteMany', array( $filter, $options ) );
    }

    /** From the collection's statistics, which are not part of a transaction */
    public function estimatedDocumentCount()
    {
        return $this->outside()->estimatedDocumentCount();
    }

    public function listIndexes()
    {
        return $this->outside()->listIndexes();
    }

    public function createIndex( $key, array $options = array() )
    {
        $this->db->commitForDefinition();
        return $this->outside()->createIndex( $key, $options );
    }

    public function dropIndex( $name, array $options = array() )
    {
        $this->db->commitForDefinition();
        return $this->outside()->dropIndex( $name, $options );
    }

    public function drop( array $options = array() )
    {
        $this->db->commitForDefinition();
        return $this->outside()->drop( $options );
    }

    private function outside()
    {
        return $this->db->getClient()->selectCollection( $this->db->DB, $this->name );
    }
}
