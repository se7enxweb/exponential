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

> MonetDB (DatabaseImplementation=monetdb, expMonetDBDB): a whole site on a MonetDB server (Dec2023 and later), over  
> MonetDB's own protocol MAPI in plain PHP (no extension). Server, Port (50000), User, Password and Database of  
> \[DatabaseSettings\]; the database is made on the server with "monetdb create" (monetdbd). See the MonetDB driver  
> documentation for what works and what does not.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Schema

> The schema the site's tables are in; empty: the user's default schema (SET SCHEMA at every connection otherwise)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MonetDBSettings]
Schema=
*/ ?>
```

## ConnectTimeout

> Seconds to connect and log in  

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MonetDBSettings]
ConnectTimeout=10
*/ ?>
```

## ReadTimeout

> Seconds a statement may take  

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
