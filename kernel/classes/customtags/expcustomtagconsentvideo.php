<?php
/**
 * The consent facade kind video: YouTube (loaded from youtube-nocookie.com) and Vimeo (with dnt=1), from the tag's
 * url attribute and its optional start attribute (seconds).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsentVideo implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        $video = expCustomTagConsent::video( isset( $values['url'] ) ? (string)$values['url'] : '', isset( $values['start'] ) ? (int)$values['start'] : 0 );
        if ( !$video )
            return null;
        return $video + array( 'provider_name' => expCustomTagConsent::PROVIDERS[$video['provider']] );
    }
}
