---
title: content.ini [HistorySettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [HistorySettings] in content.ini: VersionRowTemplates"
keywords: Einstellung, content.ini, HistorySettings, INI, setting, VersionRowTemplates
type: generated
generated: exp:help:examples
---
# content.ini [HistorySettings]

Der Block `[HistorySettings]` von `settings/content.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/content.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/content.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/content.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/content.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## VersionRowTemplates

> Eine Liste von Templates, die in jeder Zeile der Versionsliste des Designs admin4 (content/history.tpl) eingebunden werden, innerhalb  
> der Badge-Liste der Zeile, mit der Zeile als $row, dem Objekt als $object und den auf der Seite gezeigten Versionsnummern als  
> $versions: Eine Erweiterung zeigt neben dem Status ein eigenes Badge (ein <li class="a4-badge ..."> pro Badge, vom  
> Template maskiert). Mit $versions kann das Template alle Zeilen der Seite auf einmal nachschlagen. Die Templates werden ohne  
> "design:" benannt und über das Design des Siteaccess gefunden. Die Liste wird gelesen, wenn ein Template kompiliert wird: Leeren Sie nach einer  
> Änderung den Template-Cache (php bin/php/ezcache.php --clear-id=template).  
> VersionRowTemplates\[\]=content/history/myextension\_badge.tpl  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/content.ini.append.php
[HistorySettings]
# ein leeres "VersionRowTemplates[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
VersionRowTemplates[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von content.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/content.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
