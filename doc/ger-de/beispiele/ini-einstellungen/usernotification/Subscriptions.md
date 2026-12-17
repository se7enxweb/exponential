---
title: usernotification.ini [Subscriptions]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Subscriptions] in usernotification.ini: Channels"
keywords: Einstellung, usernotification.ini, Subscriptions, INI, setting, Channels
type: generated
generated: exp:help:examples
---
# usernotification.ini [Subscriptions]

Der Block `[Subscriptions]` von `settings/usernotification.ini`, mit 1 Einstellung(en).

> Kanäle je Typ, durch Semikolons getrennt: Channels\[<identifier>\]=system;email  
> Channels\[\*\] wird für jeden Typ ohne eigene Zeile verwendet. Unbekannte oder  
> nicht verfügbare Kanäle werden übersprungen und protokolliert.  

Bearbeiten Sie `settings/usernotification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/usernotification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/usernotification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/usernotification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Channels

Standard: ein Hash mit 1: `*=system`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Subscriptions]
# ein leeres "Channels[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Channels[]
Channels[*]=system
*/ ?>
```

## Siehe auch

- [Alle Blöcke von usernotification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
