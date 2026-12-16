<?php
/**
 * File containing the expPersistentStoreHooks interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A persistent object that prepares the values of its row right before eZPersistentObject::storeObject() writes it,
 * and goes back to its working values after: the stored form of a value can differ from the one the code works with
 * (eZContentObjectAttribute stores encrypted values as envelopes and shows them decrypted, expEncryptionContent).
 *
 * storeObject() calls beforePersistentStore() once before it reads any field and afterPersistentStore() once after the
 * row is written, also when writing failed. While between the two, attribute() must answer the stored values.
 *
 * @since 6.0.15
 * @package kernel
 */
interface expPersistentStoreHooks
{
    /**
     * @param array|null $fieldFilters the fields the caller writes (null: all)
     */
    public function beforePersistentStore( $fieldFilters = null );

    /**
     * @param array|null $fieldFilters
     */
    public function afterPersistentStore( $fieldFilters = null );
}

?>
