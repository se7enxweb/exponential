---
title: datatable.ini [ClassSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ClassSettings] in datatable.ini: Connection"
keywords: Einstellung, datatable.ini, ClassSettings, INI, setting, Connection
type: generated
generated: exp:help:examples
---
# datatable.ini [ClassSettings]

Der Block `[ClassSettings]` von `settings/datatable.ini`, mit 1 Einstellung(en).

> Deklarierte Verbindungen: ein Block je Verbindung, \[Connection\_<identifier>\], in der Administration schreibgeschützt.  
>
> \[Connection\_archive\]  
> Name=Archive database  
> Engine=mysql                 sqlite, mysql, postgresql, oracle, sqlserver, mongodb, odbc, msaccess, firebird, duckdb,  
>                              db2, informix, hana oder ase  
> Server=db2.example.com  
> Port=3306  
> Database=archive             für sqlite die Datei, relativ zur Installation (in SQLiteDirectories)  
> User=archive  
> Secret=env:ARCHIVE\_DB\_PASSWORD  
> Charset=utf8mb4  
> ReadOnly=false  
>
> Über ODBC (Engine=odbc): der SQL-Dialekt und der ODBC-Treiber  
> Dialect=postgresql           sqlserver, postgresql, mysql, sqlite, oracle oder generic  
> ODBCDriver=PostgreSQL Unicode  
> ODBCDataSourceName=          ein DSN aus odbc.ini statt des Treibers und des Servers  
> ConnectionString=SSLmode=require  
> Layer=auto                   auto, pdo\_odbc oder odbc  
>
> Eine Importquelle (Engine=redis, valkey, riak, rethinkdb oder ravendb), gelesen mit exp:<engine>:import --source=sessions  
> \[Connection\_sessions\]  
> Engine=valkey  
> Server=10.0.0.7  
> Port=6379  
> Database=0                   die Nummer der logischen Datenbank  
> Secret=env:VALKEY\_PASSWORD  
> TLS=enabled                  rediss; SSLCA=/etc/ssl/valkey-ca.pem  

Bearbeiten Sie `settings/datatable.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/datatable.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/datatable.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/datatable.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Connection

> Die Verbindung, die eine persistente Klasse nutzt, wenn ihre definition() keine nennt ('connection' => '<identifier>'):  
> Connection\[<Klassenname>\]=<identifier>  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ClassSettings]
# ein leeres "Connection[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Connection[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von datatable.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/datatable.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
