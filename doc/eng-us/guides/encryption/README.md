# Encryption: protecting stored content

This guide is for administrators and developers of Exponential 6.0.15+. It shows how to store the values of a class
attribute encrypted, who sees them, what search, sorting and the caches do with them, and how the keys are kept. The
kernel's encryption system is called **expEncryption**; it is driver-based, so one stored format serves several
encryption systems. The kernel brings four drivers: libsodium (XChaCha20-Poly1305, X25519 sealed boxes, Ed25519; the
default), OpenPGP (GnuPG 2.1+, Curve25519 keys), SSH keys (the age format to ssh-ed25519 and ssh-rsa keys, SSH
signatures) and X.509 certificates (EC P-256 or RSA-3072 with AES-256-GCM, signatures).

[Guides](../README.md) · Related: [Secret store](../../features/6.0/secret-store.md), [Caches](../caches.md)

## What you'll have at the end

- An attribute (for example the e-mail address of a contact form, or a note on a patient record) whose values are
  stored as envelopes in the database, readable only by users with the policy `encryption/decrypt`.
- The site key made, its secret part in the secret store, and the store's key backed up.
- `./console exp:encryption:selftest` passing on every node.

## Before you start

1. Run the upgrade so the tables exist: `./console exp:upgrade --apply` (step `6.0.15-encryption-tables`:
   `exp_encryption_key`, `exp_encryption_setting`, `exp_encryption_audit`; the secret store's `exp_secret` too).
2. Check the system: `./console exp:encryption:status` and `./console exp:encryption:selftest`.
3. **Back up the secret store's key** (`EXP_SECRET_KEY` or `var/secrets/exp_secret.key`) together with the database.
   Every encrypted value depends on it: a database backup without it can decrypt nothing, and that is the point.
   On a cluster the key is the same on every node, like every other secret.

## Turning encryption on for an attribute

1. Setup > Classes, edit the class, find the attribute (a text line, text block, e-mail, ISBN or XML block).
2. Check **Encrypt**. Choose what the search index gets:
   - **Not indexed** (default): nothing.
   - **Exact match only**: a keyed hash of the value (a blind index); a search for the exact value finds it, nothing
     else does.
   - **Plain text**: the value itself. The search index then holds the value unencrypted; choose this only when the
     index is protected as well as the database.
3. Store the class. New and changed values are encrypted from now on.
4. Encrypt the values that exist already, every version, draft and translation:

   ```bash
   ./console exp:encryption:reencrypt --class-attribute=<id>            # counts what would change
   ./console exp:encryption:reencrypt --class-attribute=<id> --apply    # rewrites them in batches, clears their caches
   ```

   Run it again at any time: values already right are left alone. After turning Encrypt off, the same command
   decrypts the stored values back.

The first encryption without a key makes the **site key** (sodium) and puts its secret part in the secret store;
`exp:encryption:status` then shows a notice to back up the store's key.

### Which datatypes can be encrypted

| Datatypes | Encrypt |
|---|---|
| Text line (`ezstring`), text block (`eztext`), e-mail (`ezemail`), ISBN (`ezisbn`), XML block (`ezxmltext`) | Yes, without any setting |
| Image (`ezimage`) | When a site lists it in `encryption.ini [ContentSettings] StringBackedDatatypes[]`. This encrypts what the attribute stores (names, alternative text, sizes), not the image files |
| Authors (`ezauthor`), matrix (`ezmatrix`), options (`ezoption`, `ezmultioption`, `ezmultioption2`, `ezrangeoption`), object relations (`ezobjectrelationlist`), prices (`ezprice`, `ezmultiprice`) | No, also when a site lists them. An empty field of these datatypes is stored as a value too, so it can't be told from a new one; the relations and the amounts are also kept in other places, which Encrypt doesn't reach |
| User account (`ezuser`) | No, also when a site lists it. The account is in a table of its own, which Encrypt doesn't reach; the attribute holds it only while a version is a draft, and publishing has to read it |
| Everything else (numbers, dates, files, ...) | Not offered |

The class editor shows for the datatypes in the third and fourth row that Encrypt isn't possible.

**An attribute of such a datatype that already has Encrypt on** keeps it:

- Its values stay encrypted, and users with `encryption/decrypt` read and change them as before. New values are
  encrypted too.
- A form saved by a user without `encryption/decrypt` leaves the stored value as it is, also when something was typed in. The
  relations of an object relation list stay with it. For a user account a posted account is a new draft, as before; a draft
  that is stored encrypted takes effect whoever publishes it.
- `exp:encryption:reencrypt` encrypts no more plain values of it, says how many there are, and ends with exit code 1. A
  new key still reaches the encrypted ones.
- Once Encrypt is off, the values are decrypted and it can't be turned on again.

## Finding an encrypted value

An attribute in the search mode **Exact match only** keeps a keyed hash of its value in its sort key. A template finds
the objects whose published version holds a value without the value ever being stored in clear, on every database:

```
{def $found = fetch( 'encryption', 'exact_match', hash( 'value', $email, 'class_attribute', 123 ) )}
```

The objects are filtered by `content/read`; their values are shown decrypted only to users with `encryption/decrypt`.

## Form submissions

An attribute that collects information (a contact form field) uses the same **Encrypt** checkbox: each submitted
value is stored encrypted in the collected information, with its own context, and read in Setup > Collected
information by users with `encryption/decrypt` on the form. The mail a form sends to its receiver never carries an
encrypted value in clear: by default it has a notice with a link to read the submission after signing in
(`encryption.ini [MailSettings] MissingKeyFallback=notice`; `plain` sends the values, `refuse` leaves them out).

## Encryption in the browser

A form can encrypt its fields before it is sent, so the plain value never leaves the visitor's browser. The kernel
serves the libraries itself (libsodium.js and OpenPGP.js in `design/standard/javascript/lib/encryption`, no CDN). In the
template of the form:

```
{def $key = exp_encryption_browser_key()}
{ezscript_require( array( 'lib/encryption/libsodium.js', 'lib/encryption/libsodium-wrappers.js', 'exp_encryption.js' ) )}
<form method="post" action={'content/action'|ezurl} data-exp-encrypt-key="{$key.public_key|wash}" data-exp-encrypt-key-id="{$key.key|wash}">
    <input type="text" name="ContentObjectAttribute_ezstring_data_text_{$attribute.id}"
           data-exp-encrypt-context="ica:{$attribute.contentclassattribute_id}" />
```

Use `cca:<class attribute id>` as the context in a content edit form and `ica:<class attribute id>` in a form that
collects information. Each value becomes a sealed box to the site's key pair (made on first use); the server accepts
it when it decrypts for that context and stores it as it came. With `data-exp-encrypt-driver="openpgp"` and an armored
OpenPGP public key, OpenPGP.js makes an OpenPGP message instead.

## Encrypted mail

When every receiver of a form's mail has a key, the mail is sent encrypted with the values themselves: PGP/MIME
(`encryption.ini [MailSettings] Format=pgpmime`, the default) to their OpenPGP keys, or S/MIME (`Format=smime`) to
their X.509 certificates. A receiver's key is a public key of the user with that address (imported for
`user:<id>`) or one named in `[MailSettings] RecipientKeys[<e-mail>]=<key id>`. When one receiver has no key, the mail
goes out with the notice and the link instead. The same works through SMTP, sendmail and the file transport.

## Turning Encrypt on or off, and rotating the key

Storing the class after checking or unchecking **Encrypt** brings the stored values in line: with the job queue
(expqueue) active, a background job (`encryption.reencrypt`, with progress in Setup > Job queue) encrypts or
decrypts every version, draft and translation; without it, the class store does it at once for up to
`[PerformanceSettings] SyncLimit` values (1000) and records in the audit what to run for more.

A value that is still stored encrypted after Encrypt was turned off stays when a user who may not see it saves the form;
the command decrypts it.

```bash
./console exp:encryption:keys:rotate     # a new site key; the old one retired (it still decrypts); every value re-encrypted
```

## A KMS or HSM, and a recovery key

With `[KeySettings] KmsProvider` set to a class implementing `expEncryptionKmsProvider`, the secret store keeps only the
wrapped secret part of every new key; the service unwraps it when an operation needs it. The kernel brings
`expEncryptionKmsCommandProvider`, which runs two commands of your choice (`[KmsCommandSettings] WrapCommand[]`,
`UnwrapCommand[]`: base64 on stdin, the result on stdout; `{key}` is the key id), so any Vault, cloud KMS or PKCS#11
tool can do the wrapping.

Escrow is off by default. With `[KeySettings] RecoveryKey` set to the id of a sodium key pair whose secret part you keep
offline (made elsewhere, imported as a public key), every new key's secret part is also kept sealed to it. If the
secret store key is ever lost, `./console exp:encryption:keys:recover --key=<id> < recovery-key` brings a key back.
Whoever holds the recovery key can read everything: keep it like the most sensitive thing you own.

## Shop encryption

Each shop siteaccess can store the personal data of its orders encrypted under a key of its own, so one site's key
reads none of another's orders. It is off by default. Setup > Encryption > Shop encryption (`encryption/shop`) has one
switch per siteaccess and its choices: the fields (the account data: name, e-mail, addresses, phone, company, VAT id;
the extra data of the account handler), the e-mail search (a keyed hash keeps the customer list and "orders by this
e-mail" working), the order mails to receivers without a key (a notice with a link, or as rendered), the retention
(personal data removed after so many days) and the key. Saving asks for your password again; switching on or off
rewrites the existing orders, in the background when the job queue runs. The settings land in the siteaccess's
`shop.ini.append.php`, `[EncryptionSettings]`.

Each order gets a data key of its own (`OrderKeys=enabled`, the default), wrapped by the siteaccess key: retention and
erasure destroy that key first (crypto-shredding), so a copy of the order elsewhere can no longer be read either. The
option texts of basket and order items (an engraving, a dedication) are encrypted too when the field list names
`item_options`. Generated order files (an invoice or delivery note PDF, a shipping label) are kept encrypted at rest
through `expEncryptionShop::storeOrderFile()` and read with `readOrderFile()`, on local disk, DFS or S3 alike. Amounts
and totals stay readable: they are numbers that statistics and accounting add up. Payment gateways must never store
card data; their own tables are theirs to protect.

The customer reads their own orders; administrators need `shop/administrate` and `encryption/decrypt` with the
SiteAccess limitation of that shop. Payment gateways and the order mails get the order before it is stored.

```bash
./console exp:encryption:shop:reencrypt --shop=<siteaccess> --apply           # existing orders, also after a key change
./console exp:encryption:shop:anonymize --shop=<siteaccess> --apply           # orders older than RetentionDays
./console exp:encryption:shop:anonymize --shop=<siteaccess> --email=<a> --apply   # one customer's right to erasure
./console exp:encryption:shop:export --shop=<siteaccess> --email=<a>          # one customer's data, decrypted, as JSON
```

## Who sees what

| Who | Sees |
|---|---|
| A user with `encryption/decrypt` (limited by Class, Section or Subtree, like `content/read`) | the value |
| Any other user | an empty value; editing without typing a new value keeps the stored one |
| The search index, sorting, the object name and URL alias | nothing (or the blind index) |
| The command line (`exp:encryption:decrypt`, the re-encryption) | the value; it runs on the server, which holds the keys |

Administrator has the four policies (`encryption/decrypt`, `encryption/manage`, `encryption/userkeys`,
`encryption/audit`) in a new installation. Give `encryption/decrypt` to the roles that need the values.

## Caches

A page that shows a decrypted value is kept by no cache by default (`encryption.ini [EncryptionSettings]
CacheMode=never`): no view cache, `Cache-Control: private, no-store`, and the role-aware HTTP cache, Velocity's
response cache, LiteSpeed and Varnish skip it. `private` lets the browser keep it; `normal` treats it as any page.
Do not wrap an encrypted attribute in a template `{cache-block}`: a cache block is stored as rendered.

## The stored format

A value is stored as text that says how it was made:

```
$expenc$1$sodium$xchacha20poly1305$sodium-3f2a9c41d0b7e655$cca:123$$<payload>
```

Version, driver, algorithm, key, context (here class attribute 123) and flags are bound into the encryption: a value
copied into another attribute, or a changed header, does not decrypt. Any node that holds the key reads it, whatever
driver wrote it.

## The administration

Setup > Encryption (`encryption/setup`, policy `encryption/manage`) shows the state of the system, the drivers found
on this server, the keys (never their secret parts), the encrypted class attributes and the notice to back up the
secret store key; it runs the self-test, makes keys and retires them. The audit is at `encryption/audit` (policy
`encryption/audit`), filtered by operation with view parameters, e.g. `encryption/audit/(operation)/decrypt`.

Each user adds their own public keys (OpenPGP, SSH, X.509 certificate) at `encryption/userkeys` (My encryption keys,
policy `encryption/userkeys`, also linked from Setup > Encryption); mail for them is then encrypted to those keys.

## The command line

```bash
./console exp:encryption:status                          # drivers, keys, tables, encrypted attributes
./console exp:encryption:selftest                        # round trips, tamper checks, speed (exit 1 on a failure)
./console exp:encryption:keys:list
./console exp:encryption:keys:generate --kind=box --label="Form key"   # a key pair: encrypt to its public part
echo -n 'text' | ./console exp:encryption:encrypt --context=note    # an envelope on stdout
./console exp:encryption:decrypt --context=note < envelope.txt      # the text on stdout
```

Plain text never goes through a file: encrypt and decrypt read stdin and write stdout. `--format=json` for machines.

## OpenPGP keys

The OpenPGP driver runs `gpg` (GnuPG 2.1 or later; Gpg4win on Windows) through pipes, never with a file of plain
text, in its own keyring below `var/encryption/keyring/gnupg` (outside the web root). `exp:encryption:status` shows
whether gpg was found. On Windows the gpg of Git for Windows does not count: it cannot use a home directory with a
drive letter.

```bash
./console exp:encryption:keys:generate --driver=openpgp --label="Site OpenPGP key"   # Ed25519 + Curve25519
./console exp:encryption:keys:export --key=openpgp-<id> > site-key.asc               # the public key, to hand out
./console exp:encryption:keys:import --driver=openpgp --owner=user:14 < user.asc      # a user's public key
echo -n 'text' | ./console exp:encryption:encrypt --key=openpgp-<id>                   # an envelope for that key
```

A key's secret part is kept in the node's keyring, protected by a random passphrase, and in the secret store (the
passphrase and the protected key); a node of a cluster whose keyring lacks it imports it on first use. Values
encrypted to a user's public key can be read only by that user, never by the server.

Since 18 December 2026 the secret part also carries gpg-agent's own key files of the primary key and the subkey
(`agent_keys`, protected with the key's passphrase). A node without the key writes those files (mode 0600) and imports
the public part, so gpg-agent never has to convert the key there; that conversion refused some keys with "Bad
passphrase" under GnuPG 2.4.8 with libgcrypt 1.12.0. The armored secret key stays in the store for other OpenPGP
programs and for keys made earlier, and is imported only when `agent_keys` is missing.

## SSH keys

The SSH driver encrypts to SSH public keys in the [age](https://age-encryption.org/v1) format and makes SSH
signatures in the format of `ssh-keygen -Y sign`. Ed25519 is done in PHP with sodium; encrypting to an `ssh-rsa` key
uses the `openssl` binary. Keys made here are Ed25519; their secret part is an OpenSSH private key kept in the secret
store only.

```bash
./console exp:encryption:keys:generate --driver=ssh --label=site            # ssh-ed25519
./console exp:encryption:keys:import --driver=ssh --owner=user:14 < id_ed25519.pub
```

A value encrypted to a user's SSH key without an envelope header is a plain age file: `age -d -i ~/.ssh/id_ed25519`
reads it. An SSH signature is checked with `ssh-keygen -Y verify -n exponential`.

## X.509 certificates

The X.509 driver works in memory with PHP's openssl extension: a value encrypted to the key of a certificate (EC
P-256 by key agreement, or RSA with a wrapped content key; AES-256-GCM either way) and SHA-256 signatures that
`openssl dgst -sha256 -verify` reads. A key made here comes with a self-signed certificate; a CA's certificate of a
person or a system is imported as their public key.

```bash
./console exp:encryption:keys:generate --driver=x509 --label="Site certificate"
./console exp:encryption:keys:import --driver=x509 --owner=user:14 < user-cert.pem
```

## Templates

Content attributes need nothing in a template: the datatype gets the decrypted value for a user who may see it. For
values of your own (a form field, a value of an extension) there are four operators, each evaluated when the template
runs:

```
{$text|exp_encrypt( 'myform:notes' )}            an envelope (the site key; a key id as the second parameter)
{$envelope|exp_decrypt( 'myform:notes' )}        the text for a user with encryption/decrypt without limitations, '' else
{$data|exp_sign}                                 a signature text
{$data|exp_verify( $signature )}                 true when the signature is valid
{$attribute|exp_encryption_protected}            whether an object attribute's stored value is encrypted
```

A page on which `exp_decrypt` shows a value is kept out of the caches like a page with a decrypted attribute.

## The audit

Every key made, every settings change, every re-encryption, every refused or failed decryption, and a summary of the
decryptions of each request are written to `var/log/encryption.log` and to the table `exp_encryption_audit`. Neither
ever holds a value, a key or an envelope.

## For developers: a datatype or extension

The base class `eZDataType` has the hooks; a datatype that keeps a plain string in `data_text` needs no code, it only
has to be listed in `encryption.ini [ContentSettings] StringBackedDatatypes[]`. A datatype that keeps its value
elsewhere overrides them, like `toString()`/`fromString()`:

```php
function isEncryptionSupported();                                        // offers the Encrypt checkbox
function encryptedStorageFields( $contentObjectAttribute );              // array( 'data_text' ) by default
function encryptStoredString( $contentObjectAttribute, $field, $plain ); // the envelope to store
function decryptStoredString( $contentObjectAttribute, $field, $stored );// the value, or null
function encryptionSortKey( $contentObjectAttribute, $plain );           // '' or the blind index
function isEmptyStoredString( $contentObjectAttribute, $field, $plain ); // $plain === '' by default
```

The datatypes in `expEncryptionContent::UNSUITED_DATATYPES` are never newly encrypted, whatever the list says
(`eZDataType::refusesNewEncryption()`).

`isEmptyStoredString()` says what an empty field of the datatype is stored as (`ezxmltext`: a text without content;
`ezimage`: an image without a file). A user who may not see the encrypted value gets an empty field, and saving that
keeps the stored value.

Any code can use the service directly:

```php
$e = expEncryption::instance();
$stored = $e->encrypt( $text, array( 'context' => 'myext:invoice' ) );
$text = $e->decrypt( $stored, array( 'context' => 'myext:invoice' ) );    // null: another context, key or a changed text
$signature = $e->sign( $data );  $e->verify( $data, $signature );
$token = $e->blindIndex( $value, 'myext:invoice' );
```

An extension adds its own driver (a class implementing `expEncryptionDriver`) in its `encryption.ini.append.php`:
`DriverList[]=mydriver` and `DriverClass[mydriver]=myDriverClass`. A persistent object whose stored values differ
from its working ones implements `expPersistentStoreHooks`; `eZPersistentObject::storeObject()` calls it around
every write.

## Settings

`settings/encryption.ini`: `[EncryptionSettings]` (Enabled, DefaultDriver, DecryptMode, CacheMode,
AutoCreateSiteKey), `[DriverSettings]`, `[KeySettings]` (KeyringDirectory, RecoveryKey), `[ContentSettings]`
(StringBackedDatatypes, DefaultSearchMode), `[SearchSettings]`, `[AuditSettings]`, `[PerformanceSettings]`.
