<?php
/**
 * The consent facade kind embed: one provider of expCustomTagMediaProviders, named by the tag's provider attribute
 * (a select with the provider's id), from the tag's url attribute. Used by the provider tags of the media family
 * (dailymotion_video, spotify_embed, x_post ...).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentEmbed implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        $provider = isset( $values['provider'] ) ? (string)$values['provider'] : '';
        $url = isset( $values['url'] ) ? (string)$values['url'] : '';
        return expCustomTagMediaProviders::resolve( $provider, $url );
    }
}
