<?php
/**
 * The template operators of the encryption system (expEncryptionOperators) over a store in memory, without a database.
 *
 *  EO-01 - exp_encrypt makes an envelope with the context asked for; exp_decrypt gives the text back to a user who may
 *          decrypt (and keeps the page out of the caches), '' to one who may not, '' for a wrong context or plain text
 *  EO-02 - exp_sign and exp_verify; a failure is an empty result, never an error
 *  EO-03 - The operators are registered in kernel/common/eztemplateautoload.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('encryption')]
class expEncryptionOperatorsTest extends PHPUnit\Framework\TestCase
{
    /** @var bool */
    private $allowed = true;

    protected function setUp(): void
    {
        if ( !function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) )
            $this->markTestSkipped( 'The sodium extension is not loaded' );
        $sodium = new expEncryptionSodiumDriver();
        $keys = array( $sodium->generateKey( array( 'kind' => 'secret' ) ), $sodium->generateKey( array( 'kind' => 'sign' ) ) );
        $keys[0]->owner = $keys[1]->owner = 'site';
        expEncryption::setInstance( new expEncryption( new expEncryptionDriverRegistry( array( 'sodium' => $sodium ) ), expEncryptionKeyStore::memory( $keys ) ) );
        expEncryption::$settingsForTest = array();
        expEncryptionAudit::$recordsForTest = array();
        expEncryptionCachePolicy::$recordOnlyForTest = true;
        expEncryptionCachePolicy::reset();
        expEncryptionAccess::$deciderForTest = function () { return $this->allowed; };
    }

    protected function tearDown(): void
    {
        expEncryption::setInstance( null );
        expEncryption::$settingsForTest = null;
        expEncryptionAudit::$recordsForTest = null;
        expEncryptionCachePolicy::$recordOnlyForTest = false;
        expEncryptionCachePolicy::reset();
        expEncryptionAccess::$deciderForTest = null;
    }

    /** A new request with the same keys: nothing it encrypted itself */
    private function newRequest()
    {
        $old = expEncryption::instance();
        expEncryption::setInstance( new expEncryption( $old->registry(), $old->keyStore() ) );
        expEncryptionCachePolicy::reset();
    }

    /** EO-01 */
    public function testEncryptAndDecrypt()
    {
        $stored = expEncryptionOperators::apply( 'exp_encrypt', 'Formularnotiz', array( 'context' => 'form:notes', 'key' => '' ) );
        $this->assertStringStartsWith( '$expenc$1$sodium$xchacha20poly1305$', $stored );
        $this->assertSame( 'form:notes', expEncryptionEnvelope::describe( $stored )['context'] );
        $this->newRequest();
        $this->assertSame( 'Formularnotiz', expEncryptionOperators::apply( 'exp_decrypt', $stored, array( 'context' => 'form:notes' ) ) );
        $this->assertSame( 'never', expEncryptionCachePolicy::applied() );
        $this->newRequest();
        $this->assertSame( '', expEncryptionOperators::apply( 'exp_decrypt', $stored, array( 'context' => 'form:other' ) ) );
        $this->assertSame( '', expEncryptionOperators::apply( 'exp_decrypt', 'plain', array( 'context' => null ) ) );
        $this->allowed = false;
        $this->newRequest();
        $this->assertSame( '', expEncryptionOperators::apply( 'exp_decrypt', $stored, array( 'context' => null ) ) );
        $this->assertNull( expEncryptionCachePolicy::applied() );
    }

    /** EO-02 */
    public function testSignVerifyAndFailures()
    {
        $signature = expEncryptionOperators::apply( 'exp_sign', 'data', array( 'key' => '' ) );
        $this->assertStringStartsWith( '$expsig$1$sodium$ed25519$', $signature );
        $this->assertTrue( expEncryptionOperators::apply( 'exp_verify', 'data', array( 'signature' => $signature ) ) );
        $this->assertFalse( expEncryptionOperators::apply( 'exp_verify', 'other', array( 'signature' => $signature ) ) );
        $operators = new expEncryptionOperators();
        $value = 'x';
        $operators->modify( null, 'exp_encrypt', array(), '', '', $value, array( 'context' => 'bad$context', 'key' => '' ) );
        $this->assertSame( '', $value, 'an invalid context is an empty result' );
        $value = 'x';
        $operators->modify( null, 'exp_encryption_protected', array(), '', '', $value, array() );
        $this->assertFalse( $value );
    }

    /** EO-03 */
    public function testRegistered()
    {
        $eZTemplateOperatorArray = array();
        include dirname( __DIR__, 5 ) . '/kernel/common/eztemplateautoload.php';
        $found = array_values( array_filter( $eZTemplateOperatorArray, function ( $o ) { return ( $o['class'] ?? '' ) === 'expEncryptionOperators'; } ) );
        $this->assertCount( 1, $found );
        $this->assertSame( ( new expEncryptionOperators() )->operatorList(), $found[0]['operator_names'] );
    }
}

?>
