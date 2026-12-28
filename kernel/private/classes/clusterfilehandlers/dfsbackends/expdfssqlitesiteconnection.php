<?php
/**
 * File containing the expDFSSQLiteSiteConnection and expDFSSQLiteSiteStatement classes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The site's own SQLite connection, with the part of PDO that expDFSFileHandlerSQLiteBackend uses.
 *
 * `exp:cluster:enable` keeps the cluster's tables in the site's database file. While the site's connection is in a
 * transaction (a publish that stores an image), it holds the write lock of that file, and the backend's own
 * connection, in the same process, would wait for it until its busy timeout, DBExecuteRetries times, and then fail:
 * the process waited for itself. For that time the backend sends its statements here, into the site's transaction. The
 * rows of the files are then committed, or rolled back, with the content they belong to.
 *
 * The backend's transactions are savepoints of the site's transaction. Errors are PDOExceptions with SQLite's result
 * code in errorInfo, and values are strings, as the backend's PDO connection gives them.
 *
 * @since 6.0.15
 */
class expDFSSQLiteSiteConnection
{
    const SAVEPOINT = 'exp_dfs';

    /** @var SQLite3 */
    private $connection;

    public function __construct( SQLite3 $connection )
    {
        $this->connection = $connection;
    }

    /**
     * Runs a statement without a result; BEGIN IMMEDIATE, COMMIT and ROLLBACK as a savepoint.
     *
     * @param string $sql
     * @return int the rows it changed
     * @throws PDOException
     */
    public function exec( $sql )
    {
        $statements = array( $sql );
        if ( $sql === 'BEGIN IMMEDIATE' )
            $statements = array( 'SAVEPOINT ' . self::SAVEPOINT );
        elseif ( $sql === 'COMMIT' )
            $statements = array( 'RELEASE ' . self::SAVEPOINT );
        elseif ( $sql === 'ROLLBACK' )
            $statements = array( 'ROLLBACK TO ' . self::SAVEPOINT, 'RELEASE ' . self::SAVEPOINT );
        foreach ( $statements as $statement )
        {
            if ( !@$this->connection->exec( $statement ) )
                throw self::error( $this->connection );
        }
        return $this->connection->changes();
    }

    /**
     * @param string $sql
     * @return expDFSSQLiteSiteStatement
     * @throws PDOException
     */
    public function prepare( $sql )
    {
        $statement = @$this->connection->prepare( $sql );
        if ( !$statement )
            throw self::error( $this->connection );
        return new expDFSSQLiteSiteStatement( $this->connection, $statement );
    }

    /**
     * @param string $sql
     * @return expDFSSQLiteSiteStatement
     * @throws PDOException
     */
    public function query( $sql )
    {
        $statement = $this->prepare( $sql );
        $statement->execute();
        return $statement;
    }

    /**
     * The connection's last error as PDO reports it.
     *
     * @param SQLite3 $connection
     * @return PDOException
     */
    public static function error( SQLite3 $connection )
    {
        $code = $connection->lastErrorCode();
        $message = $connection->lastErrorMsg();
        $e = new PDOException( "SQLSTATE[HY000]: General error: $code $message" );
        $e->errorInfo = array( 'HY000', $code, $message );
        return $e;
    }
}

/**
 * A statement of expDFSSQLiteSiteConnection, with the part of PDOStatement the backend uses. The rows are read when it
 * is executed, so no result stays open in the site's transaction.
 *
 * @since 6.0.15
 */
class expDFSSQLiteSiteStatement
{
    /** @var SQLite3 */
    private $connection;

    /** @var SQLite3Stmt */
    private $statement;

    /** @var array[] the rows not fetched yet, by column number; $names has the names */
    private $rows = array();

    /** @var string[] */
    private $names = array();

    /** @var int */
    private $changed = 0;

    public function __construct( SQLite3 $connection, SQLite3Stmt $statement )
    {
        $this->connection = $connection;
        $this->statement = $statement;
    }

    /**
     * @param string $name
     * @param mixed $value
     * @param int $type PDO::PARAM_INT, PDO::PARAM_NULL or PDO::PARAM_STR
     * @return bool
     */
    public function bindValue( $name, $value, $type = PDO::PARAM_STR )
    {
        $types = array( PDO::PARAM_INT => SQLITE3_INTEGER, PDO::PARAM_NULL => SQLITE3_NULL );
        return $this->statement->bindValue( $name, $value, isset( $types[$type] ) ? $types[$type] : SQLITE3_TEXT );
    }

    /**
     * @return bool
     * @throws PDOException
     */
    public function execute()
    {
        $this->rows = array();
        $this->names = array();
        $this->changed = 0;
        $result = @$this->statement->execute();
        if ( !$result )
            throw expDFSSQLiteSiteConnection::error( $this->connection );
        // PHP has run the statement now; reading the result of a write would run it once more
        if ( !$this->statement->readOnly() )
        {
            $this->changed = $this->connection->changes();
            $this->statement->reset();
            return true;
        }
        for ( $n = 0; $n < $result->numColumns(); $n++ )
            $this->names[] = $result->columnName( $n );
        while ( $row = @$result->fetchArray( SQLITE3_NUM ) )
        {
            foreach ( $row as $n => $value )
                $row[$n] = $value === null ? null : (string)$value;
            $this->rows[] = $row;
        }
        // 101: SQLITE_DONE, the last row was read
        $failed = !in_array( $this->connection->lastErrorCode(), array( 0, 100, 101 ), true );
        $error = $failed ? expDFSSQLiteSiteConnection::error( $this->connection ) : null;
        $result->finalize();
        if ( $error )
            throw $error;
        return true;
    }

    /**
     * @param int $mode PDO::FETCH_ASSOC or PDO::FETCH_NUM
     * @return array|false
     */
    public function fetch( $mode = PDO::FETCH_ASSOC )
    {
        if ( !$this->rows )
            return false;
        $row = array_shift( $this->rows );
        return $mode === PDO::FETCH_NUM ? $row : array_combine( $this->names, $row );
    }

    /**
     * @param int $mode
     * @return array
     */
    public function fetchAll( $mode = PDO::FETCH_ASSOC )
    {
        $all = array();
        while ( ( $row = $this->fetch( $mode ) ) !== false )
            $all[] = $row;
        return $all;
    }

    /** @return int the rows a write changed, 0 for a read, as pdo_sqlite counts */
    public function rowCount()
    {
        return $this->changed;
    }
}
