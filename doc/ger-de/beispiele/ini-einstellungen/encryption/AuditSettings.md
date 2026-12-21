---
title: encryption.ini [AuditSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [AuditSettings] in encryption.ini: Log, LogFile, Table, Decrypt"
keywords: Einstellung, encryption.ini, AuditSettings, INI, setting, Log, LogFile, Table, Decrypt
type: generated
generated: exp:help:examples
---
# encryption.ini [AuditSettings]

Der Block `[AuditSettings]` von `settings/encryption.ini`, mit 4 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Log

> Die Logdatei in var/log (rotiert wie jedes Log); disabled: keine  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[AuditSettings]
Log=enabled
*/ ?>
```

## LogFile

Standard: `encryption.log`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[AuditSettings]
LogFile=encryption.log
*/ ?>
```

## Table

> Die Tabelle exp\_encryption\_audit; disabled: keine  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[AuditSettings]
Table=enabled
*/ ?>
```

## Decrypt

> Entschlüsselung: summary (ein Eintrag pro Anfrage), each (einer pro Wert), off  

Standard: `summary`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[AuditSettings]
Decrypt=summary
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
