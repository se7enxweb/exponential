<?php
/**
 * A database handler that runs nothing and only escapes, for the tests of SQL builders (eZContentPermissionSQLTest,
 * eZContentNodePathConditionTest). Set with eZDB::setInstance() and put back after the test.
 *
 * Given a PDO connection ($pdo), arrayQuery() runs its statement there and answers with the rows, as the
 * builders read them (the state ids of a StateGroup limitation); without one it fails, as eZNullDB does.
 * Every statement it is asked for is kept in $queries.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

class eZContentPermissionSQLTestDB extends eZNullDB
{
    /** @var PDO|null */
    public $pdo;

    /** @var string[] */
    public $queries = array();

    public function __construct( $pdo = null )
    {
        $this->pdo = $pdo;
    }

    function escapeString( $str )
    {
        return addslashes( $str );
    }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->queries[] = $sql;
        if ( !$this->pdo )
        {
            return false;
        }
        return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );
    }
}
