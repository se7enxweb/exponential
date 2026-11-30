<?php
/**
 * Accounts without passkey prompts (doc/eng-us/guides/passkeys.md, "Accounts without passkey prompts"),
 * [PasskeySettings] PromptExcludeUserIDs[] and PromptExcludeGroupIDs[], without a database.
 *
 *  PP-01 the shipped settings/site.ini lists nobody
 *  PP-02 parse(): ids, logins (any case) and group ids; empty, zero and negative entries are left out
 *  PP-03 matches(): by id, by login, by group; the groups are asked only when groups are listed
 *  PP-04 browserQuiet(): only the cookie "1" and only while a list is set
 *  PP-05 cookieChange(): set for a listed account, cleared for another one, left alone otherwise
 *  PP-06 quietCombinations(): without a passkey first, the passkey of the same strength as "Or:", never a weaker one
 *        than the account could answer without its passkey; an account with only a passkey keeps it
 *  PP-07 signInCounts(): a password sign-in of a listed account counts, as "Verify it's you" would ask the password
 *  PP-08 exp_passkey.js starts no autofill for expAutofill false and never hands that key to WebAuthn
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expPasskeyPromptsTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    public function testShippedSettingsListNobody()
    {
        $ini = file_get_contents( self::root() . '/settings/site.ini' );
        $this->assertSame( 1, preg_match( '/\[PasskeySettings\](.*?)\n\[/s', $ini, $m ) );
        $this->assertStringContainsString( "\nPromptExcludeUserIDs[]\n", $m[1] );
        $this->assertStringContainsString( "\nPromptExcludeGroupIDs[]\n", $m[1] );
        $this->assertSame( 0, preg_match( '/^PromptExclude\w+\[\]=/m', $m[1] ) );
        $this->assertFalse( expPasskeyPrompts::anyListed( expPasskeyPrompts::parse( array() ) ) );
    }

    public function testParse()
    {
        $s = expPasskeyPrompts::parse( array( 'PromptExcludeUserIDs' => array( ' 392 ', 'Graham', '', '0', '-4', '392', 'graham' ),
                                              'PromptExcludeGroupIDs' => array( '12', 'editors', '0', ' 13 ' ) ) );
        $this->assertSame( array( 392 ), $s['user_ids'] );
        $this->assertSame( array( 'graham', '-4' ), $s['logins'] );
        $this->assertSame( array( 12, 13 ), $s['group_ids'] );
        $this->assertTrue( expPasskeyPrompts::anyListed( $s ) );
    }

    public function testMatches()
    {
        $s = expPasskeyPrompts::parse( array( 'PromptExcludeUserIDs' => array( '392', 'Someone' ) ) );
        $this->assertTrue( expPasskeyPrompts::matches( $s, 392, 'other', array() ) );
        $this->assertTrue( expPasskeyPrompts::matches( $s, 10, 'SOMEONE', array() ) );
        $this->assertFalse( expPasskeyPrompts::matches( $s, 14, 'admin', array( 12 ) ) );
        // no group listed: the groups are never looked up
        $asked = false;
        expPasskeyPrompts::matches( $s, 14, 'admin', function () use ( &$asked ) {
            $asked = true;
            return array( 12 );
        } );
        $this->assertFalse( $asked );

        $g = expPasskeyPrompts::parse( array( 'PromptExcludeGroupIDs' => array( '12' ) ) );
        $this->assertTrue( expPasskeyPrompts::matches( $g, 14, 'admin', function () {
            return array( '4', '12' );
        } ) );
        $this->assertFalse( expPasskeyPrompts::matches( $g, 14, 'admin', array( 4, 13 ) ) );
    }

    public function testBrowserQuiet()
    {
        $listed = expPasskeyPrompts::parse( array( 'PromptExcludeUserIDs' => array( '392' ) ) );
        $none = expPasskeyPrompts::parse( array() );
        $this->assertTrue( expPasskeyPrompts::browserQuiet( $listed, array( expPasskeyPrompts::COOKIE => '1' ) ) );
        $this->assertFalse( expPasskeyPrompts::browserQuiet( $listed, array() ) );
        $this->assertFalse( expPasskeyPrompts::browserQuiet( $listed, array( expPasskeyPrompts::COOKIE => 'yes' ) ) );
        // the cookie means nothing once nobody is listed any more
        $this->assertFalse( expPasskeyPrompts::browserQuiet( $none, array( expPasskeyPrompts::COOKIE => '1' ) ) );
    }

    public function testCookieChange()
    {
        $this->assertSame( '1', expPasskeyPrompts::cookieChange( true, false ) );
        $this->assertSame( '', expPasskeyPrompts::cookieChange( false, true ) );
        $this->assertNull( expPasskeyPrompts::cookieChange( true, true ) );
        $this->assertNull( expPasskeyPrompts::cookieChange( false, false ) );
    }

    public function testQuietCombinations()
    {
        $f = expReauth::parseFactors( array() );
        // password and passkey: the password, the passkey alone beside it (instead of the password AND the passkey)
        $this->assertSame( array( array( 'password' ), array( 'passkey' ) ),
                           expReauth::quietCombinations( array( 'password', 'passkey' ), $f ) );
        // with the authenticator app: the password and the code, the password and a passkey beside it; never weaker
        $this->assertSame( array( array( 'password', 'code' ), array( 'password', 'passkey' ) ),
                           expReauth::quietCombinations( array( 'password', 'passkey', 'code' ), $f ) );
        // no passkey: the same as for anybody
        $this->assertSame( expReauth::combinations( array( 'password', 'code' ), $f ),
                           expReauth::quietCombinations( array( 'password', 'code' ), $f ) );
        // only a passkey: it stays, or the account could not confirm at all
        $this->assertSame( array( array( 'passkey' ) ), expReauth::quietCombinations( array( 'passkey' ), $f ) );
        $this->assertSame( array(), expReauth::quietCombinations( array(), $f ) );
        // a site whose Factors[] has no passkey line of that strength offers no passkey
        $this->assertSame( array( array( 'password' ) ),
                           expReauth::quietCombinations( array( 'password', 'passkey' ), expReauth::parseFactors( array( 'password+passkey', 'password' ) ) ) );
        $this->assertSame( expReauth::combinations( array( 'password', 'passkey' ), $f ),
                           expReauth::combinationsFor( array( 'password', 'passkey' ), $f, false ) );
    }

    public function testSignInCounts()
    {
        $f = expReauth::parseFactors( array() );
        $this->assertFalse( expReauth::signInCounts( array( 'password', 'passkey' ), $f, array( 'password' ) ) );
        $this->assertTrue( expReauth::signInCounts( array( 'password', 'passkey' ), $f, array( 'password' ), true ) );
        $this->assertTrue( expReauth::signInCounts( array( 'password', 'passkey' ), $f, array( 'passkey' ), true ) );
        $this->assertFalse( expReauth::signInCounts( array( 'password', 'passkey', 'code' ), $f, array( 'password' ), true ) );
    }

    public function testScriptHonoursTheHint()
    {
        $js = file_get_contents( self::root() . '/design/standard/javascript/exp_passkey.js' );
        $this->assertStringContainsString( "o.expAutofill === false", $js );
        $this->assertStringContainsString( "delete copy.expAutofill;", $js );
    }
}
