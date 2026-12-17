---
title: Encryption
audience: admin, developer
category: administration
order: 60
summary: Store class attributes and form submissions encrypted, readable only with the policy encryption/decrypt; the self-test, keys, your own public keys, encrypted mail, rotation and the audit, with what to back up.
keywords: encryption, encrypt, decrypt, expEncryption, sodium, libsodium, OpenPGP, GnuPG, gpg, SSH key, age, X.509, S/MIME, PGP/MIME, key, keys, rotate, recovery key, escrow, KMS, HSM, audit, encryption/decrypt, secret store, privacy, GDPR
context: encryption/setup, encryption/userkeys, encryption/audit
type: help
---
# Encryption

This page is for administrators. It explains Setup > Encryption, My encryption keys and the encryption audit. The
full guide, with the settings and the developer API, is [Encryption: protecting stored content](../guides/encryption/README.md).

## What it does

An attribute with **Encrypt** checked in the class edit is stored encrypted: in the database every value is an
envelope that only this site's keys open. Users with the policy `encryption/decrypt` (limited by class, section or
subtree like `content/read`) see the value; everybody else sees an empty field. Search, sorting, the object name and
the URL alias never get the value. Form fields that collect information work the same way, and the mail of a form is
sent encrypted when its receivers have keys, or with a link to read it after signing in.

## Before you turn it on

1. Run the self-test on Setup > Encryption (or `./console exp:encryption:selftest`). Every line should pass.
2. Back up the secret store key (`EXP_SECRET_KEY` or `var/secrets/exp_secret.key`) with every database backup. Without
   it, encrypted values cannot be read again. Setup > Encryption shows a notice until you confirm the backup.

## Setup > Encryption

| Part | What you see and do |
|---|---|
| State | whether encryption is on, the site key, the secret store, what caches do with decrypted pages |
| Self-test | round trips with every driver, tamper checks, speed |
| Drivers | libsodium, OpenPGP (gpg), SSH keys, X.509: whether each works on this server |
| Keys | every key without its secret part; retire a key (it still decrypts what it encrypted) |
| Make a key | a secret key, a key pair or a signing key with any driver |
| Encrypted class attributes | which attributes are encrypted and their search mode |

## My encryption keys

Every user with the policy `encryption/userkeys` adds their OpenPGP public key, SSH public key or X.509 certificate.
Mail for them is then encrypted to that key. Never paste a private key: it is refused.

## The audit

Setup > Encryption > Audit lists keys made, settings changed, values re-encrypted and a summary of the decryptions of
each request, newest first. It never holds a value, a key or an envelope. The same lines are in
`var/log/encryption.log`.

## Rotating the key

`./console exp:encryption:keys:rotate` makes a new site key, retires the old one and encrypts every value again
(in the background when the job queue runs).
