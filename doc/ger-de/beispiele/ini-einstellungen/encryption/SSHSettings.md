---
title: encryption.ini [SSHSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SSHSettings] in encryption.ini: OpenSSLBinary"
keywords: Einstellung, encryption.ini, SSHSettings, INI, setting, OpenSSLBinary
type: generated
generated: exp:help:examples
---
# encryption.ini [SSHSettings]

Der Block `[SSHSettings]` von `settings/encryption.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## OpenSSLBinary

> ssh-rsa-Empfänger (RSA-OAEP mit SHA-256) brauchen das Programm openssl; ssh-ed25519 und Signaturen brauchen nichts  

Standard: ein Hash mit 2: `unix=openssl`, `win32=C:\Program Files\OpenSSL-Win64\bin\openssl.exe`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[SSHSettings]
# ein leeres "OpenSSLBinary[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
OpenSSLBinary[]
OpenSSLBinary[unix]=openssl
OpenSSLBinary[win32]=C:\Program Files\OpenSSL-Win64\bin\openssl.exe
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
