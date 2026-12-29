<?php
/**
 * @description The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute
 * @alias exp:encryption:status
 * @alias exp:encryption:selftest
 * @alias exp:encryption:keys:list
 * @alias exp:encryption:keys:generate
 * @alias exp:encryption:keys:import
 * @alias exp:encryption:keys:export
 * @alias exp:encryption:keys:rotate
 * @alias exp:encryption:keys:recover
 * @alias exp:encryption:encrypt
 * @alias exp:encryption:decrypt
 * @alias exp:encryption:reencrypt
 * @alias exp:encryption:shop:reencrypt
 * @alias exp:encryption:shop:anonymize
 * @alias exp:encryption:shop:export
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
    const ACTIONS = array( 'status', 'selftest', 'keys:list', 'keys:generate', 'keys:import', 'keys:export', 'keys:rotate', 'keys:recover', 'encrypt', 'decrypt', 'reencrypt', 'shop:reencrypt', 'shop:anonymize', 'shop:export' );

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
                             "./console exp:encryption:keys:generate --kind=secret|box|sign [--driver=sodium|openpgp] [--label=...]\n" .
                             "./console exp:encryption:keys:import --driver=openpgp --owner=user:<id> < key.asc    a public key of somebody\n" .
                             "./console exp:encryption:keys:export --key=<id>                     the public part of a key on stdout\n" .
                             "./console exp:encryption:keys:rotate [--kind=secret]               a new site key; the old one retired; values re-encrypted\n" .
                             "./console exp:encryption:keys:recover --key=<id> < recovery-key     a key's secret part back from its escrow copy\n" .
                             "./console exp:encryption:encrypt [--context=...] [--key=<id>] < plain.txt     the envelope on stdout\n" .
                             "./console exp:encryption:decrypt [--context=...] < envelope.txt               the plain text on stdout\n" .
                             "./console exp:encryption:reencrypt --class-attribute=<id> [--apply]          encrypt (or, after Encrypt\n" .
                             "        was turned off, decrypt) the stored values of every version, draft and translation in batches\n" .
                             "./console exp:encryption:shop:reencrypt --shop=<siteaccess> [--apply]     orders in line with its shop encryption\n" .
                             "./console exp:encryption:shop:anonymize --shop=<siteaccess> [--email=..|--user=<id>] [--apply]\n" .
                             "        the personal data of orders older than RetentionDays, or of one customer, removed\n" .
                             "./console exp:encryption:shop:export --shop=<siteaccess> --email=<address>   one customer's data as JSON\n" .
                             "\n" .
                             "Plain text never goes to a file: encrypt and decrypt read stdin and write stdout. --format=json for machines.",
        ) + self::SCRIPT );
        $options = (array)$this->startup( '[format:][driver:][kind:][label:][owner:][context:][key:][class-attribute:][apply][batch:][shop:][email:][user:]', '[action]', array(
            'format' => 'text (default) or json',
            'driver' => 'keys:generate: the driver (default: encryption.ini DefaultDriver)',
            'kind' => 'keys:generate: secret (default), box (encrypt-only key pair) or sign',
            'label' => 'keys:generate: a label for the key',
            'owner' => 'keys:import: whose key it is (user:<id>, form:<id>)',
            'context' => 'encrypt/decrypt: the context bound into the value (cca:<class attribute id> for content)',
            'key' => 'encrypt: the key id (default: the site key)',
            'class-attribute' => 'reencrypt: the class attribute whose stored values are rewritten',
            'apply' => 'reencrypt: write (without it: count only)',
            'batch' => 'reencrypt: values per batch (default encryption.ini BatchSize)',
            'shop' => 'shop:*: the shop siteaccess',
            'email' => 'shop:anonymize, shop:export: the customer\'s e-mail address',
            'user' => 'shop:anonymize: the customer\'s user id',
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
                case 'keys:import':
                    return $this->keysImport( $options );
                case 'keys:export':
                    return $this->keysExport( $options );
                case 'keys:rotate':
                    return $this->keysRotate( $options );
                case 'keys:recover':
                    return $this->keysRecover( $options );
                case 'encrypt':
                    return $this->encrypt( $options );
                case 'decrypt':
                    return $this->decrypt( $options );
                case 'reencrypt':
                    return $this->reencrypt( $options );
                case 'shop:reencrypt':
                case 'shop:anonymize':
                case 'shop:export':
                    return $this->shop( $action, $options );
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
        $public = $key->publicKey === '' ? '' : ( $key->driver === 'sodium' ? \expEncryptionEnvelope::base64UrlEncode( $key->publicKey ) : $key->publicKey );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'generate', 'key' => $key->describe(), 'public_key' => $public ), 0 );
        $this->output( "Key {$key->id} ({$key->driver} {$key->kind} {$key->algorithm}), fingerprint {$key->fingerprint}" );
        if ( $public !== '' )
            $this->output( "Public part:\n" . rtrim( $public ) );
        $this->output( 'The secret part is in the secret store (' . $key->secretName . '); back up the secret store key with the database.' );
        $this->shutdown( 0 );
        return 0;
    }

    protected function keysImport( array $options )
    {
        $driverName = !empty( $options['driver'] ) ? (string)$options['driver'] : 'openpgp';
        $driver = \expEncryption::instance()->registry()->get( $driverName );
        if ( $driver === null || !method_exists( $driver, 'importPublicKey' ) )
            $this->fail( "The driver '$driverName' does not import public keys", 2 );
        $owner = isset( $options['owner'] ) ? (string)$options['owner'] : '';
        if ( !preg_match( '/^(site|user:\d+|form:\d+|[a-z]+:[A-Za-z0-9_.-]+)$/', $owner ) )
            $this->fail( '--owner=user:<id> (or site, form:<id>) is needed', 2 );
        $key = $driver->importPublicKey( (string)stream_get_contents( STDIN ), $owner );
        if ( isset( $options['label'] ) && $options['label'] )
            $key->label = (string)$options['label'];
        if ( !\expEncryption::instance()->keyStore()->add( $key ) )
            $this->fail( 'The key could not be kept (./console exp:upgrade --apply)', 1 );
        \expEncryptionAudit::record( 'key.import', array( 'driver' => $driverName, 'key' => $key->id, 'details' => array( 'owner' => $owner ) ) );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'import', 'key' => $key->describe() ), 0 );
        $this->output( "Imported {$key->id} ({$key->driver} public key of $owner), fingerprint {$key->fingerprint}" );
        $this->shutdown( 0 );
        return 0;
    }

    protected function keysExport( array $options )
    {
        $key = !empty( $options['key'] ) ? \expEncryption::instance()->keyStore()->get( (string)$options['key'] ) : null;
        if ( $key === null )
            $this->fail( '--key=<id> of an existing key is needed (exp:encryption:keys:list)', 2 );
        if ( $key->publicKey === '' )
            $this->fail( "The key {$key->id} is a secret key: it has no public part (secret parts are never exported here)", 1 );
        $public = $key->driver === 'sodium' ? \expEncryptionEnvelope::base64UrlEncode( $key->publicKey ) : $key->publicKey;
        \expEncryptionAudit::record( 'key.export', array( 'driver' => $key->driver, 'key' => $key->id, 'details' => array( 'part' => 'public' ) ) );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'export', 'key' => $key->describe(), 'public_key' => $public ), 0 );
        fwrite( STDOUT, rtrim( $public ) . "\n" );
        $this->shutdown( 0 );
        return 0;
    }

    protected function keysRotate( array $options )
    {
        $kind = !empty( $options['kind'] ) ? (string)$options['kind'] : \expEncryptionKey::KIND_SECRET;
        if ( !in_array( $kind, array( \expEncryptionKey::KIND_SECRET, \expEncryptionKey::KIND_BOX, \expEncryptionKey::KIND_SIGN ), true ) )
            $this->fail( "--kind must be secret, box or sign, not $kind", 2 );
        $result = \expEncryptionReencrypt::rotateSiteKey( $kind );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'rotate' ) + $result, 0 );
        $this->output( 'New site key ' . $result['key']['id'] . ( $result['retired'] ? '; retired ' . implode( ', ', $result['retired'] ) : '' ) );
        foreach ( $result['attributes'] as $id => $scheduled )
        {
            if ( $scheduled['queued'] )
                $this->output( "  class attribute $id: queued (Setup > Job queue)" );
            elseif ( isset( $scheduled['pending'] ) )
                $this->output( "  class attribute $id: {$scheduled['pending']} values, run ./console exp:encryption:reencrypt --class-attribute=$id --apply" );
            else
                $this->output( "  class attribute $id: {$scheduled['report']['changed']} values encrypted again" );
        }
        $this->output( 'Back up the secret store key with the database.' );
        $this->shutdown( 0 );
        return 0;
    }

    protected function keysRecover( array $options )
    {
        if ( empty( $options['key'] ) )
            $this->fail( '--key=<id> is needed; the recovery key pair (base64url, 64 bytes) comes on stdin', 2 );
        $pair = \expEncryptionEnvelope::base64UrlDecode( trim( (string)stream_get_contents( STDIN ) ) );
        $ok = $pair !== null && \expEncryption::instance()->keyStore()->recover( (string)$options['key'], $pair );
        if ( $pair !== null && function_exists( 'sodium_memzero' ) )
            sodium_memzero( $pair );
        if ( !$ok )
            $this->fail( 'Not recovered: no escrow copy of that key, or another recovery key', 1 );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'recover', 'key' => (string)$options['key'] ), 0 );
        $this->output( 'The secret part of ' . $options['key'] . ' is back in the secret store.' );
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
            return $this->json( array( 'mode' => 'reencrypt' ) + $report, $report['failed'] || $report['refused'] ? 1 : 0 );
        $this->output( sprintf( '%s class attribute %d (%s): %d values, %d to change, %d changed, %d already right, %d failed',
                                $report['apply'] ? 'Rewrote' : 'Dry run (--apply writes):', $id, $report['target'], $report['total'], $report['pending'],
                                $report['changed'], $report['current'], $report['failed'] ) );
        if ( $report['refused'] )
            $this->error( sprintf( '%d plain values are not encrypted: the datatype of class attribute %d is not made for encryption. Values that are encrypted already stay encrypted and readable.',
                                   $report['refused'], $id ) );
        $code = $report['failed'] || $report['refused'] ? 1 : 0;
        $this->shutdown( $code );
        return $code;
    }

    protected function shop( $action, array $options )
    {
        $siteaccess = isset( $options['shop'] ) ? (string)$options['shop'] : '';
        if ( !preg_match( '/^[A-Za-z0-9_.-]{1,64}$/', $siteaccess ) )
            $this->fail( '--shop=<siteaccess> is needed', 2 );
        if ( $action === 'shop:export' )
        {
            if ( empty( $options['email'] ) )
                $this->fail( '--email=<address> is needed', 2 );
            return $this->json( array( 'mode' => 'shop-export', 'siteaccess' => $siteaccess,
                                       'orders' => \expEncryptionShop::exportCustomer( $siteaccess, (string)$options['email'] ) ), 0 );
        }
        if ( $action === 'shop:anonymize' )
        {
            $customer = array();
            if ( !empty( $options['email'] ) )
                $customer['email'] = (string)$options['email'];
            if ( !empty( $options['user'] ) )
                $customer['user_id'] = (int)$options['user'];
            $result = \expEncryptionShop::anonymize( $siteaccess, !empty( $options['apply'] ), $customer );
            if ( $this->format === 'json' )
                return $this->json( array( 'mode' => 'shop-anonymize' ) + $result, 0 );
            $this->output( ( $result['apply'] ? 'Removed the personal data of ' : 'Dry run (--apply removes): ' ) . count( $result['orders'] ) . ' orders' );
            $this->shutdown( 0 );
            return 0;
        }
        $batch = !empty( $options['batch'] ) ? (int)$options['batch'] : (int)\expEncryption::setting( 'PerformanceSettings', 'BatchSize', 200 );
        $report = \expEncryptionShop::reencryptOrders( $siteaccess, !empty( $options['apply'] ), $batch );
        if ( $this->format === 'json' )
            return $this->json( array( 'mode' => 'shop-reencrypt' ) + $report, $report['failed'] ? 1 : 0 );
        $this->output( sprintf( '%s %s (%s): %d orders, %d to change, %d changed, %d already right, %d failed', $report['apply'] ? 'Rewrote' : 'Dry run (--apply writes):',
                                $siteaccess, $report['target'], $report['total'], $report['pending'], $report['changed'], $report['current'], $report['failed'] ) );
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
