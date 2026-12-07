<?php
/**
 * File containing the expUpgradeStepContentLockTable class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Content edit locks: one new table, nothing existing changes. The table is written only with content.ini
 * [EditLockSettings] Enabled=true (off by default).
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepContentLockTable extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-content-lock-table';
    }

    public function description()
    {
        return 'Content edit locks: the table ezcontentobject_lock (written only with content.ini [EditLockSettings] Enabled=true)';
    }

    public function tables()
    {
        return array( 'ezcontentobject_lock' );
    }
}

?>
