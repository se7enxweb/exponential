---
title: site.ini [MonetDBSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MonetDBSettings] in site.ini: Schema, ConnectTimeout, ReadTimeout"
keywords: Einstellung, site.ini, MonetDBSettings, INI, setting, Schema, ConnectTimeout, ReadTimeout
type: generated
generated: exp:help:examples
---
# site.ini [MonetDBSettings]

Der Block `[MonetDBSettings]` von `settings/site.ini`, mit 3 Einstellung(en).

> MonetDB (DatabaseImplementation=monetdb, expMonetDBDB): eine ganze Website auf einem MonetDB-Server (Dec2023 und neuer), über  
> das eigene Protokoll MAPI von MonetDB in reinem PHP (keine Erweiterung). Server, Port (50000), User, Password und Database aus  
> \[DatabaseSettings\]; die Datenbank wird auf dem Server mit "monetdb create" angelegt (monetdbd). Siehe die Dokumentation des MonetDB-Treibers  
> für das, was funktioniert und was nicht.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Schema

> Das Schema, in dem die Tabellen der Website liegen; leer: das Standardschema des Benutzers (sonst SET SCHEMA bei jeder Verbindung)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MonetDBSettings]
Schema=
*/ ?>
```

## ConnectTimeout

> Sekunden für Verbindungsaufbau und Anmeldung  

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MonetDBSettings]
ConnectTimeout=10
*/ ?>
```

## ReadTimeout

> Sekunden, die eine Anweisung dauern darf  

Standard: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MonetDBSettings]
ReadTimeout=300
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
