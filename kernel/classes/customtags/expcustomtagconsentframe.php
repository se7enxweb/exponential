<?php
/**
 * The consent facade kind frame: any https page from a host in [CustomTagSettings] ConsentFrameHosts[], from the
 * tag's url attribute (tag iframe_embed). The site decides which hosts may be framed; nothing loads before the
 * reader chose to.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentFrame implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        $url = isset( $values['url'] ) ? trim( (string)$values['url'] ) : '';
        if ( !preg_match( '#^https://([A-Za-z0-9.-]{1,253})(?:[:/?\#]|$)#', $url, $m ) || preg_match( '/[\s"<>]/', $url ) )
            return null;
        $host = strtolower( $m[1] );
        return array( 'provider' => 'frame', 'provider_name' => $host, 'frame' => $url, 'link' => $url );
    }
}
