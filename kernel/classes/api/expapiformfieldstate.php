<?php
/**
 * A datatype whose edit form needs more than the stored data_* columns: it answers the state its edit template reads,
 * for clients that draw the edit form themselves (the API operation editorial.drafts.form, field "state").
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expApiFormFieldState
{
    /**
     * The state of one attribute's edit form: a JSON object of scalars, lists and objects. Never a secret (a password,
     * a key): a datatype whose form shows one answers without it, and a client leaves that form to the PHP design.
     *
     * @return array
     */
    public function apiFormFieldState( eZContentObjectAttribute $attribute );
}
