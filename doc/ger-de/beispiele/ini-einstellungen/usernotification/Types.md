---
title: usernotification.ini [Types]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Types] in usernotification.ini: List"
keywords: Einstellung, usernotification.ini, Types, INI, setting, List
type: generated
generated: exp:help:examples
---
# usernotification.ini [Types]

Der Block `[Types]` von `settings/usernotification.ini`, mit 1 Einstellung(en).

> Die registrierten Benachrichtigungstypen. Ein Bezeichner sieht aus wie <source>.<event>,  
> in Kleinbuchstaben, höchstens 100 Zeichen (zum Beispiel workflow.stage\_entered).  
> Ein Typ wird durch eine Gruppe \[Type\_<identifier>\] beschrieben; ein Bezeichner, der nicht  
> der Konvention folgt, oder eine Klasse, die fehlt oder expUserNotificationType nicht  
> implementiert, wird protokolliert und ignoriert.  

Bearbeiten Sie `settings/usernotification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/usernotification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/usernotification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/usernotification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## List

> Neue Treffer für eine gespeicherte Suche mit Benachrichtigung (der Cronjob searchalerts.php, rest.ini \[SearchApiSettings\] SavedSearchAlerts)  

Standard: eine Liste mit 1: `search.saved_matched`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Types]
# ein leeres "List[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
List[]
List[]=search.saved_matched
*/ ?>
```

## Siehe auch

- [Alle Blöcke von usernotification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
