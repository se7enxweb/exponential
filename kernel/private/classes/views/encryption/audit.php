<?php
/**
 * The encryption/audit view: the audit of the kernel's encryption system (exp_encryption_audit, newest first), filtered
 * by operation and paged with view parameters (/(operation)/decrypt/(offset)/50). Policy encryption/audit. The audit
 * holds no value, key or envelope; addresses are hashed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Encryption
{

class Audit extends \Exponential\Runnable\ModuleView
{
    const LIMIT = 50;

    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $operation = isset( $Params['Operation'] ) && preg_match( '/^[a-z.]{1,32}$/', (string)$Params['Operation'] ) ? (string)$Params['Operation'] : '';
        $offset = isset( $Params['Offset'] ) ? max( 0, (int)$Params['Offset'] ) : 0;
        $installed = \expEncryption::tableExists( \expEncryptionAuditRecord::TABLE );
        $conditions = $operation === '' ? null : array( 'operation' => $operation );
        $rows = array();
        $total = 0;
        if ( $installed )
        {
            $total = \expEncryptionAuditRecord::fetchCount( $conditions );
            foreach ( \expEncryptionAuditRecord::fetchList( $conditions, $offset, self::LIMIT ) as $record )
            {
                $details = json_decode( (string)$record->attribute( 'details' ), true );
                $parts = array();
                foreach ( is_array( $details ) ? $details : array() as $name => $value )
                    $parts[] = $name . '=' . ( is_bool( $value ) ? ( $value ? 'yes' : 'no' ) : (string)$value );
                $rows[] = array( 'created' => (int)$record->attribute( 'created' ), 'user_id' => (int)$record->attribute( 'user_id' ),
                                 'siteaccess' => (string)$record->attribute( 'siteaccess' ), 'operation' => (string)$record->attribute( 'operation' ),
                                 'result' => (string)$record->attribute( 'result' ), 'driver' => (string)$record->attribute( 'driver' ),
                                 'key_id' => (string)$record->attribute( 'key_id' ), 'context' => (string)$record->attribute( 'context' ),
                                 'object_id' => (int)$record->attribute( 'object_id' ), 'count' => (int)$record->attribute( 'item_count' ),
                                 'details' => implode( ', ', $parts ) );
            }
        }
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'rows', $rows );
        $tpl->setVariable( 'total', $total );
        $tpl->setVariable( 'offset', $offset );
        $tpl->setVariable( 'limit', self::LIMIT );
        $tpl->setVariable( 'operation', $operation );
        $tpl->setVariable( 'installed', $installed );
        $tpl->setVariable( 'operations', array( 'decrypt', 'decrypt.refused', 'encrypt', 'key.generate', 'key.import', 'key.export', 'key.status',
                                                'attribute.settings', 'reencrypt', 'selftest', 'backup.confirmed' ) );
        $tpl->setVariable( 'log_file', 'var/log/' . \expEncryptionAudit::logFile() );
        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:encryption/audit.tpl' );
        $Result['path'] = array( array( 'url' => 'setup/menu', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Setup' ) ),
                                 array( 'url' => 'encryption/setup', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Encryption' ) ),
                                 array( 'url' => false, 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Audit' ) ) );
        return $Result;
    }
}

}
?>
