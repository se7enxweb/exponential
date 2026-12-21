---
title: content.ini [AdminPreviewSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [AdminPreviewSettings] in content.ini: AttributeTemplates"
keywords: Einstellung, content.ini, AdminPreviewSettings, INI, setting, AttributeTemplates
type: generated
generated: exp:help:examples
---
# content.ini [AdminPreviewSettings]

Der Block `[AdminPreviewSettings]` von `settings/content.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/content.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/content.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/content.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/content.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## AttributeTemplates

> Eine Liste von Templates, die in der Standard-Vollansicht der Administrations-Designs nach der Beschriftung jedes Feldes  
> eingebunden werden (node/view/admin\_preview.tpl von admin4 und admin), mit dem Feld als $attribute und dem Knoten als $node:  
> das Gegenstück zu \[EditSettings\] AttributeTemplates\[\] für Markierungen, die eine Erweiterung neben einem gespeicherten Wert  
> zeigt. Die klassenspezifischen admin\_preview-Overrides binden die Liste nach jedem Feld ein, das sie zeigen (parts/admin\_preview\_marks.tpl);  
> ein eigener Override tut dasselbe. Die Templates  
> werden ohne "design:" angegeben und über das Design des Siteaccess gefunden. Die Liste wird gelesen, wenn ein Template  
> kompiliert wird: nach einer Änderung den Template-Cache leeren (php bin/php/ezcache.php --clear-id=template).  
> AttributeTemplates\[\]=content/view/myextension\_attribute.tpl  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/content.ini.append.php
[AdminPreviewSettings]
# ein leeres "AttributeTemplates[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
AttributeTemplates[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von content.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/content.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
