<?php
/**
 * The consent facade kind route: directions on Google Maps from the tag's from and to attributes (addresses or
 * places) and its mode attribute (driving, walking, cycling, transit). Tag map_route.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentRoute implements expCustomTagConsentHandler
{
    /** mode => array( Google Maps directions flag of the frame, travelmode of the link ) */
    const MODES = array( 'driving' => array( 'd', 'driving' ), 'walking' => array( 'w', 'walking' ),
                         'cycling' => array( 'b', 'bicycling' ), 'transit' => array( 'r', 'transit' ) );

    public static function facade( array $values )
    {
        $from = isset( $values['from'] ) ? trim( (string)$values['from'] ) : '';
        $to = isset( $values['to'] ) ? trim( (string)$values['to'] ) : '';
        if ( $from === '' || $to === '' )
            return null;
        $mode = isset( $values['mode'] ) && isset( self::MODES[$values['mode']] ) ? self::MODES[$values['mode']] : self::MODES['driving'];
        return array( 'provider' => 'google_maps', 'provider_name' => 'Google Maps',
                      'frame' => 'https://maps.google.com/maps?saddr=' . rawurlencode( $from ) . '&daddr=' . rawurlencode( $to ) . '&dirflg=' . $mode[0] . '&output=embed',
                      'link' => 'https://www.google.com/maps/dir/?api=1&origin=' . rawurlencode( $from ) . '&destination=' . rawurlencode( $to ) . '&travelmode=' . $mode[1] );
    }
}
