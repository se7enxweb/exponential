<?php
/**
 * File containing the expEncryptionMailer class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Encrypted mail of the encryption system: a mail's text sent as PGP/MIME (RFC 3156, multipart/encrypted with an
 * OpenPGP message to every receiver's key) or S/MIME (application/pkcs7-mime, enveloped-data, AES-256, to every
 * receiver's certificate), the same way through every transport (SMTP, sendmail, file).
 *
 *   $keys = expEncryptionMailer::keysFor( array( 'alice@example.com' ), 'pgpmime' );   // email => key or null
 *   if ( !in_array( null, $keys, true ) )
 *       expEncryptionMailer::protect( $mail, $text, 'text/plain', 'pgpmime', array_values( $keys ) );
 *
 * A receiver's key: a public key of the user with that e-mail address (owner user:<id>, exp:encryption:keys:import or
 * the profile), or one named in encryption.ini [MailSettings] RecipientKeys[<e-mail>]=<key id>. A receiver without a
 * key gets the fallback of [MailSettings] MissingKeyFallback (expEncryptionContent::outgoing()).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionMailer
{
    const PGPMIME = 'pgpmime';
    const SMIME = 'smime';

    /**
     * The mail format of the settings: pgpmime (default) or smime.
     *
     * @return string
     */
    public static function format()
    {
        $format = (string)expEncryption::setting( 'MailSettings', 'Format', self::PGPMIME );
        return $format === self::SMIME ? self::SMIME : self::PGPMIME;
    }

    /**
     * The key of each receiver for a format.
     *
     * @param string[] $emails
     * @param string $format pgpmime or smime
     * @return array email => expEncryptionKey|null
     */
    public static function keysFor( array $emails, $format )
    {
        $driver = $format === self::SMIME ? expEncryptionX509Driver::NAME : expEncryptionOpenPGPDriver::NAME;
        $store = expEncryption::instance()->keyStore();
        $configured = expEncryption::setting( 'MailSettings', 'RecipientKeys', array() );
        $result = array();
        foreach ( $emails as $email )
        {
            $email = strtolower( trim( (string)$email ) );
            if ( $email === '' )
                continue;
            $found = null;
            if ( is_array( $configured ) && isset( $configured[$email] ) )
            {
                $key = $store->get( (string)$configured[$email] );
                if ( $key !== null && $key->driver === $driver && $key->isActive() )
                    $found = $key;
            }
            if ( $found === null && class_exists( 'eZUser' ) )
            {
                try
                {
                    $user = eZUser::fetchByEmail( $email );
                }
                catch ( Throwable $e )
                {
                    // no database to ask: the receiver has no key here
                    $user = null;
                }
                if ( $user instanceof eZUser )
                {
                    $owner = 'user:' . (int)$user->id();
                    foreach ( $store->all() as $key )
                    {
                        if ( $key->owner === $owner && $key->driver === $driver && $key->isActive()
                             && in_array( $key->kind, array( expEncryptionKey::KIND_PUBLIC, expEncryptionKey::KIND_BOX ), true ) )
                            $found = $key;
                    }
                }
            }
            $result[$email] = $found;
        }
        return $result;
    }

    /**
     * The MIME entity of a text: its headers and body, what the encryption wraps.
     *
     * @param string $text
     * @param string $type text/plain or text/html
     * @return string
     */
    public static function entity( $text, $type = 'text/plain' )
    {
        $type = preg_match( '#^text/[a-z0-9.+-]+$#', (string)$type ) ? (string)$type : 'text/plain';
        $text = preg_replace( "/\r\n|\r|\n/", "\r\n", (string)$text );
        return "Content-Type: $type; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split( base64_encode( $text ), 76, "\r\n" );
    }

    /**
     * The body and content type of a PGP/MIME message (RFC 3156).
     *
     * @param string $entity
     * @param expEncryptionKey[] $keys
     * @return array content_type, parameters, boundary, body
     */
    public static function pgpMime( $entity, array $keys )
    {
        $driver = expEncryption::instance()->registry()->get( expEncryptionOpenPGPDriver::NAME );
        if ( !$driver instanceof expEncryptionOpenPGPDriver )
            throw new RuntimeException( 'expEncryptionMailer: the OpenPGP driver is not configured' );
        $armored = $driver->encryptMessage( $entity, $keys );
        $boundary = 'exp-pgp-' . bin2hex( random_bytes( 12 ) );
        $nl = "\n";
        $body = 'This is an OpenPGP/MIME encrypted message (RFC 4880 and 3156)' . $nl
              . '--' . $boundary . $nl
              . 'Content-Type: application/pgp-encrypted' . $nl
              . 'Content-Description: PGP/MIME version identification' . $nl . $nl
              . 'Version: 1' . $nl . $nl
              . '--' . $boundary . $nl
              . 'Content-Type: application/octet-stream; name="encrypted.asc"' . $nl
              . 'Content-Description: OpenPGP encrypted message' . $nl
              . 'Content-Disposition: inline; filename="encrypted.asc"' . $nl . $nl
              . rtrim( $armored ) . $nl . $nl
              . '--' . $boundary . '--' . $nl;
        return array( 'content_type' => 'multipart/encrypted', 'parameters' => array( 'protocol' => 'application/pgp-encrypted' ),
                      'boundary' => $boundary, 'body' => $body );
    }

    /**
     * The body and content type of an S/MIME enveloped message.
     *
     * @param string $entity
     * @param expEncryptionKey[] $keys
     * @return array content_type, parameters, encoding, disposition, body
     */
    public static function smime( $entity, array $keys )
    {
        $driver = expEncryption::instance()->registry()->get( expEncryptionX509Driver::NAME );
        if ( !$driver instanceof expEncryptionX509Driver )
            throw new RuntimeException( 'expEncryptionMailer: the X.509 driver is not configured' );
        $made = $driver->smimeEncrypt( $entity, $keys );
        return array( 'content_type' => 'application/pkcs7-mime', 'parameters' => array( 'smime-type' => 'enveloped-data', 'name' => 'smime.p7m' ),
                      'encoding' => 'base64', 'disposition' => 'attachment; filename="smime.p7m"', 'body' => $made['body'] );
    }

    /**
     * Encrypts a mail: its body becomes the PGP/MIME or S/MIME message of the text, for every given key.
     *
     * @param eZMail $mail
     * @param string $text
     * @param string $type text/plain or text/html
     * @param string $format pgpmime or smime
     * @param expEncryptionKey[] $keys
     */
    public static function protect( eZMail $mail, $text, $type, $format, array $keys )
    {
        $entity = self::entity( $text, $type );
        if ( $format === self::SMIME )
        {
            $message = self::smime( $entity, $keys );
            $mail->setContentType( $message['content_type'], false, $message['encoding'], $message['disposition'] );
            $mail->setContentTypeParameters( $message['parameters'] );
        }
        else
        {
            $message = self::pgpMime( $entity, $keys );
            $mail->setContentType( $message['content_type'], false, '7bit', 'inline', $message['boundary'] );
            $mail->setContentTypeParameters( $message['parameters'] );
        }
        $mail->setBody( $message['body'] );
        expEncryptionAudit::record( 'mail.encrypt', array( 'driver' => $format === self::SMIME ? 'x509' : 'openpgp', 'count' => count( $keys ),
                                                           'details' => array( 'format' => $format ) ) );
    }

    /**
     * Encrypts a rendered mail for its receivers when every one has a key, else leaves it as rendered (with the
     * notice of expEncryptionContent::outgoing()).
     *
     * @param eZMail $mail
     * @param callable $renderPlain renders the mail's text with the values themselves
     * @param string $type
     * @return bool whether the mail was encrypted
     */
    public static function protectIfPossible( eZMail $mail, $renderPlain, $type = 'text/plain' )
    {
        $emails = array();
        foreach ( array( $mail->receiverElements(), $mail->ccElements(), $mail->bccElements() ) as $elements )
        {
            foreach ( (array)$elements as $element )
            {
                if ( isset( $element['email'] ) )
                    $emails[] = (string)$element['email'];
            }
        }
        if ( !$emails )
            return false;
        $format = self::format();
        try
        {
            $keys = self::keysFor( $emails, $format );
            if ( !$keys || in_array( null, $keys, true ) )
                return false;
            $text = expEncryptionAccess::asSystem( $renderPlain );
            self::protect( $mail, (string)$text, $type, $format, array_values( $keys ) );
            return true;
        }
        catch ( Throwable $e )
        {
            eZDebug::writeWarning( 'The mail was not encrypted, it goes out with the notice: ' . $e->getMessage(), __METHOD__ );
            return false;
        }
    }
}

?>
