<?php
/**
 * File containing the expRqliteDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The rqlite driver: DatabaseImplementation=rqlite in site.ini, a site's database in an rqlite cluster (distributed
 * SQLite over Raft) reached over its HTTP API with PHP's curl extension (or allow_url_fopen).
 *
 * <code>
 * [DatabaseSettings]
 * DatabaseImplementation=rqlite
 * Server=10.0.0.5          any node of the cluster (a follower forwards writes to the leader)
 * Port=4001
 * Database=exponential     a name only: an rqlite cluster holds one database
 * User=                    rqlite's basic auth, when the cluster has an auth file
 * Password=
 *
 * [RqliteSettings]
 * Level=weak               read consistency: none, weak, linearizable or strong
 * </code>
 *
 * The SQL is SQLite's: this is the libSQL driver (expLibSQLDB, the SQLite driver with a remote transport) with
 * rqlite's transport, expRqliteConnection; databaseName() stays "sqlite". What differs from libSQL: rqlite has no
 * interactive transactions, so every statement commits on its own and a ROLLBACK undoes nothing (see
 * expRqliteConnection). The URL, TLS, Timeout and the connection attempts are the [LibSQLSettings] ones.
 *
 * @since 6.0.15
 */
class expRqliteDB extends expLibSQLDB
{
    const PROFILE = 'rqlite';

    protected function newConnection( $url, $token, $timeout )
    {
        if ( $this->GivenConnection !== null )
            return $this->GivenConnection;
        $connection = new expRqliteConnection( $url, $token, $timeout, (string)$this->User );
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'RqliteSettings', 'Level' ) )
            $connection->setLevel( $ini->variable( 'RqliteSettings', 'Level' ) );
        return $connection;
    }

    /// One rqlite cluster holds one database
    function availableDatabases()
    {
        return array( $this->DB );
    }
}
