<?php
/**
 * File containing the expEncryptionKmsProvider interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * An external key management service or HSM (HashiCorp Vault transit, a cloud KMS, PKCS#11) that keeps the secret
 * parts of expEncryption's keys wrapped: with encryption.ini [KeySettings] KmsProvider=<class>, the key store hands
 * every new secret part to wrap() and keeps only the wrapped form in the secret store; unwrap() gives it back when an
 * operation needs it. A key made before the provider was set stays as it is.
 *
 * The kernel brings expEncryptionKmsCommandProvider (any tool that wraps stdin to stdout); an extension adds its own
 * class implementing this interface.
 *
 * @since 6.0.15
 * @package kernel
 */
interface expEncryptionKmsProvider
{
    /** @return string a short name, kept with every wrapped secret: [a-z0-9_]{1,32} */
    public function name();

    /** @return array available (bool), reason */
    public function availability();

    /**
     * @param string $secret the secret part (binary)
     * @param string $keyID the key it belongs to (bound in where the service allows it)
     * @return string the wrapped form (text)
     */
    public function wrap( $secret, $keyID );

    /**
     * @param string $wrapped
     * @param string $keyID
     * @return string|null the secret part, null when the service refuses or is not reachable
     */
    public function unwrap( $wrapped, $keyID );
}

?>
