<?php
/**
 * expExtraLanguageURLAliasTest through the MongoDB branches of the kernel: a stand-in that has the calls of eZMongoDB and
 * keeps the documents in SQLite, so the same tests and rules apply. As MongoDB it does not match a number with a text:
 * a number column asked for with a text fails the test. The pipelines themselves run on a real MongoDB in the workflow.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/urlalias/expExtraLanguageURLAliasMongoTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expExtraLanguageURLAliasTest.php';

class expExtraLanguageURLAliasMongoTestDB extends expExtraLanguageURLAliasTestDB
{
    const TEXTS = array( 'action', 'action_type', 'text', 'text_md5', 'name', 'value', 'locale' );

    public $started = false;

    function databaseName()
    {
        return $this->started ? 'mongo' : parent::databaseName();
    }

    function setError()
    {
        $this->ErrorMessage = '';
    }

    private function value( $column, $value )
    {
        if ( is_string( $value ) !== in_array( $column, self::TEXTS, true ) )
            throw new LogicException( "$column is compared with " . var_export( $value, true ) );
        return is_string( $value ) ? "'" . $this->escapeString( $value ) . "'" : (string)(int)$value;
    }

    private function where( array $match )
    {
        $terms = array( '1 = 1' );
        foreach ( $match as $column => $condition )
        {
            if ( $column === '$or' )
            {
                $terms[] = '( ' . implode( ' OR ', array_map( array( $this, 'where' ), $condition ) ) . ' )';
                continue;
            }
            if ( $column === '$expr' )
            {
                $terms[] = '( lang_mask & ' . (int)$condition['$gt'][0]['$bitAnd'][1] . ' ) > 0';
                continue;
            }
            foreach ( is_array( $condition ) ? $condition : array( '$eq' => $condition ) as $operator => $value )
            {
                $list = in_array( $operator, array( '$in', '$nin' ), true ) ? implode( ', ', array_map( function ( $one ) use ( $column ) { return $this->value( $column, $one ); }, $value ) ) : '';
                switch ( $operator )
                {
                    case '$eq': $terms[] = "$column = " . $this->value( $column, $value ); break;
                    case '$ne': $terms[] = "$column <> " . $this->value( $column, $value ); break;
                    case '$in': $terms[] = "$column IN ( $list )"; break;
                    case '$nin': $terms[] = "$column NOT IN ( $list )"; break;
                    case '$bitsAnySet': $terms[] = "( $column & " . (int)$value . ' ) <> 0'; break;
                    case '$regex':
                        $text = stripslashes( ltrim( $value, '^' ) );
                        $terms[] = "$column LIKE '" . ( $value[0] === '^' ? '' : '%' ) . $this->escapeString( $text ) . "%'";
                        break;
                    case '$options': break;
                    default: throw new LogicException( "$operator is not known here" );
                }
            }
        }
        return '( ' . implode( ' AND ', $terms ) . ' )';
    }

    function aggregate( $table, $pipeline = array() )
    {
        $match = array();
        $order = array();
        $offset = 0;
        $limit = -1;
        $columns = '*';
        foreach ( $pipeline as $stage )
            foreach ( $stage as $name => $value )
                switch ( $name )
                {
                    case '$match': $match[] = $this->where( $value ); break;
                    case '$sort':
                        foreach ( $value as $column => $direction )
                            $order[] = $column . ( $direction < 0 ? ' DESC' : ' ASC' );
                        break;
                    case '$skip': $offset = (int)$value; break;
                    case '$limit':
                        if ( $value <= 0 )
                            throw new LogicException( '$limit takes a positive number' );
                        $limit = (int)$value;
                        break;
                    case '$project': $columns = implode( ', ', array_keys( array_filter( $value ) ) ) ?: '*'; break;
                    case '$count': $columns = "COUNT(*) AS $value"; break;
                    case '$group': $columns = 'DISTINCT ' . substr( $value['_id'], 1 ) . ' AS _id'; break;
                    default: throw new LogicException( "$name is not known here" );
                }
        $rows = $this->arrayQuery( "SELECT $columns FROM $table WHERE " . implode( ' AND ', $match ?: array( '1 = 1' ) ) . ( $order ? ' ORDER BY ' . implode( ', ', $order ) : '' ) . " LIMIT $limit OFFSET $offset" );
        // $count gives no document for nothing
        return isset( $rows[0]['count'] ) && (int)$rows[0]['count'] === 0 ? array() : $rows;
    }

    /** no objects here */
    function find( $table, $filter = array(), $options = array() )
    {
        return array();
    }

    /** as eZMongoDB: false and a message, no exception */
    private function write( $sql )
    {
        try
        {
            return $this->query( $sql );
        }
        catch ( eZDBException $e )
        {
            $this->ErrorMessage = 'not written';
            return false;
        }
    }

    private function row( array $row )
    {
        $values = array();
        foreach ( $row as $column => $value )
            $values[$column] = $this->value( $column, $value );
        return $values;
    }

    function insert( $table, $row )
    {
        $values = $this->row( $row );
        return $this->write( "INSERT INTO $table ( " . implode( ', ', array_keys( $values ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' );
    }

    function upsert( $table, $key, $row )
    {
        if ( $this->arrayQuery( "SELECT * FROM $table WHERE " . $this->where( $key ) ) )
            return $this->mongoUpdateMany( $table, $key, array( '$set' => $row ) );
        return $this->insert( $table, $row + $key );
    }

    function mongoUpdateOne( $table, $filter, $update )
    {
        return $this->mongoUpdateMany( $table, $filter, $update );
    }

    function mongoUpdateMany( $table, $filter, $update )
    {
        $set = array();
        foreach ( $this->row( $update['$set'] ) as $column => $value )
            $set[] = "$column = $value";
        return $this->write( "UPDATE $table SET " . implode( ', ', $set ) . ' WHERE ' . $this->where( $filter ) );
    }

    function deleteWhere( $table, $filter )
    {
        return $this->write( "DELETE FROM $table WHERE " . $this->where( $filter ) );
    }

    function nextAtomicID( $counterName, $seedTable = null, $seedColumn = 'id' )
    {
        $this->query( 'INSERT INTO ezurlalias_ml_incr ( id ) VALUES ( NULL )' );
        return (int)$this->arrayQuery( 'SELECT MAX( id ) AS id FROM ezurlalias_ml_incr' )[0]['id'];
    }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class expExtraLanguageURLAliasMongoTest extends expExtraLanguageURLAliasTest
{
    protected function setUp(): void
    {
        if ( expLanguageTestDatabase::server() )
            $this->markTestSkipped( 'MongoDB on the tables of SQLite; the server itself is asked by the parent class' );
        parent::setUp();
    }

    const DATABASE = 'expExtraLanguageURLAliasMongoTestDB';

    /** eZURLAliasML::storePath() leaves it its id on MongoDB, so the page is shown there: as without extra languages */
    const FORMER_IN_THE_SAME_PLACE = '61';

    protected function start()
    {
        $this->db->started = true;
    }
}
