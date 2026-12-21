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

> A list of templates to include after the label of every field in the default full view of the admin designs  
> (node/view/admin\_preview.tpl of admin4 and admin), with the field as $attribute and the node as $node: the  
> counterpart of \[EditSettings\] AttributeTemplates\[\] for marks an extension shows beside a stored value. The  
> class-specific admin\_preview overrides include the list after each field they show (parts/admin\_preview\_marks.tpl);  
> an override of your own does the same. The templates are named  
> without "design:" and found through the design of the siteaccess. The list is read when a template is compiled:  
> after a change, clear the template cache (php bin/php/ezcache.php --clear-id=template).  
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
