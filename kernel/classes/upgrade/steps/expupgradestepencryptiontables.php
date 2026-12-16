<?php
/**
 * File containing the expUpgradeStepEncryptionTables class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The kernel's encryption system (expEncryption): three new tables, nothing existing changes. exp_encryption_key (what
 * a key is and its public part; secret parts stay in the secret store), exp_encryption_setting (the "Encrypt" settings
 * of class attributes) and exp_encryption_audit (the audit beside var/log/encryption.log). Created from
 * share/db_schema.dba through the engine's schema handler, so every engine gets them.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepEncryptionTables extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-encryption-tables';
    }

    public function description()
    {
        return 'The encryption system: the tables exp_encryption_key, exp_encryption_setting and exp_encryption_audit (keys, encrypted attributes, audit)';
    }

    public function tables()
    {
        return array( 'exp_encryption_key', 'exp_encryption_setting', 'exp_encryption_audit' );
    }
}

?>
