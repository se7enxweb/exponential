<?php
/**
 * The consent facade kind street_view: Google Street View at the tag's latitude and longitude, looking in the
 * direction of its heading attribute (degrees). Tag street_view.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentStreetView implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        $point = expCustomTagMediaProviders::point( $values );
        if ( !$point )
            return null;
        list( $lat, $lon ) = $point;
        $heading = isset( $values['heading'] ) ? ( (int)$values['heading'] % 360 + 360 ) % 360 : 0;
        return array( 'provider' => 'google_maps', 'provider_name' => 'Google Maps',
                      'frame' => 'https://maps.google.com/maps?layer=c&cbll=' . $lat . ',' . $lon . '&cbp=11,' . $heading . ',0,0,0&output=svembed',
                      'link' => 'https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' . $lat . '%2C' . $lon . '&heading=' . $heading );
    }
}
