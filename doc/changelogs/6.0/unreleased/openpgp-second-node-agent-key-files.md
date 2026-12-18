## 2026-12-18: OpenPGP keys reach another node without a conversion

### Fixed

- Fixed: A cluster node without an OpenPGP key in its keyring could fail to decrypt with "Bad passphrase" (about one key in seventeen with GnuPG 2.4.8 and libgcrypt 1.12.0, as on Ubuntu 26.04). The secret part of a new key now also holds gpg-agent's own key files, protected with the key's passphrase. Such a node writes them and needs no conversion of the key. The armored secret key is still stored, for other OpenPGP programs and for keys made before.
