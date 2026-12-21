---
title: encryption.ini [KmsCommandSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [KmsCommandSettings] in encryption.ini: WrapCommand, UnwrapCommand"
keywords: Einstellung, encryption.ini, KmsCommandSettings, INI, setting, WrapCommand, UnwrapCommand
type: generated
generated: exp:help:examples
---
# encryption.ini [KmsCommandSettings]

Der Block `[KmsCommandSettings]` von `settings/encryption.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## WrapCommand

> expEncryptionKmsCommandProvider: Argumentlisten der Befehle, die umhüllen und auspacken (stdin nach stdout, base64 des  
> geheimen Teils); {key} ist die Schlüssel-ID  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[KmsCommandSettings]
# ein leeres "WrapCommand[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
WrapCommand[]
*/ ?>
```

## UnwrapCommand

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[KmsCommandSettings]
# ein leeres "UnwrapCommand[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
UnwrapCommand[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
