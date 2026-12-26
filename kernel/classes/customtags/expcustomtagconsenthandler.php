<?php
/**
 * A kind of consent facade for third-party custom tags (content.ini [CustomTagSettings] ConsentHandlers[<kind>]=<class>,
 * a tag uses it with Consent=<kind>). The kernel brings the kind video (expCustomTagConsentVideo); an extension adds
 * maps, social posts or anything else that loads from another site by implementing this interface.
 *
 * The frame address it returns is loaded only when its host is in [CustomTagSettings] ConsentFrameHosts[], and only
 * after the reader chose to load it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expCustomTagConsentHandler
{
    /**
     * What the placeholder shows and what the button loads, from the tag's typed attribute values.
     *
     * @param array $values attribute name => typed value
     * @return array|null array( 'provider' => <id>, 'provider_name' => <name shown>, 'frame' => <https URL loaded on
     *                    consent>, 'link' => <https URL of the content on the provider's site> ), null when the
     *                    values name nothing this kind can show
     */
    public static function facade( array $values );
}
