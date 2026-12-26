<?php
/**
 * The consent facade kind weather: a Windy weather map around the tag's latitude and longitude, with the layer of
 * its layer attribute (wind, rain, temp, clouds). Tag weather_widget.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentWeather implements expCustomTagConsentHandler
{
    const LAYERS = array( 'wind', 'rain', 'temp', 'clouds' );

    public static function facade( array $values )
    {
        $point = expCustomTagMediaProviders::point( $values );
        if ( !$point )
            return null;
        list( $lat, $lon ) = $point;
        $zoom = isset( $values['zoom'] ) && $values['zoom'] !== null ? max( 3, min( 11, (int)$values['zoom'] ) ) : 7;
        $layer = isset( $values['layer'] ) && in_array( $values['layer'], self::LAYERS, true ) ? $values['layer'] : 'wind';
        return array( 'provider' => 'windy', 'provider_name' => 'Windy',
                      'frame' => 'https://embed.windy.com/embed.html?type=map&location=coordinates&metricWind=default&metricTemp=default&zoom=' . $zoom .
                                 '&overlay=' . $layer . '&product=ecmwf&level=surface&lat=' . $lat . '&lon=' . $lon . '&detailLat=' . $lat . '&detailLon=' . $lon . '&marker=true',
                      'link' => 'https://www.windy.com/?' . $layer . ',' . $lat . ',' . $lon . ',' . $zoom );
    }
}
