---
title: encryption.ini [X509Settings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [X509Settings] in encryption.ini: KeyType, Curve, RSABits, ValidDays, OpenSSLConfig"
keywords: Einstellung, encryption.ini, X509Settings, INI, setting, KeyType, Curve, RSABits, ValidDays, OpenSSLConfig
type: generated
generated: exp:help:examples
---
# encryption.ini [X509Settings]

Der Block `[X509Settings]` von `settings/encryption.ini`, mit 5 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## KeyType

> Neue Schlüssel: ec (P-256, der Standard) oder rsa  

Standard: `ec`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[X509Settings]
KeyType=ec
*/ ?>
```

## Curve

Standard: `prime256v1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[X509Settings]
Curve=prime256v1
*/ ?>
```

## RSABits

Standard: `3072`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[X509Settings]
RSABits=3072
*/ ?>
```

## ValidDays

> Gültigkeit des selbstsignierten Zertifikats eines neuen Schlüssels  

Standard: `3650`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[X509Settings]
ValidDays=3650
*/ ?>
```

## OpenSSLConfig

> Eine openssl.cnf für openssl\_csr\_new(), wo PHP keine findet (Windows), sonst leer  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[X509Settings]
OpenSSLConfig=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
