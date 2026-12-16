Libraries of the encryption system (expEncryption) for encryption in the browser, served by the kernel (no CDN).
Loaded by design/standard/javascript/exp_encryption.js through ezjscore (ezscript_require). Unchanged copies of the
published npm packages; integrity is the sha512 of the npm tarball.

libsodium.js           libsodium 0.8.4 (dist/modules/libsodium.js)                    ISC, LICENSE-libsodium.txt
  sha512-lMcYaRi0zcs7tarATsQUYC7rstliIXZuoq0c6zXSgNtSNtdvBgkSegjWhpMJAXzKX3SUSwIp7+zEsob+j3LuRw==
libsodium-wrappers.js  libsodium-wrappers 0.8.4 (dist/modules/libsodium-wrappers.js)  ISC, LICENSE-libsodium.txt
  sha512-mu8aAWucZjTB5O/BtGXtW4e1agy7uHxNYG7zPthmmD1jU43LCDmSWZLN4JhflbdPXj3yDO4lxM1O9hLDgIOXDw==
openpgp.min.js         openpgp 6.3.3 (dist/openpgp.min.js)                            LGPL-3.0-or-later, LICENSE-openpgp.txt
  sha512-W0foQI+Zb7/TCy7Z50gqZejYe3oJkiZJ9OSV4ImuRT8MmoKOJhtAMvRm6w9STlyYluLiuezG7+0Qdqbcmmx7ig==

To update: download the new tarballs from registry.npmjs.org, check their integrity against the registry, copy the
same files, update this list, and run the encryption tests (expEncryptionBrowserTest runs the script with node).
