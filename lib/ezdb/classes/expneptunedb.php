<?php
/**
 * File containing the expNeptuneDB class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Neptune driver (DatabaseImplementation=neptune, a data table connection's engine neptune): Amazon Neptune through its openCypher HTTPS endpoint. Database is a name the rows carry (exp_db): one cluster holds one graph. Not tested against Neptune (a service of AWS only).
 * Settings in [NeptuneSettings]; see expGraphDB for how the SQL is answered.
 *
 * @since 6.0.15
 * @package lib
 */
class expNeptuneDB extends expGraphDB
{
    const ENGINE = 'neptune';
    const SETTINGS_GROUP = 'NeptuneSettings';
    const DEFAULT_PORT = 8182;
    const DEFAULT_TLS_PORT = 8182;

    protected static function createStore( expGraphHttp $http, array $settings )
    {
        return new expNeptuneStore( $http, $settings );
    }

    protected static function defaultSettings()
    {
        // Neptune answers over HTTPS
        return array( 'TLS' => 'enabled' ) + expCouchDBDB::DEFAULT_SETTINGS;
    }
}
?>
