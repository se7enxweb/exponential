<?php
/**
 * File containing the expExtraLanguageState class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Whether this installation has more than the 62 languages of ezcontent_language switched on.
 *
 * Kept in the database (ezsite_data) and not in a settings file, because every server and an Exponential Platform on the
 * same database must see the same: a Platform that does not know extra languages refuses to save while it is on.
 *
 * Read only when the list of the languages is read from the database, never by a page that has the list from the cache.
 *
 * @package kernel
 */
class expExtraLanguageState
{
    /** The row in ezsite_data; Exponential Platform reads the same */
    const NAME = 'exp-extra-languages';

    const ENABLED = 'enabled';

    /** Being switched on: a Platform refuses to save already, and no extra language can be added yet */
    const PENDING = 'pending';

    /**
     * A database that does not answer is not the same as "off": the caller must not store what it built without knowing.
     *
     * @throws RuntimeException when the state cannot be read
     * @return string '' while off
     */
    public static function read()
    {
        return self::value( self::NAME );
    }

    /**
     * A value of ezsite_data, '' without the row.
     *
     * @param string $name
     * @throws RuntimeException when the table cannot be read
     * @return string
     */
    public static function value( $name )
    {
        $db = eZDB::instance();
        $error = '';
        try
        {
            if ( $db->databaseName() === 'mongo' )
            {
                $row = $db->findOne( 'ezsite_data', array( 'name' => $name ) );
                $rows = is_array( $row ) ? ( $row ? array( $row ) : array() ) : false;
            }
            else
                $rows = $db->arrayQuery( "SELECT value FROM ezsite_data WHERE name = '" . $db->escapeString( $name ) . "'", array(), eZDBInterface::SERVER_MASTER );
        }
        catch ( eZDBException $e )
        {
            $rows = false;
            $error = ': ' . $e->getMessage();
        }
        if ( !is_array( $rows ) )
            throw new RuntimeException( "$name could not be read from ezsite_data$error" );
        return $rows ? (string)$rows[0]['value'] : '';
    }

    /**
     * @throws RuntimeException when the state cannot be read
     * @return bool
     */
    public static function isEnabled()
    {
        return self::read() === self::ENABLED;
    }
}
