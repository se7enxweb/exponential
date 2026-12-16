<?php
/**
 * The encryption/userkeys view: the public keys of the signed-in user (OpenPGP, SSH, X.509 certificates), which mail
 * and values for them are encrypted to (owner user:<id>). Adding one from its text, revoking one. Policy
 * encryption/userkeys. Only public keys: a secret key pasted here is refused, never stored.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Encryption
{

class UserKeys extends \Exponential\Runnable\ModuleView
{
    const DRIVERS = array( 'openpgp', 'ssh', 'x509' );

    public function run( array $scope )
    {
        $http = \eZHTTPTool::instance();
        $isPost = strtoupper( (string)\eZSys::serverVariable( 'REQUEST_METHOD', true ) ) === 'POST';
        $encryption = \expEncryption::instance();
        $user = \eZUser::currentUser();
        $owner = 'user:' . (int)$user->id();
        $messages = array();

        if ( $isPost && $http->hasPostVariable( 'AddKeyButton' ) )
        {
            $driverName = (string)$http->postVariable( 'KeyDriver', '' );
            $text = trim( (string)$http->postVariable( 'KeyText', '' ) );
            $driver = in_array( $driverName, self::DRIVERS, true ) ? $encryption->registry()->get( $driverName ) : null;
            if ( preg_match( '/PRIVATE KEY|SECRET KEY/i', $text ) )
                $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'That is a private key. Paste only the public key; keep the private key to yourself.' ) );
            elseif ( $driver === null || !method_exists( $driver, 'importPublicKey' ) || $text === '' )
                $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Choose the kind of key and paste its public part.' ) );
            else
            {
                try
                {
                    $key = $driver->importPublicKey( $text, $owner );
                    $key->label = mb_substr( trim( (string)$http->postVariable( 'KeyLabel', '' ) ), 0, 120 ) ?: $key->label;
                    if ( $encryption->keyStore()->add( $key ) )
                    {
                        \expEncryptionAudit::record( 'key.import', array( 'driver' => $driverName, 'key' => $key->id, 'details' => array( 'owner' => $owner, 'via' => 'profile' ) ) );
                        $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key %id was added.', null, array( '%id' => $key->id ) ) );
                    }
                    else
                        $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key could not be kept.' ) );
                }
                catch ( \Throwable $e )
                {
                    $messages[] = array( 'kind' => 'bad', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'Not a public key of that kind.' ) );
                }
            }
        }
        elseif ( $isPost && $http->hasPostVariable( 'RevokeKeyButton' ) )
        {
            $ids = array_keys( (array)$http->postVariable( 'RevokeKeyButton' ) );
            $id = isset( $ids[0] ) ? (string)$ids[0] : '';
            $key = $id !== '' ? $encryption->keyStore()->get( $id ) : null;
            if ( $key !== null && $key->owner === $owner && $encryption->keyStore()->setStatus( $id, \expEncryptionKey::STATUS_REVOKED ) )
            {
                \expEncryptionAudit::record( 'key.status', array( 'key' => $id, 'details' => array( 'status' => 'revoked', 'owner' => $owner ) ) );
                $messages[] = array( 'kind' => 'ok', 'text' => \ezpI18n::tr( 'design/admin/encryption', 'The key %id was revoked: nothing is encrypted to it any more.', null, array( '%id' => $id ) ) );
            }
        }

        $keys = array();
        foreach ( $encryption->keyStore()->installed() ? $encryption->keyStore()->all() : array() as $key )
        {
            if ( $key->owner === $owner )
                $keys[] = $key->describe();
        }
        $drivers = array();
        foreach ( self::DRIVERS as $name )
        {
            $driver = $encryption->registry()->get( $name );
            if ( $driver !== null )
                $drivers[] = array( 'name' => $name, 'label' => $driver->label() );
        }
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'keys', $keys );
        $tpl->setVariable( 'drivers', $drivers );
        $tpl->setVariable( 'messages', $messages );
        $tpl->setVariable( 'installed', $encryption->keyStore()->installed() );
        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:encryption/userkeys.tpl' );
        $Result['path'] = array( array( 'url' => false, 'text' => \ezpI18n::tr( 'design/admin/encryption', 'My encryption keys' ) ) );
        return $Result;
    }
}

}
?>
