<?php
/**
 * The encryption/setup view (Setup > Encryption, doc/eng-us/guides/encryption): the state of the kernel's encryption
 * system (tables, secret store, drivers found here), its keys, the class attributes stored encrypted, the self-test,
 * making a key, retiring one, and acknowledging the notice to back up the secret store's key. Policy
 * encryption/manage. Values, secret parts and envelopes are never shown.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Encryption
{

class Setup extends \Exponential\Runnable\ModuleView
{
    const KINDS = array( 'secret', 'box', 'sign' );

    public function run( array $scope )
    {
        $http = \eZHTTPTool::instance();
        $isPost = strtoupper( (string)\eZSys::serverVariable( 'REQUEST_METHOD', true ) ) === 'POST';
        $encryption = \expEncryption::instance();
        $messages = array();
        $checks = array();

        if ( $isPost && $http->hasPostVariable( 'InstallTablesButton' ) )
        {
            $log = array();
            $ok = \expKernelTableSchema::install( array( 'exp_secret', 'exp_encryption_key', 'exp_encryption_setting', 'exp_encryption_audit' ), null, null, $log );
            \expKernelTableSchema::reset();
            $messages[] = array( 'kind' => $ok ? 'ok' : 'bad', 'text' => $ok ? \ezpI18n::tr( 'design/admin/encryption', 'The tables were created.' ) : implode( '; ', $log ) );
        }
        elseif ( $isPost && $http->hasPostVariable( 'SelfTestButton' ) )
        {
            $checks = $encryption->selfTest();
        }
        elseif ( $isPost && $http->hasPostVariable( 'GenerateKeyButton' ) )
        {
            $driver = (string)$http->postVariable( 'KeyDriver', 'sodium' );
            $kind = (string)$http->postVariable( 'KeyKind', 'secret' );
            $label = mb_substr( trim( (string)$http->postVariable( 'KeyLabel', '' ) ), 0, 120 );
            if ( !in_array( $kind, self::KINDS, true ) || $encryption->registry()->get( $driver ) === null )
                $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Choose a driver and a kind of key.' ) );
            else
            {
                try
                {
                    $key = $encryption->generateKey( $driver, $kind, array( 'label' => $label ) );
                    $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key %id was made. Its secret part is in the secret store: back up the secret store key with the database.', null, array( '%id' => $key->id ) ) );
                }
                catch ( \Throwable $e )
                {
                    $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key could not be made: %reason', null, array( '%reason' => $e->getMessage() ) ) );
                }
            }
        }
        elseif ( $isPost && $http->hasPostVariable( 'RetireKeyButton' ) )
        {
            $ids = array_keys( (array)$http->postVariable( 'RetireKeyButton' ) );
            $id = isset( $ids[0] ) ? (string)$ids[0] : '';
            $confirmed = $http->hasPostVariable( 'ConfirmRetire' ) ? (array)$http->postVariable( 'ConfirmRetire' ) : array();
            if ( $id !== '' && isset( $confirmed[$id] ) && $encryption->keyStore()->setStatus( $id, \expEncryptionKey::STATUS_RETIRED ) )
            {
                \expEncryptionAudit::record( 'key.status', array( 'key' => $id, 'details' => array( 'status' => 'retired' ) ) );
                $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key %id is retired: it still decrypts what it encrypted, nothing new is encrypted with it.', null, array( '%id' => $id ) ) );
            }
            else
                $messages[] = array( 'kind' => 'warn', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Tick the box beside the key to retire it.' ) );
        }
        elseif ( $isPost && $http->hasPostVariable( 'BackupDoneButton' ) )
        {
            \expEncryption::noteBackup( null );
            \expEncryptionAudit::record( 'backup.confirmed', array() );
            $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Noted: the secret store key is backed up.' ) );
        }

        $status = $encryption->status();
        $attributes = array();
        foreach ( $status['encrypted_attributes'] as $id )
        {
            $classAttribute = \eZContentClassAttribute::fetch( $id );
            $settings = \expEncryptionAttributeSettings::forClassAttribute( $id );
            $class = $classAttribute ? \eZContentClass::fetch( $classAttribute->attribute( 'contentclass_id' ) ) : null;
            $attributes[] = array( 'id' => (int)$id, 'name' => $classAttribute ? (string)$classAttribute->attribute( 'name' ) : '',
                                   'identifier' => $classAttribute ? (string)$classAttribute->attribute( 'identifier' ) : '',
                                   'class_id' => $class ? (int)$class->attribute( 'id' ) : 0, 'class_name' => $class ? (string)$class->attribute( 'name' ) : '',
                                   'search' => $settings['search'] );
        }
        $drivers = array();
        foreach ( $status['drivers'] as $name => $driver )
            $drivers[] = array( 'name' => (string)$name ) + $driver + array( 'capability_list' => implode( ', ', (array)$driver['capabilities'] ) );

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'status', $status );
        $tpl->setVariable( 'drivers', $drivers );
        $tpl->setVariable( 'keys', $status['keys'] );
        $tpl->setVariable( 'attributes', $attributes );
        $tpl->setVariable( 'checks', $checks );
        $tpl->setVariable( 'checks_failed', count( array_filter( $checks, function ( $c ) { return !$c['ok']; } ) ) );
        $tpl->setVariable( 'messages', $messages );
        $tpl->setVariable( 'tables_ok', !in_array( false, $status['tables'], true ) && $status['secret_store']['installed'] );
        $tpl->setVariable( 'kinds', self::KINDS );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:encryption/setup.tpl' );
        $Result['path'] = array( array( 'url' => 'setup/menu', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Setup' ) ),
                                 array( 'url' => false, 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Encryption' ) ) );
        return $Result;
    }
}

}
?>
