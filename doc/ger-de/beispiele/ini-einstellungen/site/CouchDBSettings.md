---
title: site.ini [CouchDBSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CouchDBSettings] in site.ini: TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, AutoCreateDatabase, ScanLimit, BatchSize ..."
keywords: Einstellung, site.ini, CouchDBSettings, INI, setting, TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, AutoCreateDatabase, ScanLimit, BatchSize, JournalLimit
type: generated
generated: exp:help:examples
---
# site.ini [CouchDBSettings]

Der Block `[CouchDBSettings]` von `settings/site.ini`, mit 9 Einstellung(en).

> Apache CouchDB (expCouchDBDB): a data table connection, or an import source, in one CouchDB database through its HTTP  
> API (PHP's curl extension). Server is the node, Port 5984 (6984 with TLS), Database the CouchDB database.  
> Guide: doc/eng-us/features/6.0/couchdb-driver.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## TLS

> TLS to the node (https; a node written as https://host:6984 turns it on)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
TLS=disabled
*/ ?>
```

## TLSCAFile

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
TLSCAFile=
*/ ?>
```

## TLSVerifyPeer

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
TLSVerifyPeer=enabled
*/ ?>
```

## ConnectTimeout

> Seconds  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
ConnectTimeout=5
*/ ?>
```

## RequestTimeout

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
RequestTimeout=60
*/ ?>
```

## AutoCreateDatabase

> Make the database of Database when it is missing  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
AutoCreateDatabase=disabled
*/ ?>
```

## ScanLimit

> The most documents a statement may read for what Mango cannot answer; more is refused, never answered from a part  

Standard: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
ScanLimit=100000
*/ ?>
```

## BatchSize

> Documents read or written per request  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
BatchSize=1000
*/ ?>
```

## JournalLimit

> Writes of a transaction a rollback can undo (CouchDB has no transactions: the driver keeps what it changed)  

Standard: `10000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchDBSettings]
JournalLimit=10000
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
