/**
 * Encryption in the browser (expEncryption): the fields of a form are encrypted to the site's public key before the
 * form is sent, so the plain value never leaves the browser. The server stores the envelope as it comes; only the
 * holder of the site's secret key (the server, by policy) decrypts it.
 *
 *   <form ... data-exp-encrypt-key="{$key.public_key}" data-exp-encrypt-key-id="{$key.key}">
 *       <input name="..." data-exp-encrypt-context="ica:{$attribute.contentclassattribute_id}" />
 *
 * The key comes from the template operator exp_encryption_browser_key(). Libraries: libsodium.js (sealed boxes,
 * X25519) and, for data-exp-encrypt-driver="openpgp" with an armored public key, OpenPGP.js; both served by the
 * kernel (design/standard/javascript/lib/encryption).
 *
 * The envelope: $expenc$1$<driver>$<algorithm>$<key id>$<context>$$<base64url payload>; the header's hash is sealed in
 * front of the value, as expEncryptionSodiumDriver and expEncryptionOpenPGPDriver read it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
( function ( root ) {
    'use strict';

    var CONTEXT = /^[A-Za-z0-9_.:-]{0,64}$/, KEYID = /^[A-Za-z0-9_.:-]{1,64}$/;

    function header( driver, algorithm, keyId, context )
    {
        if ( !KEYID.test( keyId ) || !CONTEXT.test( context ) )
            throw new Error( 'expEncryption: the key id or context is not valid' );
        return '$expenc$1$' + driver + '$' + algorithm + '$' + keyId + '$' + context + '$$';
    }

    function base64Url( bytes )
    {
        var s = '';
        for ( var i = 0; i < bytes.length; i++ )
            s += String.fromCharCode( bytes[i] );
        return btoa( s ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
    }

    function concat( a, b )
    {
        var out = new Uint8Array( a.length + b.length );
        out.set( a, 0 );
        out.set( b, a.length );
        return out;
    }

    /** A sealed box (X25519) of the value to the site's public key; needs window.sodium (libsodium.js). */
    function sealSodium( value, keyId, publicKey, context )
    {
        var sodium = root.sodium;
        return sodium.ready.then( function () {
            var head = header( 'sodium', 'sealedbox-x25519', keyId, context );
            var pk = sodium.from_base64( publicKey, sodium.base64_variants.URLSAFE_NO_PADDING );
            var message = concat( sodium.crypto_generichash( 32, sodium.from_string( head ) ), sodium.from_string( value ) );
            return head + base64Url( sodium.crypto_box_seal( message, pk ) );
        } );
    }

    /** An OpenPGP message of the value to an armored public key; needs window.openpgp (OpenPGP.js). */
    function sealOpenPGP( value, keyId, armoredKey, context )
    {
        var openpgp = root.openpgp, head = header( 'openpgp', 'openpgp', keyId, context );
        return root.crypto.subtle.digest( 'SHA-256', new TextEncoder().encode( head ) ).then( function ( hash ) {
            return openpgp.readKey( { armoredKey: armoredKey } ).then( function ( key ) {
                return openpgp.createMessage( { binary: concat( new Uint8Array( hash ), new TextEncoder().encode( value ) ) } ).then( function ( message ) {
                    return openpgp.encrypt( { message: message, encryptionKeys: key, format: 'binary' } );
                } );
            } );
        } ).then( function ( bytes ) {
            return head + base64Url( bytes );
        } );
    }

    /**
     * The envelope of a value.
     *
     * @param {string} value
     * @param {string} context
     * @param {{driver: string, key: string, public_key: string}} key
     * @return {Promise<string>}
     */
    function encryptValue( value, context, key )
    {
        if ( ( key.driver || 'sodium' ) === 'openpgp' )
            return sealOpenPGP( value, key.key, key.public_key, context );
        return sealSodium( value, key.key, key.public_key, context );
    }

    function onSubmit( event )
    {
        var form = event.target;
        if ( !form || !form.getAttribute || !form.getAttribute( 'data-exp-encrypt-key' ) || form.getAttribute( 'data-exp-encrypted' ) === '1' )
            return;
        var key = { driver: form.getAttribute( 'data-exp-encrypt-driver' ) || 'sodium', key: form.getAttribute( 'data-exp-encrypt-key-id' ),
                    public_key: form.getAttribute( 'data-exp-encrypt-key' ) };
        var fields = form.querySelectorAll( '[data-exp-encrypt-context]' ), jobs = [];
        event.preventDefault();
        Array.prototype.forEach.call( fields, function ( field ) {
            if ( field.value === '' || field.value.indexOf( '$expenc$' ) === 0 )
                return;
            jobs.push( encryptValue( field.value, field.getAttribute( 'data-exp-encrypt-context' ), key ).then( function ( envelope ) {
                field.value = envelope;
            } ) );
        } );
        Promise.all( jobs ).then( function () {
            // the button that sent the form says which action it was
            if ( event.submitter && event.submitter.name )
            {
                var hidden = document.createElement( 'input' );
                hidden.type = 'hidden';
                hidden.name = event.submitter.name;
                hidden.value = event.submitter.value;
                form.appendChild( hidden );
            }
            form.setAttribute( 'data-exp-encrypted', '1' );
            form.submit();
        }, function ( error ) {
            form.setAttribute( 'data-exp-encrypt-error', String( error && error.message || error ) );
            if ( root.console )
                root.console.error( 'expEncryption: the form was not sent, its values could not be encrypted', error );
        } );
    }

    root.expEncryption = { encryptValue: encryptValue, header: header };
    if ( root.document && root.document.addEventListener )
        root.document.addEventListener( 'submit', onSubmit, true );
}( typeof window !== 'undefined' ? window : globalThis ) );
