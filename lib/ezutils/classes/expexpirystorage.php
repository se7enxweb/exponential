<?php
/**
 * File containing the expExpiryStorage interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Where eZExpiryHandler keeps the expiry timestamps when they are not in expiry.php: a store shared by every server
 * or function instance (the Valkey cache extension provides one), selected by site.ini [FileSettings]
 * ExpiryStorage=<class>. Empty (the default) keeps expiry.php with its file lock, exactly as before.
 *
 * The class is made with one argument, the path expiry.php would have (eZExpiryHandler::filePath()), so a store
 * keeps the timestamps of each site apart as the files are. Every write is atomic in the store: raise() never lowers
 * a value and increment() never gives the same value twice, so concurrent instances never lose an update.
 * Redmine #16915 (add-valkey-cache-serverless, D6).
 *
 * @since 6.0.15
 * @package lib
 */
interface expExpiryStorage
{
    /**
     * Every timestamp of the scope.
     *
     * @return array name => value; an empty array when the store has none or cannot be reached
     */
    public function load();

    /**
     * Stores each value where it is larger than the stored one (or none is stored).
     *
     * @param array $values name => value
     * @return void
     */
    public function raise( array $values );

    /**
     * Adds one to a counter and returns the new value.
     *
     * @param string $name
     * @return int
     */
    public function increment( $name );

    /**
     * The stored values of the names, read now.
     *
     * @param string[] $names
     * @return array name => value, null for a name that is not stored
     */
    public function values( array $names );

    /**
     * A name of the scope, for messages and for telling scopes apart (the expiry.php path it stands for).
     *
     * @return string
     */
    public function name();
}
