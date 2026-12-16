<?php
/**
 * File containing the expOAuthRotatedToken class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * A refresh token that was rotated, remembered by its hash until it would have expired (ezprest_token_rotated), so
 * that presenting it again is recognised as reuse. See expOAuthRefreshRotation.
 *
 * @since 6.0.15
 */
class expOAuthRotatedToken implements ezcPersistentObject
{
    /** @var string expOAuthRefreshRotation::hash() of the rotated refresh token */
    public $id;

    /** @var string the client the token was issued to */
    public $client_id;

    /** @var int the user the token was issued for */
    public $user_id;

    /** @var int until when the rotation is remembered, a unix timestamp */
    public $expirytime;

    public function setState( array $state )
    {
        foreach ( $state as $attribute => $value )
            $this->$attribute = $value;
    }

    public function getState()
    {
        return array(
            'id' => $this->id,
            'client_id' => $this->client_id,
            'user_id' => $this->user_id,
            'expirytime' => $this->expirytime,
        );
    }
}
