---
title: site.ini [CouchbaseSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CouchbaseSettings] in site.ini: Scope, ScanConsistency, TransactionTimeout, DurabilityLevel, TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout ..."
keywords: Einstellung, site.ini, CouchbaseSettings, INI, setting, Scope, ScanConsistency, TransactionTimeout, DurabilityLevel, TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, AutoCreateScope, PrimaryIndex, IndexWait, TranslationCache
type: generated
generated: exp:help:examples
---
# site.ini [CouchbaseSettings]

Der Block `[CouchbaseSettings]` von `settings/site.ini`, mit 13 Einstellung(en).

> Couchbase (expCouchbaseDB): a data table connection, or an import source, in a scope of a Couchbase bucket through the  
> Query service's SQL++ (REST, PHP's curl extension). Server is the Query service's node or nodes, Port 8093 (18093  
> with TLS), Database bucket.scope (a bucket alone: its \_default scope). Guide: doc/eng-us/features/6.0/couchbase-driver.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Scope

> The scope when Database names the bucket alone; empty: \_default  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
Scope=
*/ ?>
```

## ScanConsistency

> request\_plus: a read through an index waits until the index has every write before it (exact; slower after writes)  
> not\_bounded: the index as it is (fast; may miss the last writes); auto: request\_plus after this connection wrote  

Standard: `request_plus`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
ScanConsistency=request_plus
*/ ?>
```

## TransactionTimeout

> The longest a transaction may stay open (a Go duration: 120s, 2m)  

Standard: `120s`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TransactionTimeout=120s
*/ ?>
```

## DurabilityLevel

> Of a transaction's writes: empty (the server's default, majority), none, majority, majorityAndPersistActive,  
> persistToMajority. On a bucket with replicas and one node, none  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
DurabilityLevel=
*/ ?>
```

## TLS

> TLS to the Query service (https; a node written as https://host:18093 turns it on for that node)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TLS=disabled
*/ ?>
```

## TLSCAFile

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TLSCAFile=
*/ ?>
```

## TLSVerifyPeer

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TLSVerifyPeer=enabled
*/ ?>
```

## ConnectTimeout

> Seconds  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
ConnectTimeout=5
*/ ?>
```

## RequestTimeout

Standard: `75`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
RequestTimeout=75
*/ ?>
```

## AutoCreateScope

> Make the scope of Database when it is missing  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
AutoCreateScope=disabled
*/ ?>
```

## PrimaryIndex

> A primary index on every collection the driver makes (needed for statements no other index serves)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
PrimaryIndex=enabled
*/ ?>
```

## IndexWait

> Seconds to wait for the indexes of a new collection to come online  

Standard: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
IndexWait=120
*/ ?>
```

## TranslationCache

> SELECTs whose SQL++ is kept per connection  

Standard: `500`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TranslationCache=500
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
