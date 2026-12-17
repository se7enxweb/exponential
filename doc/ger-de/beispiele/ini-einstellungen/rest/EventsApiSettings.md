---
title: rest.ini [EventsApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [EventsApiSettings] in rest.ini: WriteJournal"
keywords: Einstellung, rest.ini, EventsApiSettings, INI, setting, WriteJournal
type: generated
generated: exp:help:examples
---
# rest.ini [EventsApiSettings]

Der Block `[EventsApiSettings]` von `settings/rest.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## WriteJournal

> Die Gruppe events (doc/eng-us/headless/events-feed.md). Das Journal wird geschrieben, während die Gruppe in dem Siteaccess eingeschaltet ist,  
> der Inhalte ändert, oder mit WriteJournal=enabled (in settings/override: Die Änderungen der Administration erreichen einen Feed,  
> der nur in einem Front-Siteaccess eingeschaltet ist). Die GraphQL-API muss eingeschaltet sein (graphql.ini Enabled), wie für Webhooks.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[EventsApiSettings]
WriteJournal=disabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
