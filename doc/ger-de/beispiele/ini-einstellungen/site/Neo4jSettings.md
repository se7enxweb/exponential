---
title: site.ini [Neo4jSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Neo4jSettings] in site.ini: TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, AutoCreateDatabase, ScanLimit, BatchSize ..."
keywords: Einstellung, site.ini, Neo4jSettings, INI, setting, TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, AutoCreateDatabase, ScanLimit, BatchSize, JournalLimit
type: generated
generated: exp:help:examples
---
# site.ini [Neo4jSettings]

Der Block `[Neo4jSettings]` von `settings/site.ini`, mit 9 Einstellung(en).

> Neo4j (expNeo4jDB) über seine HTTP-API, Cypher. Server ist der Knoten, Port 7474 (7473 mit TLS), Database die  
> Neo4j-Datenbank (Community: neo4j).  
> Anleitung: doc/eng-us/features/6.0/graph-databases.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## TLS

> TLS zum Server (https; ein als https://host:port geschriebener Server schaltet es ein)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
TLS=disabled
*/ ?>
```

## TLSCAFile

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
TLSCAFile=
*/ ?>
```

## TLSVerifyPeer

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
TLSVerifyPeer=enabled
*/ ?>
```

## ConnectTimeout

> Sekunden  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
ConnectTimeout=5
*/ ?>
```

## RequestTimeout

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
RequestTimeout=60
*/ ?>
```

## AutoCreateDatabase

> Die Datenbank aus Database anlegen, wenn sie fehlt  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
AutoCreateDatabase=disabled
*/ ?>
```

## ScanLimit

> Die meisten Zeilen, die eine Anweisung für das lesen darf, was die =-Bedingungen nicht beantworten können; mehr wird abgelehnt, nie aus einem Teil beantwortet  

Standard: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
ScanLimit=100000
*/ ?>
```

## BatchSize

> Pro Anfrage gelesene oder geschriebene Zeilen  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
BatchSize=1000
*/ ?>
```

## JournalLimit

> Schreibvorgänge einer Transaktion, die ein Rollback rückgängig machen kann (sofort geschrieben; ein Rollback schreibt zurück, was vorher da war)  

Standard: `10000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Neo4jSettings]
JournalLimit=10000
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
