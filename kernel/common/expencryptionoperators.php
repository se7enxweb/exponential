<?php
/**
 * File containing the expEncryptionOperators class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The template operators of the encryption system (expEncryption):
 *
 *   {$text|exp_encrypt}                                  an envelope, with the site key
 *   {$text|exp_encrypt( 'myform:notes', $key_id )}       with a context and a key of its own
 *   {$envelope|exp_decrypt( 'myform:notes' )}            the text for a user with encryption/decrypt (no limitation),
 *                                                        '' for others; the page is then kept out of the caches
 *   {$data|exp_sign}  {$data|exp_sign( $key_id )}        a signature text ($expsig$...)
 *   {$data|exp_verify( $signature )}                     true when the signature is valid
 *   {$attribute|exp_encryption_protected}                whether an object attribute's stored value is encrypted
 *   {def $key = exp_encryption_browser_key()}            the site's public key for encryption in the browser (driver,
 *                                                        key, public_key, algorithm; exp_encryption.js)
 *
 * Every operator runs when the template runs, never when it is compiled (no template hints), and a failure is a
 * notice in the debug output and an empty result, never an error of the page. Content attributes need none of these:
 * their values are decrypted for the user who may see them by the datatypes themselves.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionOperators
{
    /** @var string[] */
    public $Operators = array( 'exp_encrypt', 'exp_decrypt', 'exp_sign', 'exp_verify', 'exp_encryption_protected', 'exp_encryption_browser_key' );

    function operatorList()
    {
        return $this->Operators;
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        $string = function ( $default = '' ) { return array( 'type' => 'string', 'required' => false, 'default' => $default ); };
        return array( 'exp_encrypt' => array( 'context' => $string(), 'key' => $string() ),
                      'exp_decrypt' => array( 'context' => array( 'type' => 'mixed', 'required' => false, 'default' => null ) ),
                      'exp_sign' => array( 'key' => $string() ),
                      'exp_verify' => array( 'signature' => array( 'type' => 'string', 'required' => true, 'default' => '' ) ),
                      'exp_encryption_protected' => array(), 'exp_encryption_browser_key' => array() );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement = false )
    {
        try
        {
            $operatorValue = self::apply( $operatorName, $operatorValue, $namedParameters );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeNotice( "$operatorName: " . $e->getMessage(), __METHOD__ );
            $operatorValue = $operatorName === 'exp_verify' || $operatorName === 'exp_encryption_protected' ? false : '';
        }
    }

    /**
     * The result of an operator (pure but for the service and the current user).
     *
     * @param string $name
     * @param mixed $value
     * @param array $parameters
     * @return mixed
     */
    public static function apply( $name, $value, array $parameters )
    {
        $encryption = expEncryption::instance();
        switch ( $name )
        {
            case 'exp_encrypt':
                $options = array( 'context' => (string)( $parameters['context'] ?? '' ) );
                if ( !empty( $parameters['key'] ) )
                    $options['key'] = (string)$parameters['key'];
                return $encryption->encrypt( (string)$value, $options );
            case 'exp_decrypt':
                if ( !expEncryptionEnvelope::looksLike( $value ) )
                    return '';
                if ( !expEncryptionAccess::canDecryptAny() && !$encryption->isOwn( $value ) )
                {
                    expEncryptionAudit::noteDecrypt( (string)( expEncryptionEnvelope::describe( $value )['context'] ?? '' ), 0, true );
                    return '';
                }
                $options = array();
                if ( isset( $parameters['context'] ) && $parameters['context'] !== null )
                    $options['context'] = (string)$parameters['context'];
                $plain = $encryption->decrypt( $value, $options );
                if ( $plain === null )
                    return '';
                expEncryptionAudit::noteDecrypt( (string)( expEncryptionEnvelope::describe( $value )['context'] ?? '' ), 0 );
                expEncryptionCachePolicy::decryptedShown();
                return $plain;
            case 'exp_sign':
                return $encryption->sign( (string)$value, empty( $parameters['key'] ) ? array() : array( 'key' => (string)$parameters['key'] ) );
            case 'exp_verify':
                return $encryption->verify( (string)$value, (string)( $parameters['signature'] ?? '' ) );
            case 'exp_encryption_protected':
                return $value instanceof eZContentObjectAttribute && expEncryptionContent::isProtected( $value );
            case 'exp_encryption_browser_key':
                return expEncryptionContent::browserKey();
        }
        return '';
    }
}

?>
