<?php
/**
 * The kernel's encryption system without a database (expEncryption, doc/eng-us/guides/encryption): the envelope, the
 * sodium driver, the driver registry, the service over a key store in memory, the audit's records, the cache marking
 * and the policy limitations.
 *
 *  EN-01 - An envelope: built, written and read back; the header carries driver, algorithm, key, context and flags;
 *          looksLike() is the prefix only; a field that is not valid is refused; base64url round trips
 *  EN-02 - Sodium XChaCha20-Poly1305: a round trip; another key, another header or a changed payload decrypt to null;
 *          a fresh nonce each time
 *  EN-03 - Sodium sealed boxes: anyone with the public part encrypts, only the key pair decrypts; the header is bound in
 *  EN-04 - Sodium Ed25519: sign and verify; a changed text or another key does not verify
 *  EN-05 - expEncryption over a store in memory: encrypt/decrypt with a context, another context refused, compression,
 *          a retired key still decrypts but does not encrypt, a revoked one does neither, isOwn() for its own values
 *  EN-06 - The registry: the configured class, a missing class and a class that is not a driver are problems, not errors
 *  EN-07 - blindIndex(): the same token for the same value (trimmed, case folded), another for another value or context;
 *          hash() and hmac()
 *  EN-08 - The audit's row never carries a value: refused detail names are dropped, texts are cut; the log line
 *  EN-09 - The cache policy: the strictest mode of a request wins; reset() starts again
 *  EN-10 - The policy limitations of encryption/decrypt: Class, Section, Subtree; every limitation of a policy must match
 *  EN-11 - The settings of a class attribute are made valid; sodium stays within 5 ms per value; a key's secret part is
 *          not in its description, serialization or debug output
 *  EN-12 - selfTest() passes on a store in memory
 *  EN-13 - Escrow: with [KeySettings] RecoveryKey a new key's secret part is sealed to the recovery key; recover()
 *          brings it back with the recovery key pair only
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionCoreTest extends PHPUnit\Framework\TestCase
{
    /** @var expEncryptionSodiumDriver */
    private $sodium;

    /** @var callable|null the exception handler before the test */
    private $exceptionHandler = null;

    /** @return callable|null the exception handler in place */
    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        $this->exceptionHandler = self::exceptionHandler();
        $this->sodium = new expEncryptionSodiumDriver();
        expEncryption::$settingsForTest = array();
        expEncryptionAudit::$recordsForTest = array();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionCachePolicy::reset();
    }

    protected function tearDown(): void
    {
        // the audit asks for the current user, whose first lookup in a process may install the kernel's exception handler
        for ( $i = 0; $i < 5 && self::exceptionHandler() !== $this->exceptionHandler; $i++ )
            restore_exception_handler();
        expEncryption::$settingsForTest = null;
        expEncryption::setInstance( null );
        expEncryptionAudit::$recordsForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryptionCachePolicy::reset();
        expEncryptionAttributeSettings::$definedForTest = null;
    }

    /** A service over a store in memory with a secret, a box and a signing key */
    private function service( array &$keys = array() )
    {
        $keys = array( 'secret' => $this->sodium->generateKey( array( 'kind' => 'secret' ) ),
                       'box' => $this->sodium->generateKey( array( 'kind' => 'box' ) ),
                       'sign' => $this->sodium->generateKey( array( 'kind' => 'sign' ) ) );
        $service = new expEncryption( new expEncryptionDriverRegistry( array( 'sodium' => 'expEncryptionSodiumDriver' ) ),
                                      expEncryptionKeyStore::memory( array_values( $keys ) ) );
        $service->setHmacRoot( str_repeat( "\x07", 32 ) );
        return $service;
    }

    /** EN-01 */
    public function testEnvelope()
    {
        $envelope = new expEncryptionEnvelope( 'sodium', 'xchacha20poly1305', 'sodium-0123456789abcdef', 'cca:42', array( 'z' ), "\x00\xffbytes" );
        $text = $envelope->toString();
        $this->assertSame( '$expenc$1$sodium$xchacha20poly1305$sodium-0123456789abcdef$cca:42$z$', $envelope->header() );
        $this->assertStringStartsWith( $envelope->header(), $text );
        $this->assertTrue( expEncryptionEnvelope::looksLike( $text ) );
        $this->assertFalse( expEncryptionEnvelope::looksLike( 'plain $expenc$' ) );
        $this->assertFalse( expEncryptionEnvelope::looksLike( null ) );
        $read = expEncryptionEnvelope::parse( $text );
        $this->assertSame( array( 'sodium', 'xchacha20poly1305', 'sodium-0123456789abcdef', 'cca:42', array( 'z' ), "\x00\xffbytes" ),
                           array( $read->driver, $read->algorithm, $read->keyID, $read->context, $read->flags, $read->payload ) );
        $this->assertSame( array( 'version' => 1, 'driver' => 'sodium', 'algorithm' => 'xchacha20poly1305', 'key' => 'sodium-0123456789abcdef',
                                  'context' => 'cca:42', 'flags' => array( 'z' ) ), expEncryptionEnvelope::describe( $text ) );
        $this->assertNull( expEncryptionEnvelope::parse( str_replace( '$expenc$1$', '$expenc$2$', $text ) ), 'another version' );
        $this->assertNull( expEncryptionEnvelope::parse( $text . '$' ) );
        $this->assertNull( expEncryptionEnvelope::parse( '$expenc$1$Sodium$a$k$$$' ), 'upper case driver' );
        foreach ( array( array( 'Bad', 'a', 'k', '' ), array( 'sodium', 'a$b', 'k', '' ), array( 'sodium', 'a', '', '' ), array( 'sodium', 'a', 'k', 'c$' ) ) as $bad )
        {
            try
            {
                ( new expEncryptionEnvelope( $bad[0], $bad[1], $bad[2], $bad[3] ) )->header();
                $this->fail( 'accepted ' . implode( '|', $bad ) );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertStringContainsString( 'not valid', $e->getMessage() );
            }
        }
        foreach ( array( '', 'a', 'ab', 'abc', random_bytes( 37 ) ) as $bytes )
            $this->assertSame( $bytes, expEncryptionEnvelope::base64UrlDecode( expEncryptionEnvelope::base64UrlEncode( $bytes ) ) );
        $this->assertNull( expEncryptionEnvelope::base64UrlDecode( 'a+b/' ) );
    }

    /** EN-02 */
    public function testSodiumSecretKey()
    {
        $key = $this->sodium->generateKey( array( 'kind' => 'secret' ) );
        $other = $this->sodium->generateKey( array( 'kind' => 'secret' ) );
        $this->assertMatchesRegularExpression( '/^sodium-[0-9a-f]{16}$/', $key->id );
        $a = $this->sodium->encrypt( 'Geheimnis äöü', $key, 'xchacha20poly1305', 'header-a' );
        $b = $this->sodium->encrypt( 'Geheimnis äöü', $key, 'xchacha20poly1305', 'header-a' );
        $this->assertNotSame( $a, $b, 'a fresh nonce' );
        $this->assertSame( 'Geheimnis äöü', $this->sodium->decrypt( $a, $key, 'xchacha20poly1305', 'header-a' ) );
        $this->assertNull( $this->sodium->decrypt( $a, $other, 'xchacha20poly1305', 'header-a' ), 'another key' );
        $this->assertNull( $this->sodium->decrypt( $a, $key, 'xchacha20poly1305', 'header-b' ), 'another header' );
        $a[30] = $a[30] === 'x' ? 'y' : 'x';
        $this->assertNull( $this->sodium->decrypt( $a, $key, 'xchacha20poly1305', 'header-a' ), 'a changed payload' );
        $this->assertNull( $this->sodium->decrypt( 'short', $key, 'xchacha20poly1305', 'header-a' ) );
        $this->assertNull( $this->sodium->decrypt( $b, $key, 'unknown', 'header-a' ) );
    }

    /** EN-03 */
    public function testSodiumSealedBox()
    {
        $pair = $this->sodium->generateKey( array( 'kind' => 'box' ) );
        $public = new expEncryptionKey( array( 'id' => $pair->id, 'driver' => 'sodium', 'kind' => 'public', 'public_key' => $pair->publicKey ) );
        $this->assertSame( 32, strlen( $pair->publicKey ) );
        $sealed = $this->sodium->encrypt( 'to the site', $public, 'sealedbox-x25519', 'h1' );
        $this->assertNull( $this->sodium->decrypt( $sealed, $public, 'sealedbox-x25519', 'h1' ), 'the public part does not decrypt' );
        $this->assertSame( 'to the site', $this->sodium->decrypt( $sealed, $pair, 'sealedbox-x25519', 'h1' ) );
        $this->assertNull( $this->sodium->decrypt( $sealed, $pair, 'sealedbox-x25519', 'h2' ), 'the header is bound in' );
    }

    /** EN-04 */
    public function testSodiumSignatures()
    {
        $key = $this->sodium->generateKey( array( 'kind' => 'sign' ) );
        $other = $this->sodium->generateKey( array( 'kind' => 'sign' ) );
        $signature = $this->sodium->sign( 'document', $key, 'ed25519' );
        $public = new expEncryptionKey( array( 'id' => $key->id, 'driver' => 'sodium', 'kind' => 'public', 'public_key' => $key->publicKey ) );
        $this->assertTrue( $this->sodium->verify( 'document', $signature, $public, 'ed25519' ) );
        $this->assertFalse( $this->sodium->verify( 'Document', $signature, $public, 'ed25519' ) );
        $this->assertFalse( $this->sodium->verify( 'document', $signature, $other, 'ed25519' ) );
        $this->assertFalse( $this->sodium->verify( 'document', 'short', $public, 'ed25519' ) );
    }

    /** EN-05 */
    public function testServiceOverMemoryStore()
    {
        $keys = array();
        $service = $this->service( $keys );
        $stored = $service->encrypt( 'Value', array( 'key' => $keys['secret'], 'context' => 'cca:7' ) );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$' . $keys['secret']->id . '$cca:7$$', $stored );
        $this->assertTrue( $service->isOwn( $stored ) );
        $fresh = new expEncryption( $service->registry(), $service->keyStore() );
        $this->assertFalse( $fresh->isOwn( $stored ) );
        $this->assertNull( $fresh->cached( $stored ) );
        $this->assertSame( 'Value', $fresh->decrypt( $stored, array( 'context' => 'cca:7' ) ) );
        $this->assertSame( 'Value', $fresh->cached( $stored ), 'kept for the request' );
        $this->assertNull( $fresh->decrypt( $stored, array( 'context' => 'cca:8' ) ), 'another context' );
        $this->assertSame( 'Value', $fresh->decrypt( $stored ), 'no context asked: any' );
        $this->assertNull( $fresh->decrypt( 'Value' ) );
        $this->assertNull( $fresh->decrypt( str_replace( '$cca:7$', '$cca:8$', $stored ) ), 'a changed header' );

        $long = str_repeat( 'compressible ', 400 );
        $zipped = $service->encrypt( $long, array( 'key' => $keys['secret'], 'compress' => true ) );
        $this->assertSame( array( 'z' ), expEncryptionEnvelope::describe( $zipped )['flags'] );
        $this->assertLessThan( strlen( $long ), strlen( $zipped ) );
        $this->assertSame( $long, ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $zipped ) );

        $this->assertTrue( $service->keyStore()->setStatus( $keys['secret']->id, expEncryptionKey::STATUS_RETIRED ) );
        $this->assertSame( 'Value', ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $stored ), 'retired keys decrypt' );
        try
        {
            $service->encrypt( 'new', array( 'key' => $keys['secret']->id ) );
            $this->fail( 'a retired key encrypted' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'retired', $e->getMessage() );
        }
        $service->keyStore()->setStatus( $keys['secret']->id, expEncryptionKey::STATUS_REVOKED );
        $this->assertNull( ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $stored ), 'revoked keys do not' );

        $sealed = $service->encrypt( 'sealed', array( 'key' => $keys['box'], 'purpose' => 'seal', 'context' => 'form:1' ) );
        $this->assertStringContainsString( '$sealedbox-x25519$', $sealed );
        $this->assertSame( 'sealed', ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $sealed ) );

        $signature = $service->sign( 'data', array( 'key' => $keys['sign'] ) );
        $this->assertMatchesRegularExpression( expEncryption::SIGNATURE_PATTERN, $signature );
        $this->assertTrue( $service->verify( 'data', $signature ) );
        $this->assertFalse( $service->verify( 'data2', $signature ) );
        $this->assertFalse( $service->verify( 'data', 'not a signature' ) );
    }

    /** EN-06 */
    public function testRegistry()
    {
        $registry = new expEncryptionDriverRegistry( array( 'sodium' => 'expEncryptionSodiumDriver', 'gone' => 'expNoSuchDriverClass',
                                                            'wrong' => 'stdClass', 'Bad Name' => 'expEncryptionSodiumDriver',
                                                            'named' => 'expEncryptionSodiumDriver' ) );
        $this->assertSame( array( 'sodium' ), array_keys( $registry->all() ) );
        $this->assertInstanceOf( 'expEncryptionSodiumDriver', $registry->get( 'sodium' ) );
        $this->assertNull( $registry->get( 'gone' ) );
        $problems = $registry->problems();
        $this->assertSame( array( 'gone', 'wrong', 'Bad Name', 'named' ), array_keys( $problems ) );
        $this->assertStringContainsString( 'does not exist', $problems['gone'] );
        $this->assertStringContainsString( 'does not implement', $problems['wrong'] );
        $this->assertStringContainsString( "calls itself 'sodium'", $problems['named'] );
        $report = $registry->report();
        $this->assertTrue( $report['sodium']['available'] );
        $this->assertTrue( $report['sodium']['native'] );
        $this->assertFalse( $report['gone']['available'] );
        $this->assertSame( array( 'sodium' => 'expEncryptionSodiumDriver', 'openpgp' => 'expEncryptionOpenPGPDriver', 'ssh' => 'expEncryptionSSHDriver',
                                  'x509' => 'expEncryptionX509Driver' ),
                           expEncryptionDriverRegistry::configuredClasses(), 'encryption.ini of the kernel' );
    }

    /** EN-07 */
    public function testBlindIndexHashAndHmac()
    {
        $service = $this->service();
        $token = $service->blindIndex( '  Alice@Example.com ', 'cca:3' );
        $this->assertMatchesRegularExpression( '/^b[0-9a-f]{32}$/', $token );
        $this->assertSame( $token, $service->blindIndex( 'alice@example.com', 'cca:3' ) );
        $this->assertNotSame( $token, $service->blindIndex( 'alice@example.org', 'cca:3' ) );
        $this->assertNotSame( $token, $service->blindIndex( 'alice@example.com', 'cca:4' ) );
        expEncryption::$settingsForTest = array( 'SearchSettings' => array( 'BlindIndexLength' => 12 ) );
        $this->assertMatchesRegularExpression( '/^b[0-9a-f]{12}$/', $service->blindIndex( 'x', 'c' ) );
        $this->assertSame( hash( 'sha256', 'abc' ), expEncryption::hash( 'abc' ) );
        $this->assertSame( 64, strlen( expEncryption::hash( 'abc', 'blake2b' ) ) );
        $this->assertSame( 64, strlen( $service->hmac( 'abc', 'p' ) ) );
        $this->assertNotSame( $service->hmac( 'abc', 'p' ), $service->hmac( 'abc', 'q' ), 'one key per purpose' );
        $this->expectException( InvalidArgumentException::class );
        expEncryption::hash( 'abc', 'nope' );
    }

    /** EN-08 */
    public function testAuditRowsNeverCarryAValue()
    {
        $row = expEncryptionAudit::row( 'decrypt', array( 'result' => 'ok', 'driver' => 'sodium', 'key' => 'sodium-1', 'context' => "cca:1\n",
                                                          'object' => 5, 'count' => 2,
                                                          'details' => array( 'plain' => 'SECRET', 'value' => 'SECRET', 'secret_key' => 'SECRET',
                                                                              'password' => 'SECRET', 'envelope' => 'SECRET', 'via' => 'console',
                                                                              'nested' => array( 'SECRET' ), 'long' => str_repeat( 'x', 400 ) ) ) );
        $this->assertStringNotContainsString( 'SECRET', json_encode( $row ) );
        $this->assertSame( array( 'via' => 'console', 'long' => str_repeat( 'x', 255 ) ), json_decode( $row['details'], true ) );
        $this->assertSame( 'cca:1 ', $row['context'], 'control characters go' );
        $this->assertSame( array( 'decrypt', 'ok', 'sodium', 'sodium-1', 5, 2 ),
                           array( $row['operation'], $row['result'], $row['driver'], $row['key_id'], $row['object_id'], $row['item_count'] ) );
        $line = expEncryptionAudit::line( $row );
        $this->assertStringContainsString( 'operation=decrypt result=ok', $line );
        $this->assertStringNotContainsString( 'SECRET', $line );

        expEncryptionAudit::noteDecrypt( 'cca:1', 10 );
        expEncryptionAudit::noteDecrypt( 'cca:1', 11 );
        expEncryptionAudit::noteDecrypt( 'cca:2', 11, true );
        $this->assertSame( array(), expEncryptionAudit::$recordsForTest, 'a summary per request' );
        expEncryptionAudit::flush();
        $this->assertCount( 1, expEncryptionAudit::$recordsForTest );
        $summary = expEncryptionAudit::$recordsForTest[0];
        $this->assertSame( array( 'decrypt', 'partial', '*', 0, 2 ),
                           array( $summary['operation'], $summary['result'], $summary['context'], $summary['object_id'], $summary['item_count'] ) );
        $this->assertSame( array( 'refused' => 1, 'contexts' => 'cca:1 cca:2', 'objects' => '10 11' ), json_decode( $summary['details'], true ) );
        expEncryption::$settingsForTest = array( 'AuditSettings' => array( 'Decrypt' => 'each' ) );
        expEncryptionAudit::noteDecrypt( 'cca:3', 12 );
        $this->assertCount( 2, expEncryptionAudit::$recordsForTest );
        expEncryption::$settingsForTest = array( 'AuditSettings' => array( 'Decrypt' => 'off' ) );
        expEncryptionAudit::noteDecrypt( 'cca:3', 12 );
        expEncryptionAudit::flush();
        $this->assertCount( 2, expEncryptionAudit::$recordsForTest );
    }

    /** EN-09 */
    public function testCachePolicy()
    {
        $this->assertNull( expEncryptionCachePolicy::applied() );
        $this->assertSame( 'normal', expEncryptionCachePolicy::decryptedShown( 'normal' ) );
        $this->assertSame( 'private', expEncryptionCachePolicy::decryptedShown( 'private' ) );
        $this->assertSame( 'never', expEncryptionCachePolicy::decryptedShown( '' ), 'the site default' );
        $this->assertSame( 'never', expEncryptionCachePolicy::decryptedShown( 'normal' ), 'the strictest stays' );
        expEncryptionCachePolicy::reset();
        expEncryption::$settingsForTest = array( 'EncryptionSettings' => array( 'CacheMode' => 'private' ) );
        $this->assertSame( 'private', expEncryptionCachePolicy::decryptedShown( 'bogus' ) );
        expEncryption::$settingsForTest = array( 'EncryptionSettings' => array( 'CacheMode' => 'bogus' ) );
        $this->assertSame( 'never', expEncryptionCachePolicy::siteMode() );
    }

    /** EN-10 */
    public function testPolicyLimitations()
    {
        $paths = array( '/1/2/60/61/', '/1/43/70/' );
        $this->assertTrue( expEncryptionAccess::matchesPolicies( array( 1 => array() ), 16, 1, $paths ), 'a policy without limitations' );
        $this->assertTrue( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Class' => array( 16, 17 ) ) ), 16, 1, $paths ) );
        $this->assertFalse( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Class' => array( 17 ) ) ), 16, 1, $paths ) );
        $this->assertTrue( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Subtree' => array( '/1/43/' ) ) ), 16, 1, $paths ) );
        $this->assertFalse( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Subtree' => array( '/1/5/' ) ) ), 16, 1, $paths ) );
        $this->assertFalse( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Class' => array( 16 ), 'Section' => array( 3 ) ) ), 16, 1, $paths ),
                            'every limitation of a policy' );
        $this->assertTrue( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Class' => array( 99 ) ), 2 => array( 'Section' => array( 1 ) ) ), 16, 1, $paths ),
                           'one policy is enough' );
        $this->assertFalse( expEncryptionAccess::matchesPolicies( array( 1 => array( 'Owner' => array( 1 ) ) ), 16, 1, $paths ), 'unknown limitations refuse' );
        $this->assertFalse( expEncryptionAccess::isSystem() );
        $this->assertTrue( expEncryptionAccess::asSystem( function () { return expEncryptionAccess::isSystem(); } ) );
        $this->assertFalse( expEncryptionAccess::isSystem() );
    }

    /** EN-11 */
    public function testSettingsSpeedAndKeyHiding()
    {
        $this->assertSame( array( 'enabled' => true, 'search' => 'blind', 'cache' => 'private' ),
                           expEncryptionAttributeSettings::normalize( array( 'enabled' => 1, 'search' => 'blind', 'cache' => 'private', 'other' => 1 ) ) );
        $this->assertSame( array( 'enabled' => false, 'search' => 'none', 'cache' => '' ),
                           expEncryptionAttributeSettings::normalize( array( 'search' => 'everything', 'cache' => 'forever' ) ) );
        expEncryptionAttributeSettings::$definedForTest = array( 5 => array( 'enabled' => true ), 6 => array() );
        $this->assertTrue( expEncryptionAttributeSettings::isEnabled( 5 ) );
        $this->assertFalse( expEncryptionAttributeSettings::isEnabled( 6 ) );
        $this->assertFalse( expEncryptionAttributeSettings::isEnabled( 7 ) );
        $this->assertTrue( expEncryptionAttributeSettings::anyEnabled() );

        $keys = array();
        $service = $this->service( $keys );
        // the best of three rounds, so a busy shared host does not fail the budget by a scheduling hiccup
        $best = INF;
        for ( $round = 0; $round < 3; $round++ )
        {
            $start = microtime( true );
            for ( $i = 0; $i < 100; $i++ )
            {
                $stored = $service->encrypt( 'value number ' . $i, array( 'key' => $keys['secret'], 'context' => 'cca:1' ) );
                ( new expEncryption( $service->registry(), $service->keyStore() ) )->decrypt( $stored );
            }
            $best = min( $best, ( microtime( true ) - $start ) * 1000 / 100 );
        }
        $this->assertLessThan( 5.0, $best, 'ms per value' );

        $secret = $keys['secret']->secret();
        $this->assertSame( 32, strlen( $secret ) );
        foreach ( array( json_encode( $keys['secret']->describe() ), serialize( $keys['secret'] ), print_r( $keys['secret'], true ),
                         var_export( $keys['secret']->describe(), true ) ) as $shown )
        {
            $this->assertStringNotContainsString( $secret, $shown );
            $this->assertStringNotContainsString( base64_encode( $secret ), $shown );
        }
        $copy = unserialize( serialize( $keys['box'] ) );
        $this->assertSame( $keys['box']->publicKey, $copy->publicKey );
        $this->assertNull( $copy->secret(), 'a copy has no secret part' );
    }

    /** EN-12 */
    public function testSelfTestInMemory()
    {
        $service = $this->service();
        $checks = array();
        foreach ( $service->selfTest() as $check )
            $checks[$check['name']] = $check;
        foreach ( array( 'driver sodium available', 'sodium XChaCha20-Poly1305 round trip', 'sodium sealed box round trip (encrypt-only key)',
                         'a changed header, another context or another key does not decrypt', 'sodium Ed25519 sign and verify',
                         'sodium within 5 ms per value' ) as $name )
        {
            $this->assertArrayHasKey( $name, $checks );
            $this->assertTrue( $checks[$name]['ok'], $name . ': ' . $checks[$name]['detail'] );
        }
        $this->assertSame( 'selftest', end( expEncryptionAudit::$recordsForTest )['operation'] );
    }

    /** EN-13 */
    public function testEscrowAndRecovery()
    {
        $recovery = $this->sodium->generateKey( array( 'kind' => 'box' ) );
        $public = new expEncryptionKey( array( 'id' => $recovery->id, 'driver' => 'sodium', 'kind' => 'public', 'public_key' => $recovery->publicKey ) );
        $store = expEncryptionKeyStore::memory( array( $public ) );
        expEncryption::$settingsForTest = array( 'KeySettings' => array( 'RecoveryKey' => $recovery->id ) );
        $key = $this->sodium->generateKey( array( 'kind' => 'secret' ) );
        $secret = $key->secret();
        $store->add( $key );
        $key->setSecret( null );
        $other = $this->sodium->generateKey( array( 'kind' => 'box' ) );
        $this->assertFalse( $store->recover( $key->id, $other->secret() ), 'another recovery key' );
        $this->assertTrue( $store->recover( $key->id, $recovery->secret() ) );
        $this->assertSame( $secret, $store->get( $key->id )->secret() );
        $this->assertFalse( $store->recover( 'sodium-unknown', $recovery->secret() ) );
    }
}

?>
