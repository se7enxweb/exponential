<?php
/**
 * File containing the expEncryptionDriver interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * One encryption system of expEncryption (sodium, OpenPGP, SSH keys, X.509 ...). The kernel's drivers and an
 * extension's are listed in encryption.ini [DriverSettings] DriverList[] and DriverClass[<name>].
 *
 * Rules every driver keeps:
 *   - plain text and secret keys only in memory and pipes: a binary is run with proc_open() and fed on stdin, never
 *     through a temporary file;
 *   - availability() never throws; it says whether the driver works here and why not;
 *   - new values are written with the modern defaults, older formats are still read.
 *
 * Payloads are binary; expEncryption wraps them in an expEncryptionEnvelope. $aad is the envelope header, which a
 * driver binds into the payload (the AEAD's associated data, or a hash of it inside the sealed plain text).
 *
 * @since 6.0.15
 * @package kernel
 */
interface expEncryptionDriver
{
    /** @return string the driver's name in envelopes and settings: [a-z0-9_]{1,32} */
    public function name();

    /** @return string the name shown in the administration */
    public function label();

    /**
     * Whether the driver works here.
     *
     * @return array available (bool), native (bool: a PHP extension, not a binary), binary (path or ''), version, reason
     */
    public function availability();

    /** @return string[] what it does: encrypt, decrypt, seal, sign, verify, generate, mime, browser */
    public function capabilities();

    /**
     * The algorithm new values of a purpose get.
     *
     * @param string $purpose encrypt (secret key), seal (to a public key), sign
     * @return string
     */
    public function defaultAlgorithm( $purpose );

    /**
     * @param string $plain
     * @param expEncryptionKey $key
     * @param string $algorithm
     * @param string $aad the envelope header
     * @return string the payload
     * @throws RuntimeException when it cannot encrypt
     */
    public function encrypt( $plain, expEncryptionKey $key, $algorithm, $aad );

    /**
     * @param string $payload
     * @param expEncryptionKey $key
     * @param string $algorithm
     * @param string $aad
     * @return string|null the plain text, null when the key, the header or the payload does not fit
     */
    public function decrypt( $payload, expEncryptionKey $key, $algorithm, $aad );

    /**
     * @param string $data
     * @param expEncryptionKey $key
     * @param string $algorithm
     * @return string a detached signature
     */
    public function sign( $data, expEncryptionKey $key, $algorithm );

    /**
     * @param string $data
     * @param string $signature
     * @param expEncryptionKey $key
     * @param string $algorithm
     * @return bool
     */
    public function verify( $data, $signature, expEncryptionKey $key, $algorithm );

    /**
     * Makes a key; its secret part is only in memory (the key store puts it into expSecrets).
     *
     * @param array $options kind (secret, box, sign), algorithm, label
     * @return expEncryptionKey
     */
    public function generateKey( array $options );

    /**
     * @param expEncryptionKey $key
     * @return string a fingerprint that tells nothing about a secret key
     */
    public function fingerprint( expEncryptionKey $key );
}

?>
