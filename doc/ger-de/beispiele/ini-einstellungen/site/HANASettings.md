---
title: site.ini [HANASettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [HANASettings] in site.ini: Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries ..."
keywords: Einstellung, site.ini, HANASettings, INI, setting, Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize, BindLiterals, TableType
type: generated
generated: exp:help:examples
---
# site.ini [HANASettings]

Der Block `[HANASettings]` von `settings/site.ini`, mit 13 Einstellung(en).

> SAP HANA (DatabaseImplementation=hana, expHANADB): SAP HANA 2.0 SPS 05 oder neuer (einschließlich der Express Edition) und  
> SAP HANA Cloud, über den HANA-ODBC-Treiber von SAP (HDBODBC des SAP-HANA-Clients) über die odbc-Erweiterung von PHP oder  
> PDO\_ODBC. Server und Port sind der SQL-Port der Tenant-Datenbank (3<instance>41: 39041 für HANA express, 30041 für  
> Instanz 00; 443 für HANA Cloud); Database ist das Schema, in dem die Tabellen der Website liegen; User und Password ein Benutzer, der  
> dort Tabellen anlegen darf (und das Schema, mit CreateSchema).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Driver

> Der ODBC-Treiber: sein Name in odbcinst.ini (HDBODBC, wie der Client-Installer von SAP ihn registriert) oder der Pfad von  
> libodbcHDB.so (libodbcHDB.dylib, libodbcHDB.dll)  

Standard: `HDBODBC`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Driver=HDBODBC
*/ ?>
```

## Layer

> auto (zuerst die odbc-Erweiterung: PDO\_ODBC sendet keine Anweisung mit ":", das die Trigger von auto\_increment-  
> Spalten enthalten), odbc oder pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Layer=auto
*/ ?>
```

## TenantDatabase

> Die Tenant-Datenbank, mit der über den Port der Systemdatenbank verbunden wird (DATABASENAME); leer: die eigene des Ports  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TenantDatabase=
*/ ?>
```

## Encrypt

> enabled: eine verschlüsselte Verbindung (ENCRYPT=TRUE; bei HANA Cloud immer eingeschaltet)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Encrypt=disabled
*/ ?>
```

## ValidateCertificate

> enabled: das Zertifikat des Servers wird geprüft (sslValidateCertificate)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ValidateCertificate=enabled
*/ ?>
```

## ConnectionString

> Weitere keyword=value-Paare des HANA-ODBC-Treibers, durch ; getrennt  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ConnectionString=
*/ ?>
```

## CreateSchema

> enabled: ein von Database genanntes Schema, das nicht existiert, wird bei der ersten Verbindung angelegt  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
CreateSchema=enabled
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Deadlock erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung (verdoppelt, verdreifacht ... für die nächsten)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet (persistente Velocity-Worker)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement()  

Standard: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
InListChunkSize=5000
*/ ?>
```

## BindLiterals

> enabled: Die Literalwerte einer Anweisung werden als Parameter gesendet, sodass HANA jede Anweisung einmal für alle  
> ihre Werte kompiliert (ein neuer Anweisungstext kostet HANA etwa 20 ms zum Kompilieren)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
BindLiterals=enabled
*/ ?>
```

## TableType

> Der Speicher der Tabellen, die der Schema-Handler anlegt: column (der Standard von HANA) oder row (schnellere Schreibvorgänge einzelner Zeilen, etwa  
> die des Suchindex, und ganz im Speicher gehalten)  

Standard: `column`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TableType=column
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
