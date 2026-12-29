---
title: site.ini [MongoWireSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MongoWireSettings] in site.ini: Profile, TLS, TLSCAFile, ReplicaSet, RetryWrites, Transactions, AuthSource, ReadPreference, URIOptions"
keywords: Einstellung, site.ini, MongoWireSettings, INI, setting, Profile, TLS, TLSCAFile, ReplicaSet, RetryWrites, Transactions, AuthSource, ReadPreference, URIOptions
type: generated
generated: exp:help:examples
---
# site.ini [MongoWireSettings]

Der Block `[MongoWireSettings]` von `settings/site.ini`, mit 9 Einstellung(en).

> Datenbanken, die das MongoDB-Wire-Protokoll sprechen (expMongoDB mit einem Profil, expMongoWireProfile):  
> DatabaseImplementation=mongodb (expMongoDB), ferretdb (expFerretDB), documentdb (expDocumentDB), cosmosdb  
> (expCosmosMongoDB, Request Units) oder cosmosdbvcore (expCosmosVCoreDB). Server, Port, User, Password und Database  
> kommen aus \[DatabaseSettings\]; ein leerer Port ist der des Profils (27017, Cosmos DB 10255, vCore 10260).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Profile

> leer: das eigene Profil des Treibers; mongodb, ferretdb, documentdb, cosmosdb oder cosmosdbvcore  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
Profile=
*/ ?>
```

## TLS

> enabled, disabled; leer: das des Profils (TLS für DocumentDB und Cosmos DB)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
TLS=
*/ ?>
```

## TLSCAFile

> Das CA-Bundle des Zertifikats des Servers, z. B. global-bundle.pem von Amazon für DocumentDB; leer: die CAs des Systems  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
TLSCAFile=
*/ ?>
```

## ReplicaSet

> leer: das des Profils (rs0 für DocumentDB); none: kein Replica Set in der URI  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
ReplicaSet=
*/ ?>
```

## RetryWrites

> enabled, disabled; leer: das des Profils (disabled für FerretDB, DocumentDB und Cosmos DB, die keine wiederholbaren  
> Schreibvorgänge haben)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
RetryWrites=
*/ ?>
```

## Transactions

> Echte Transaktionen (begin, commit, rollback) brauchen ein Replica Set, eines mit einem einzigen Mitglied genügt, oder  
> einen Sharded Cluster, MongoDB 4.4 oder neuer. leer: genutzt, wo der Server sie hat, nicht mit FerretDB, DocumentDB und  
> Cosmos DB; enabled: auch mit diesen; disabled: nie, jede Anweisung wird sofort gespeichert wie auf einem einzelnen Server  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
Transactions=
*/ ?>
```

## AuthSource

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
AuthSource=
*/ ?>
```

## ReadPreference

> z. B. secondaryPreferred (DocumentDB liest von den Replikaten); leer: der Standard des Treibers (primary)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
ReadPreference=
*/ ?>
```

## URIOptions

> Weitere Optionen der Verbindungs-URI, je eine name=value, z. B. URIOptions\[\]=maxIdleTimeMS=120000  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MongoWireSettings]
# ein leeres "URIOptions[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
URIOptions[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
