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

> Couchbase (expCouchbaseDB): eine Datentabellen-Verbindung oder eine Importquelle in einem Scope eines Couchbase-Buckets über  
> SQL++ des Query-Dienstes (REST, die curl-Erweiterung von PHP). Server ist der Knoten oder sind die Knoten des Query-Dienstes, Port 8093 (18093  
> mit TLS), Database bucket.scope (ein Bucket allein: sein Scope \_default). Anleitung: doc/eng-us/features/6.0/couchbase-driver.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Scope

> Der Scope, wenn Database nur den Bucket nennt; leer: \_default  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
Scope=
*/ ?>
```

## ScanConsistency

> request\_plus: Ein Lesen über einen Index wartet, bis der Index jeden Schreibvorgang davor enthält (exakt; langsamer nach Schreibvorgängen)  
> not\_bounded: der Index, wie er ist (schnell; kann die letzten Schreibvorgänge verpassen); auto: request\_plus, nachdem diese Verbindung geschrieben hat  

Standard: `request_plus`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
ScanConsistency=request_plus
*/ ?>
```

## TransactionTimeout

> Die längste Zeit, die eine Transaktion offen bleiben darf (eine Go-Dauer: 120s, 2m)  

Standard: `120s`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
TransactionTimeout=120s
*/ ?>
```

## DurabilityLevel

> Der Schreibvorgänge einer Transaktion: leer (der Standard des Servers, majority), none, majority, majorityAndPersistActive,  
> persistToMajority. Auf einem Bucket mit Replikaten und einem Knoten: none  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
DurabilityLevel=
*/ ?>
```

## TLS

> TLS zum Query-Dienst (https; ein als https://host:18093 geschriebener Knoten schaltet es für diesen Knoten ein)  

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

> Sekunden  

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

> Den Scope aus Database anlegen, wenn er fehlt  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
AutoCreateScope=disabled
*/ ?>
```

## PrimaryIndex

> Ein Primärindex auf jeder Sammlung, die der Treiber anlegt (nötig für Anweisungen, die kein anderer Index bedient)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
PrimaryIndex=enabled
*/ ?>
```

## IndexWait

> Sekunden, die gewartet wird, bis die Indizes einer neuen Sammlung online sind  

Standard: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CouchbaseSettings]
IndexWait=120
*/ ?>
```

## TranslationCache

> SELECTs, deren SQL++ je Verbindung behalten wird  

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
