---
title: encryption.ini [SearchSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SearchSettings] in encryption.ini: BlindIndexLength"
keywords: Einstellung, encryption.ini, SearchSettings, INI, setting, BlindIndexLength
type: generated
generated: exp:help:examples
---
# encryption.ini [SearchSettings]

Der Block `[SearchSettings]` von `settings/encryption.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## BlindIndexLength

> Hex-Zeichen eines Blind-Index-Tokens (8 bis 64)  

Standard: `32`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[SearchSettings]
BlindIndexLength=32
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
