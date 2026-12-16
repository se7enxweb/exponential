---
title: rest.ini [BulkApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [BulkApiSettings] in rest.ini: ContentJobTypeList, MaxExportItems, MaxImportBytes, ExportLinkTTL"
keywords: Einstellung, rest.ini, BulkApiSettings, INI, setting, ContentJobTypeList, MaxExportItems, MaxImportBytes, ExportLinkTTL
type: generated
generated: exp:help:examples
---
# rest.ini [BulkApiSettings]

Der Block `[BulkApiSettings]` von `settings/rest.ini`, mit 4 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## ContentJobTypeList

> Die Gruppe bulk (doc/eng-us/headless/bulk-and-jobs.md). Die Inhaltsjobtypen (content.ini \[ContentJobSettings\]  
> JobTypes\[\]), die die API planen und starten darf. Die Rechte sind die des Typs, geprüft als der anfragende Benutzer.  

Standard: eine Liste mit 11: `remove`, `copy`, `move`, `hide`, `reveal`, `section`, `state`, `addlocation`, `removelocation`, `contentexport`, `contentimport`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[BulkApiSettings]
# ein leeres "ContentJobTypeList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ContentJobTypeList[]
ContentJobTypeList[]=remove
ContentJobTypeList[]=copy
ContentJobTypeList[]=move
ContentJobTypeList[]=hide
ContentJobTypeList[]=reveal
ContentJobTypeList[]=section
ContentJobTypeList[]=state
ContentJobTypeList[]=addlocation
ContentJobTypeList[]=removelocation
ContentJobTypeList[]=contentexport
ContentJobTypeList[]=contentimport
*/ ?>
```

## MaxExportItems

> contentexport: die meisten Elemente, die ein Export enthält (die Datei wird beim Download ganz gelesen)  

Standard: `20000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[BulkApiSettings]
MaxExportItems=20000
*/ ?>
```

## MaxImportBytes

> contentimport: der größte Text (data), den ein Import annimmt, in Bytes  

Standard: `2097152`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[BulkApiSettings]
MaxImportBytes=2097152
*/ ?>
```

## ExportLinkTTL

> contentexport: Sekunden, die eine signierte Download-Adresse von bulkContentJobsDownload funktioniert (30 bis 86400)  

Standard: `600`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[BulkApiSettings]
ExportLinkTTL=600
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
