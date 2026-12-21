---
title: encryption.ini [SodiumSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SodiumSettings] in encryption.ini: Algorithm"
keywords: Einstellung, encryption.ini, SodiumSettings, INI, setting, Algorithm
type: generated
generated: exp:help:examples
---
# encryption.ini [SodiumSettings]

Der Block `[SodiumSettings]` von `settings/encryption.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Algorithm

> xchacha20poly1305 (geheimer Schlüssel), sealedbox-x25519 (an einen öffentlichen Schlüssel), ed25519 (Signaturen)  

Standard: `xchacha20poly1305`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[SodiumSettings]
Algorithm=xchacha20poly1305
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
