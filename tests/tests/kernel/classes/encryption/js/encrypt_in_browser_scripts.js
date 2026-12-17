// Runs the browser encryption of the kernel (design/standard/javascript/exp_encryption.js with the vendored
// libsodium.js and OpenPGP.js) in node, in a context that looks like a browser page (window, crypto, WebAssembly; no
// process, no require), for expEncryptionBrowserTest.
// Usage: node encrypt_in_browser_scripts.js <kernel root> <driver> <key id> <public key file> <context> <value file>
'use strict';
const fs = require( 'fs' ), vm = require( 'vm' ), path = require( 'path' );
const [ root, driver, keyId, keyFile, context, valueFile ] = process.argv.slice( 2 );
const page = { crypto: globalThis.crypto, TextEncoder, TextDecoder, btoa, atob, URL, console, WebAssembly, setTimeout, clearTimeout,
               queueMicrotask, Uint8Array, ArrayBuffer, Promise, ReadableStream: globalThis.ReadableStream,
               WritableStream: globalThis.WritableStream, TransformStream: globalThis.TransformStream };
page.window = page;
page.self = page;
vm.createContext( page );
const lib = path.join( root, 'design/standard/javascript' );
const scripts = driver === 'openpgp' ? [ 'lib/encryption/openpgp.min.js' ] : [ 'lib/encryption/libsodium.js', 'lib/encryption/libsodium-wrappers.js' ];
for ( const script of scripts.concat( [ 'exp_encryption.js' ] ) )
    vm.runInContext( fs.readFileSync( path.join( lib, script ), 'utf8' ), page, { filename: script } );
page.expEncryption.encryptValue( fs.readFileSync( valueFile, 'utf8' ), context,
                                 { driver: driver, key: keyId, public_key: fs.readFileSync( keyFile, 'utf8' ) } )
    .then( envelope => { process.stdout.write( envelope ); } )
    .catch( error => { process.stderr.write( String( error && error.stack || error ) ); process.exit( 1 ); } );
