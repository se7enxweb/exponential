<?php
/**
 * The consent facade kind map: a place on OpenStreetMap or Google Maps from the tag's latitude, longitude and zoom
 * attributes (and address for Google Maps), the provider from its provider attribute (openstreetmap or
 * google_maps). Tag map.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentMap implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        $point = expCustomTagMediaProviders::point( $values );
        $zoom = isset( $values['zoom'] ) && $values['zoom'] !== null ? max( 1, min( 19, (int)$values['zoom'] ) ) : 14;
        $address = isset( $values['address'] ) ? trim( (string)$values['address'] ) : '';
        $provider = isset( $values['provider'] ) ? (string)$values['provider'] : 'openstreetmap';
        if ( $provider === 'google_maps' )
        {
            if ( !$point && $address === '' )
                return null;
            $query = $address !== '' ? $address : $point[0] . ',' . $point[1];
            return array( 'provider' => 'google_maps', 'provider_name' => 'Google Maps',
                          'frame' => 'https://maps.google.com/maps?q=' . rawurlencode( $query ) . '&z=' . $zoom . '&output=embed',
                          'link' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query ) );
        }
        if ( !$point )
            return null;
        list( $lat, $lon ) = $point;
        $dLon = 360 / pow( 2, $zoom );
        $dLat = $dLon / 2;
        $bbox = implode( ',', array( round( $lon - $dLon, 6 ), round( $lat - $dLat, 6 ), round( $lon + $dLon, 6 ), round( $lat + $dLat, 6 ) ) );
        return array( 'provider' => 'openstreetmap', 'provider_name' => 'OpenStreetMap',
                      'frame' => 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . $lat . '%2C' . $lon,
                      'link' => 'https://www.openstreetmap.org/?mlat=' . $lat . '&mlon=' . $lon . '#map=' . $zoom . '/' . $lat . '/' . $lon );
    }
}
