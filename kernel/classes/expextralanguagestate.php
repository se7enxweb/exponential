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

    /** @return string '' while off */
    public static function read()
    {
        try
        {
            $row = eZSiteData::fetchByName( self::NAME );
        }
        catch ( eZDBException $e )
        {
            return '';
        }
        return $row instanceof eZSiteData ? (string)$row->attribute( 'value' ) : '';
    }

    /** @return bool */
    public static function isEnabled()
    {
        return self::read() === self::ENABLED;
    }
}
