<?php
/**
 * MongoDB for the tests of the languages without a bit. The kernel calls this driver directly for many things. Each such
 * call is recorded as the statement it stands for, and a test can let it fail, as on the other databases.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expLanguageTestMongoDB extends expMongoDB
{
    /** calls the driver makes itself while it answers another one */
    private $inside = 0;

    /** replaced by expLanguageTestLog */
    protected function refused( $sql )
    {
        return false;
    }

    /**
     * @param string $sql the statement the call stands for, without its values
     * @param mixed $values
     * @param mixed $failed what the driver returns for a failure
     * @param callable $do
     */
    private function direct( $sql, $values, $failed, callable $do )
    {
        if ( !$this->inside )
        {
            $sql .= ' ' . json_encode( $values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR );
            $this->log[] = $sql;
            if ( $this->refused( $sql ) )
            {
                $error = new RuntimeException( 'refused by the test', 1 );
                $this->recordDriverError( $error );
                // a transaction ends with a write that failed, as in the driver
                if ( strncmp( $sql, 'SELECT', 6 ) !== 0 )
                    $this->writeFailed( $error );
                return $failed;
            }
        }
        $this->inside++;
        try
        {
            return $do();
        }
        finally
        {
            $this->inside--;
        }
    }

    function query( $sql, $server = false )
    {
        $this->inside++;
        try
        {
            return parent::query( $sql, $server );
        }
        finally
        {
            $this->inside--;
        }
    }

    /** without the driver's own _id, an object that is never the same twice */
    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->inside++;
        try
        {
            $rows = parent::arrayQuery( $sql, $params, $server );
        }
        finally
        {
            $this->inside--;
        }
        foreach ( is_array( $rows ) ? $rows : array() as $i => $row )
            if ( is_array( $row ) )
                unset( $rows[$i]['_id'] );
        return $rows;
    }

    function aggregate( $table, $pipeline = [] )
    {
        return $this->direct( "SELECT * FROM $table", $pipeline, array(), function () use ( $table, $pipeline ) { return parent::aggregate( $table, $pipeline ); } );
    }

    function find( $table, $conds, $projection = [] )
    {
        return $this->direct( "SELECT * FROM $table", $conds, false, function () use ( $table, $conds, $projection ) { return parent::find( $table, $conds, $projection ); } );
    }

    function findOne( $table, $condition, $server = false )
    {
        return $this->direct( "SELECT * FROM $table", $condition, false, function () use ( $table, $condition, $server ) { return parent::findOne( $table, $condition, $server ); } );
    }

    function count( $table, $conds = array() )
    {
        return $this->direct( "SELECT COUNT(*) FROM $table", $conds, 0, function () use ( $table, $conds ) { return parent::count( $table, $conds ); } );
    }

    function insert( $table, $doc )
    {
        return $this->direct( "INSERT INTO $table", $doc, false, function () use ( $table, $doc ) { return parent::insert( $table, $doc ); } );
    }

    /** an UPDATE when the document is there, or else an INSERT */
    function upsert( $table, $filter, $doc )
    {
        $statement = "INSERT INTO $table";
        if ( !$this->inside && parent::count( $table, $filter ) > 0 )
            $statement = "UPDATE $table";
        return $this->direct( $statement, array( $filter, $doc ), false, function () use ( $table, $filter, $doc ) { return parent::upsert( $table, $filter, $doc ); } );
    }

    function deleteWhere( $table, $filter )
    {
        return $this->direct( "DELETE FROM $table", $filter, false, function () use ( $table, $filter ) { return parent::deleteWhere( $table, $filter ); } );
    }

    function mongoUpdateOne( $table, $filter, $update )
    {
        return $this->direct( "UPDATE $table", array( $filter, $update ), false, function () use ( $table, $filter, $update ) { return parent::mongoUpdateOne( $table, $filter, $update ); } );
    }

    function mongoUpdateMany( $table, $filter, $update )
    {
        return $this->direct( "UPDATE $table", array( $filter, $update ), false, function () use ( $table, $filter, $update ) { return parent::mongoUpdateMany( $table, $filter, $update ); } );
    }

    function mongoDeleteOne( $table, $filter )
    {
        return $this->direct( "DELETE FROM $table", $filter, false, function () use ( $table, $filter ) { return parent::mongoDeleteOne( $table, $filter ); } );
    }

    /** All collections of the kernel with their indexes, as in an installation, without a document */
    public function makeEmpty()
    {
        $kernel = eZDbSchema::read( dirname( __DIR__, 6 ) . '/share/db_schema.dba', true );
        $there = $this->listCollectionNames();
        $missing = array_diff_key( $kernel['schema'], array_flip( $there ) );
        unset( $missing['_info'] );
        $database = $this->getClient()->selectDatabase( $this->DB );
        foreach ( $there as $name )
            if ( strpos( $name, 'system.' ) !== 0 )
                $database->selectCollection( $name )->deleteMany( array() );
        if ( $missing && !eZDbSchema::instance( array( 'instance' => $this, 'type' => 'mongo', 'schema' => $missing ) )->insertSchema( array( 'schema' => true, 'data' => false ) ) )
            throw new RuntimeException( 'The collections could not be made' );
        $this->AutoIncrementFields = array();
        $this->LastSerialIDs = array();
    }
}
