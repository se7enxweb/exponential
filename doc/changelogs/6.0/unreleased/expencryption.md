## 2026-12-15: the kernel's encryption system, expEncryption

Guide: [Encryption: protecting stored content](../../eng-us/guides/encryption/README.md). Upgrade step
`6.0.15-encryption-tables`.

### Added

- Added: `expEncryption`, the kernel's encryption system (`kernel/classes/encryption/`): one service in front of
  drivers (`expEncryptionDriver`, `expEncryptionDriverRegistry`, `encryption.ini [DriverSettings]`; extensions add
  their own), a self-describing stored format (`expEncryptionEnvelope`: version, driver, algorithm, key, context and
  flags bound into the encryption), keys whose secret parts live in the secret store (`expEncryptionKeyStore`,
  `exp_encryption_key`), sign/verify, hashing, keyed hashes and blind indexes, a per-request cache of decrypted values
  and a self-test.
- Added: the libsodium driver `expEncryptionSodiumDriver`: XChaCha20-Poly1305, X25519 sealed boxes, Ed25519.
- Added: an **Encrypt** checkbox and a search mode (not indexed, exact match only, plain text) per class attribute
  for every datatype that keeps a string (`ezstring`, `eztext`, `ezemail`, `ezisbn`, `ezxmltext`; more through
  `encryption.ini [ContentSettings] StringBackedDatatypes[]`). The hooks are in the base class `eZDataType`
  (`isEncryptionSupported()`, `encryptedStorageFields()`, `encryptStoredString()`, `decryptStoredString()`,
  `encryptionSortKey()`), so a string datatype needs no code and another datatype overrides them like
  `toString()`/`fromString()`.
- Added: the policies `encryption/decrypt` (limitations Class, Section, Subtree), `encryption/manage`,
  `encryption/userkeys` and `encryption/audit` (module `encryption`).
- Added: the audit of the encryption system in `var/log/encryption.log` and the table `exp_encryption_audit`; never a
  value, a key or an envelope.
- Added: `./console exp:encryption:status`, `exp:encryption:selftest`, `exp:encryption:keys:list`,
  `exp:encryption:keys:generate`, `exp:encryption:encrypt`, `exp:encryption:decrypt` (stdin to stdout) and
  `exp:encryption:reencrypt` (the existing values of an attribute, every version, draft and translation, in batches).
- Added: the tables `exp_encryption_key`, `exp_encryption_setting` and `exp_encryption_audit` in the kernel schema of
  every engine and the 6.0.0 to 6.0.15 update files; upgrade step `expUpgradeStepEncryptionTables`.
- Added: `expPersistentStoreHooks`: a persistent object whose stored values differ from its working ones is called by
  `eZPersistentObject::storeObject()` right before and after its row is written.
- Added: `doc/eng-us/guides/encryption/README.md` and `doc/ger-de/anleitungen/verschluesselung/README.md`.

### Updated

- Updated: a page that shows a decrypted value is kept by no cache by default (`encryption.ini [EncryptionSettings]
  CacheMode=never`): no view cache, `Cache-Control: private, no-store`, and the role-aware HTTP cache, Velocity's
  response cache, LiteSpeed and Varnish skip it.
- Updated: an encrypted value never reaches the sort key, the object name, the URL alias or the search index (unless
  its search mode says otherwise).

## 2026-12-15: the OpenPGP driver of the encryption system

### Added

- Added: `expEncryptionOpenPGPDriver`: OpenPGP through GnuPG 2.1+ (`gpg`, Gpg4win on Windows), Ed25519 keys with a
  Curve25519 encryption subkey, values encrypted to the site's key pair or to a user's public key, detached
  signatures; the secret part in the node's keyring (passphrase-protected) and in the secret store, imported by a
  node that lacks it. A payload made without an envelope header is a plain OpenPGP message any OpenPGP program reads.
- Added: `expEncryptionProcess`: the encryption tools run as argument lists through pipes, plain text and
  passphrases never in a file or on a command line.
- Added: `./console exp:encryption:keys:import` (a public key of a user or form) and `exp:encryption:keys:export`
  (the public part of a key).

## 2026-12-15: the SSH key driver of the encryption system

### Added

- Added: `expEncryptionSSHDriver`: values encrypted to SSH public keys in the age format (`ssh-ed25519` in PHP with
  sodium, `ssh-rsa` with RSA-OAEP through the openssl binary), read by age and rage; SSH signatures in the format of
  `ssh-keygen -Y sign`, verified by `ssh-keygen -Y verify` and by the driver; Ed25519 keys whose secret part is an
  OpenSSH private key in the secret store. Tests check every direction against age, ssh-keygen and openssl.

## 2026-12-15: the X.509 driver of the encryption system

### Added

- Added: `expEncryptionX509Driver`: values encrypted to the key of an X.509 certificate in memory with PHP's openssl
  extension (EC P-256 by ECDH and HKDF, or RSA with an OAEP-wrapped content key; AES-256-GCM with the envelope header
  as associated data), SHA-256 signatures the openssl binary verifies, new keys with a self-signed certificate
  (`encryption.ini [X509Settings]`), certificates imported as the public keys of users.

### Updated

- Updated: `expEncryption::encrypt()` uses the algorithm of the key it encrypts to (an RSA certificate, an ssh-rsa
  key) and the driver's default otherwise.

## 2026-12-15: template operators of the encryption system

### Added

- Added: the template operators `exp_encrypt`, `exp_decrypt` (by the policy `encryption/decrypt` without
  limitations; the page is then kept out of the caches), `exp_sign`, `exp_verify` and `exp_encryption_protected`
  (`expEncryptionOperators`).

## 2026-12-15: encrypted form submissions

### Added

- Added: a collected value (form submission) of a class attribute with **Encrypt** on is stored encrypted in
  `ezinfocollection_attribute` (context `ica:<class attribute id>`), through `expPersistentStoreHooks` on
  `eZInformationCollectionAttribute`, and read by users with `encryption/decrypt` on the form's object.
- Added: `expEncryptionContent::outgoing()`: the mail of a form submission shows an encrypted value as a notice with a
  link to read it after signing in (`encryption.ini [MailSettings] MissingKeyFallback`: notice, plain, refuse).

## 2026-12-15: Setup > Encryption and the encryption audit in the administration

### Added

- Added: Setup > Encryption (`encryption/setup`, policy `encryption/manage`): the state of the encryption system,
  the drivers found on the server, the keys (never their secret parts), the encrypted class attributes, the notice to
  back up the secret store key, the self-test, making and retiring keys; admin and admin4 designs, shared components
  only, English and German.
- Added: the encryption audit (`encryption/audit`, policy `encryption/audit`), newest first, filtered by operation
  with view parameters.

## 2026-12-15: key rotation and the re-encryption job

### Added

- Added: storing a class after its **Encrypt** setting changed encrypts or decrypts the stored values of every version,
  draft and translation: in the background with expqueue (job type `encryption.reencrypt`,
  `expEncryptionReencryptQueueHandler`, progress in Setup > Job queue), else at once up to
  `encryption.ini [PerformanceSettings] SyncLimit` values.
- Added: `./console exp:encryption:keys:rotate`: a new site key, the active ones retired (they still decrypt), and every
  value of an encrypted class attribute encrypted again with the new key.

### Fixed

- Fixed: unchecking **Encrypt** in the class edit of an attribute that had it on reaches the defined class version.

## 2026-12-15: encrypted mail (PGP/MIME and S/MIME)

### Added

- Added: `expEncryptionMailer`: a mail sent as PGP/MIME (RFC 3156, `multipart/encrypted` with an OpenPGP message to
  every receiver's key) or S/MIME (`application/pkcs7-mime`, enveloped-data, AES-256, to every receiver's
  certificate) through every transport; the mail of a form submission with encrypted values goes out encrypted when
  every receiver has a key (`encryption.ini [MailSettings] Format`, `RecipientKeys[]`), else with the notice and link.
- Added: `eZMail::setContentTypeParameters()`: more parameters of the Content-Type header (`protocol` of
  `multipart/encrypted`), in the headers of every transport and in `expMailMultipartBody`, which also carries a
  prepared single part of another main type (the base64 body of S/MIME).

## 2026-12-15: users' own encryption keys

### Added

- Added: My encryption keys (`encryption/userkeys`, policy `encryption/userkeys`): a user adds their OpenPGP, SSH or
  X.509 public keys (a private key is refused, never stored) and revokes them; mail for them is encrypted to these keys.

## 2026-12-15: finding encrypted values by exact match

### Added

- Added: `fetch( 'encryption', 'exact_match', hash( 'value', ..., 'class_attribute', ... ) )`
  (`expEncryptionSearch`): the readable objects whose published version holds a value in an attribute of the search
  mode blind, by its keyed hash in the sort key, through the persistent object layer on every engine.

## 2026-12-15: encryption in the browser

### Added

- Added: `design/standard/javascript/exp_encryption.js`: a form's fields marked `data-exp-encrypt-context` are encrypted
  in the browser to the site's key pair (libsodium sealed box) or an OpenPGP key (OpenPGP.js) before the form is sent;
  the template operator `exp_encryption_browser_key()` gives the key. libsodium.js 0.8.4 (ISC) and OpenPGP.js 6.3.3
  (LGPL-3.0-or-later) are served by the kernel from `design/standard/javascript/lib/encryption` (README.txt lists their
  integrity).
- Added: the validation of a content edit and of a form submission accepts such a value for an encrypted class
  attribute when it decrypts for the attribute's context; it is stored as it came.

## 2026-12-15: KMS/HSM wrapping and the recovery key of the encryption system

### Added

- Added: `expEncryptionKmsProvider` and `expEncryptionKmsCommandProvider` (`encryption.ini [KeySettings] KmsProvider`,
  `[KmsCommandSettings]`): the secret parts of new keys kept wrapped by a KMS/HSM through two commands of the
  operator's choice, never on a command line or in a file.
- Added: escrow (`[KeySettings] RecoveryKey`, off by default): every new key's secret part also sealed to a recovery
  key kept offline; `./console exp:encryption:keys:recover` brings a key back.

## 2026-12-15: help pages and Windows checks of the encryption system

### Added

- Added: the help center pages `doc/eng-us/help/encryption.md` and `doc/ger-de/hilfe/verschluesselung.md`, shown on
  Setup > Encryption, My encryption keys and the audit.
- Added: the Windows workflow runs the encryption tests against Gpg4win, Windows OpenSSH and Git's openssl
  (`EXP_TEST_ENCRYPTION_TOOLS=1`), allowed to fail while the Windows paths are new.

## 2026-12-15: shop encryption (first part)

### Added

- Added: `expEncryptionShop` and `shop.ini [EncryptionSettings]` per shop siteaccess (off by default): the account XML
  and extra data of orders (`ezorder.data_text_1`, `data_text_2`) stored encrypted under the siteaccess's own key, the
  e-mail column as a keyed hash; read by the customer of the order, or with shop/administrate and encryption/decrypt
  for the siteaccess (new limitation SiteAccess). eZOrder implements `expPersistentStoreHooks`.
- Added: order mails (confirmation) of a shop siteaccess that encrypts orders go out encrypted (PGP/MIME or S/MIME)
  to a receiver with a key, else as a notice with the order number and a link to read it after signing in
  (`shop.ini [EncryptionSettings] MailMode`: notice, plain).
- Updated: the customer order views find the orders of a customer by the keyed hash of the address as well.
- Added: `./console exp:encryption:shop:reencrypt` (the orders of a siteaccess in line with its shop encryption, also
  after a key change), `exp:encryption:shop:anonymize` (the personal data of orders older than
  `[EncryptionSettings] RetentionDays`, or of one customer, removed; orders, items and totals stay) and
  `exp:encryption:shop:export` (one customer's data decrypted, as JSON); each audited.
- Added: Setup > Encryption > Shop encryption (`encryption/shop`, policy `encryption/manage`): one switch per shop
  siteaccess with its fields, e-mail search, order mail mode, retention and key, written into the siteaccess's
  `shop.ini.append.php`; saving asks for the password again; switching rewrites the existing orders (expqueue job, or
  at once up to SyncLimit).
- Added: one data key per order (`shop.ini [EncryptionSettings] OrderKeys`, on by default) wrapped by the siteaccess
  key; retention and erasure destroy it first (crypto-shredding, `expEncryptionKeyStore::shred()`).
- Added: the option texts of basket and order items encrypted with `FieldList[]=item_options`; generated order files
  (invoices, delivery notes, labels) encrypted at rest through `expEncryptionShop::storeOrderFile()`/`readOrderFile()`.
