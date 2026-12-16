---
title: site.ini [RqliteSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [RqliteSettings] in site.ini: Level"
keywords: Einstellung, site.ini, RqliteSettings, INI, setting, Level
type: generated
generated: exp:help:examples
---
# site.ini [RqliteSettings]

Der Block `[RqliteSettings]` von `settings/site.ini`, mit 1 Einstellung(en).

> rqlite (DatabaseImplementation=rqlite, expRqliteDB): die Datenbank der Website in einem rqlite-Cluster über seine HTTP-API.  
> \[DatabaseSettings\] Server und Port nennen einen beliebigen Knoten (4001), User und Password seine Basic-Auth. rqlite hat keine interaktiven  
> Transaktionen: Jede Anweisung committet für sich, ein ROLLBACK macht nichts rückgängig. Cloudflare D1 (d1, expD1DB): Server ist  
> die Konto-ID, Database die Datenbank-ID, Password ein API-Token mit D1-Bearbeitungsrecht (oder CLOUDFLARE\_API\_TOKEN).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Level

> Lesekonsistenz: none, weak (Lesen auf dem Leader), linearizable oder strong  

Standard: `weak`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[RqliteSettings]
Level=weak
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
