<?php
/**
 * @description The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute
 * @alias exp:encryption:status
 * @alias exp:encryption:selftest
 * @alias exp:encryption:keys:list
 * @alias exp:encryption:keys:generate
 * @alias exp:encryption:encrypt
 * @alias exp:encryption:decrypt
 * @alias exp:encryption:reencrypt
 *
 * File containing the exp:encryption:* commands.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expencryption extends \Exponential\Runnable\Command
{
    const ACTIONS = array( 'status', 'selftest', 'keys:list', 'keys:generate', 'encrypt', 'decrypt', 'reencrypt' );

    const SCRIPT = array( 'use-session' => false, 'use-modules' => true, 'use-extensions' => true );

    /** @var string text or json */
    protected $format = 'text';

    public function run()
    {
        $this->script( array(
            'description' => "The kernel's encryption system (expEncryption, settings/encryption.ini)\n" .
                             "\n" .
                             "./console exp:encryption:status                     drivers, keys, tables, encrypted attributes\n" .
                             "./console exp:encryption:selftest                   round trips, tamper checks, speed; exit 1 on a failure\n" .
                             "./console exp:encryption:keys:list\n" .
                             "./console exp:encryption:keys:generate --kind=secret|box|sign [--driver=sodium] [--label=...]\n" .
                             "./console exp:encryption:encrypt [--context=...] [--key=<id>] < plain.txt     the envelope on stdout\n" .
                             "./console exp:encryption:decrypt [--context=...] < envelope.txt               the plain text on stdout\n" .
                             "./console exp:encryption:reencrypt --class-attribute=<id> [--apply]          encrypt (or, after Encrypt\n" .
                             "        was turned off, decrypt) the stored values of every version, draft and translation in batches\n" .
                             "\n" .
                             "Plain text never goes to a file: encrypt and decrypt read stdin and write stdout. --format=json for machines.",
        ) + self::SCRIPT );
        $options = (array)$this->startup( '[format:][driver:][kind:][label:][context:][key:][class-attribute:][apply][batch:]', '[action]', array(
            'format' => 'text (default) or json',
            'driver' => 'keys:generate: the driver (default: encryption.ini DefaultDriver)',
            'kind' => 'keys:generate: secret (default), box (encrypt-only key pair) or sign',
            'label' => 'keys:generate: a label for the key',
            'context' => 'encrypt/decrypt: the context bound into the value (cca:<class attribute id> for content)',
            'key' => 'encrypt: the key id (default: the site key)',
            'class-attribute' => 'reencrypt: the class attribute whose stored values are rewritten',
            'apply' => 'reencrypt: write (without it: count only)',
            'batch' => 'reencrypt: values per batch (default encryption.ini BatchSize)',
        ) );
        $this->format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( !in_array( $this->format, array( 'text', 'json' ), true ) )
            $this->fail( "--format must be text or json, not {$this->format}", 2 );
        $action = $this->action( $options );
        try
        {
            switch ( $action )
            {
                case 'status':
                    return $this->status();
                case 'selftest':
                    return $this->selftest();
                case 'keys:list':
                    return $this->keysList();
                case 'keys:generate':
                    return $this->keysGenerate( $options );
                case 'encrypt':
                    return $this->encrypt( $options );
                case 'decrypt':
                    return $this->decrypt( $options );
                case 'reencrypt':
                    return $this->reencrypt( $options );
            }
        }
        catch ( \Throwable $e )
        {
            $this->fail( get_class( $e ) . ': ' . $e->getMessage(), 1 );
        }
        $this->fail( 'Which action? ' . implode( ', ', self::ACTIONS ), 2 );
    }

    /**
     * The action: the name the console called (exp:encryption:<action>), else the first argument.
     *
     * @param array $options
     * @return string
     */
    protected function action( array $options )
    {
        $called = (string)getenv( 'EXP_CONSOLE_COMMAND' );
        if ( strpos( $called, 'exp:encryption:' ) === 0 && in_array( substr( $called, 15 ), self::ACTIONS, true ) )
            return substr( $called, 15 );
        $arguments = isset( $options['arguments'] ) ? (array)$options['arguments'] : array();
        return isset( $arguments[0] ) ? (string)$arguments[0] : '';
    }

    protected function status()
    {
        $status = \expEncryption::instance()->status();
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'status' ) + $status, 0 );
        $this->output( 'Encryption: ' . ( $status['enabled'] ? 'enabled' : 'disabled' ) . ', default driver ' . $status['default_driver']
                       . ', cache mode ' . $status['cache_mode'] );
        $this->output( 'Secret store: ' . ( $status['secret_store']['installed'] ? 'installed' : 'MISSING' ) . ', key from ' . ( $status['secret_store']['key_source'] ?: '-' ) );
        foreach ( $status['tables'] as $table => $exists )
            $this->output( "Table $table: " . ( $exists ? 'present' : 'MISSING (./console exp:upgrade --apply)' ) );
        foreach ( $status['drivers'] as $name => $driver )
            $this->output( sprintf( 'Driver %-8s %s  %s', $name, $driver['available'] ? 'available' : 'NOT AVAILABLE',
                                    $driver['available'] ? trim( $driver['version'] . ' ' . $driver['binary'] ) : $driver['reason'] ) );
        $this->output( 'Keys: ' . count( $status['keys'] ) . ( $status['site_key'] !== '' ? ', site key ' . $status['site_key'] : ', no site key yet (made on first use)' ) );
        if ( $status['backup_notice'] )
            $this->output( 'NOTICE: key ' . $status['backup_notice']['key'] . ' was made automatically: back up the secret store key with the database' );
        $this->output( 'Encrypted class attributes: ' . ( $status['encrypted_attributes'] ? implode( ', ', $status['encrypted_attributes'] ) : 'none' ) );
        $this->output( 'Audit: ' . $status['audit_log'] . ' and the table exp_encryption_audit' );
        $this->shutdown( 0 );
        return 0;
    }

    protected function selftest()
    {
        $checks = \expEncryption::instance()->selfTest();
        $failed = count( array_filter( $checks, function ( $c ) { return !$c['ok']; } ) );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'selftest', 'checks' => $checks, 'failed' => $failed ), $failed ? 1 : 0 );
        foreach ( $checks as $check )
            $this->output( sprintf( '%s  %-58s %7.2f ms  %s', $check['ok'] ? 'PASS' : 'FAIL', $check['name'], $check['ms'], $check['detail'] ) );
        $this->output( $failed ? "FAIL: $failed of " . count( $checks ) . ' checks failed' : 'PASS: every check passed (' . count( $checks ) . ')' );
        $this->shutdown( $failed ? 1 : 0 );
        return $failed ? 1 : 0;
    }

    protected function keysList()
    {
        $store = \expEncryption::instance()->keyStore();
        $keys = array();
        foreach ( $store->all() as $key )
            $keys[] = $key->describe();
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'keys', 'installed' => $store->installed(), 'keys' => $keys ), 0 );
        if ( !$store->installed() )
            $this->output( 'The key table or the secret store is missing: ./console exp:upgrade --apply' );
        foreach ( $keys as $key )
            $this->output( sprintf( '%-24s %-7s %-7s %-20s %-8s %-10s %s  %s', $key['id'], $key['driver'], $key['kind'], $key['algorithm'], $key['status'],
                                    $key['owner'], $key['fingerprint'], $key['label'] ) );
        if ( !$keys )
            $this->output( 'No keys.' );
        $this->shutdown( 0 );
        return 0;
    }

    protected function keysGenerate( array $options )
    {
        $driver = !empty( $options['driver'] ) ? (string)$options['driver'] : (string)\expEncryption::setting( 'EncryptionSettings', 'DefaultDriver', 'sodium' );
        $kind = !empty( $options['kind'] ) ? (string)$options['kind'] : \expEncryptionKey::KIND_SECRET;
        if ( !in_array( $kind, array( \expEncryptionKey::KIND_SECRET, \expEncryptionKey::KIND_BOX, \expEncryptionKey::KIND_SIGN ), true ) )
            $this->fail( "--kind must be secret, box or sign, not $kind", 2 );
        $key = \expEncryption::instance()->generateKey( $driver, $kind, array( 'label' => isset( $options['label'] ) ? (string)$options['label'] : '' ) );
        $public = $key->publicKey === '' ? '' : \expEncryptionEnvelope::base64UrlEncode( $key->publicKey );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'generate', 'key' => $key->describe(), 'public_key' => $public ), 0 );
        $this->output( "Key {$key->id} ({$key->driver} {$key->kind} {$key->algorithm}), fingerprint {$key->fingerprint}" );
        if ( $public !== '' )
            $this->output( "Public part (base64url): $public" );
        $this->output( 'The secret part is in the secret store (' . $key->secretName . '); back up the secret store key with the database.' );
        $this->shutdown( 0 );
        return 0;
    }

    protected function encrypt( array $options )
    {
        $plain = (string)stream_get_contents( STDIN );
        $o = array( 'context' => isset( $options['context'] ) ? (string)$options['context'] : '' );
        if ( !empty( $options['key'] ) )
            $o['key'] = (string)$options['key'];
        $envelope = \expEncryption::instance()->encrypt( $plain, $o );
        \expEncryptionAudit::record( 'encrypt', array( 'context' => $o['context'], 'count' => 1, 'details' => array( 'via' => 'console' ) ) );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'encrypt', 'envelope' => $envelope ), 0 );
        fwrite( STDOUT, $envelope . "\n" );
        $this->shutdown( 0 );
        return 0;
    }

    protected function decrypt( array $options )
    {
        $text = trim( (string)stream_get_contents( STDIN ) );
        $o = array();
        if ( isset( $options['context'] ) && $options['context'] !== false && $options['context'] !== null )
            $o['context'] = (string)$options['context'];
        $plain = \expEncryptionAccess::asSystem( function () use ( $text, $o ) {
            return \expEncryption::instance()->decrypt( $text, $o );
        } );
        $described = \expEncryptionEnvelope::describe( $text );
        \expEncryptionAudit::record( 'decrypt', array( 'result' => $plain === null ? 'failed' : 'ok', 'context' => $described['context'] ?? '',
                                                       'key' => $described['key'] ?? '', 'driver' => $described['driver'] ?? '', 'count' => 1,
                                                       'details' => array( 'via' => 'console' ) ) );
        if ( $plain === null )
            $this->fail( 'Not decrypted: not an envelope, another context, a key that is not here, or a changed text', 1 );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'decrypt', 'plain' => $plain ), 0 );
        fwrite( STDOUT, $plain );
        $this->shutdown( 0 );
        return 0;
    }

    protected function reencrypt( array $options )
    {
        $id = isset( $options['class-attribute'] ) ? (int)$options['class-attribute'] : 0;
        if ( $id <= 0 )
            $this->fail( '--class-attribute=<id> is needed', 2 );
        $batch = !empty( $options['batch'] ) ? (int)$options['batch'] : (int)\expEncryption::setting( 'PerformanceSettings', 'BatchSize', 200 );
        $report = \expEncryptionReencrypt::classAttribute( $id, !empty( $options['apply'] ), max( 1, $batch ), function ( $done, $total ) {
            if ( $this->format === 'text' )
                $this->output( "  $done of $total" );
        } );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'reencrypt' ) + $report, $report['failed'] ? 1 : 0 );
        $this->output( sprintf( '%s class attribute %d (%s): %d values, %d to change, %d changed, %d already right, %d failed',
                                $report['apply'] ? 'Rewrote' : 'Dry run (--apply writes):', $id, $report['target'], $report['total'], $report['pending'],
                                $report['changed'], $report['current'], $report['failed'] ) );
        $this->shutdown( $report['failed'] ? 1 : 0 );
        return $report['failed'] ? 1 : 0;
    }

    /**
     * @param array $data
     * @param int $code
     * @return int
     */
    protected function json( array $data, $code )
    {
        fwrite( STDOUT, json_encode( array( 'format' => 'exp-encryption/1' ) + $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n" );
        $this->shutdown( $code );
        return $code;
    }

    /**
     * @param string $message
     * @param int $code
     */
    protected function fail( $message, $code )
    {
        if ( $this->format === 'json' )
            fwrite( STDOUT, json_encode( array( 'format' => 'exp-encryption/1', 'error' => $message ) ) . "\n" );
        else
            $this->error( $message );
        $this->shutdown( $code );
        exit( $code );
    }
}

}

?>
