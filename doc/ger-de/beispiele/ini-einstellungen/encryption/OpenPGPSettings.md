---
title: encryption.ini [OpenPGPSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [OpenPGPSettings] in encryption.ini: Binary, KeyAlgorithm, SubkeyAlgorithm"
keywords: Einstellung, encryption.ini, OpenPGPSettings, INI, setting, Binary, KeyAlgorithm, SubkeyAlgorithm
type: generated
generated: exp:help:examples
---
# encryption.ini [OpenPGPSettings]

Der Block `[OpenPGPSettings]` von `settings/encryption.ini`, mit 3 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Binary

> gpg (GnuPG 2.1 oder neuer): ein Name, der im PATH gesucht wird, oder ein vollständiger Pfad; Gpg4win unter Windows. Nicht gefunden: der PATH.  

Standard: ein Hash mit 2: `unix=gpg`, `win32=C:\Program Files (x86)\GnuPG\bin\gpg.exe`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[OpenPGPSettings]
# ein leeres "Binary[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Binary[]
Binary[unix]=gpg
Binary[win32]=C:\Program Files (x86)\GnuPG\bin\gpg.exe
*/ ?>
```

## KeyAlgorithm

> Neue Schlüssel: ein Ed25519-Primärschlüssel (signieren) mit einem Curve25519-Unterschlüssel (verschlüsseln)  

Standard: `ed25519`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[OpenPGPSettings]
KeyAlgorithm=ed25519
*/ ?>
```

## SubkeyAlgorithm

Standard: `cv25519`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[OpenPGPSettings]
SubkeyAlgorithm=cv25519
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
