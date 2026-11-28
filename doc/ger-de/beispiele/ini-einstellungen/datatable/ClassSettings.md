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

> Declared connections: one block per connection, \[Connection\_<identifier>\], read-only in the administration.  
>
> \[Connection\_archive\]  
> Name=Archive database  
> Engine=mysql                 sqlite, mysql, postgresql, oracle, sqlserver, mongodb, odbc, msaccess, firebird, duckdb,  
>                              db2, informix, hana or ase  
> Server=db2.example.com  
> Port=3306  
> Database=archive             for sqlite the file, relative to the installation (in SQLiteDirectories)  
> User=archive  
> Secret=env:ARCHIVE\_DB\_PASSWORD  
> Charset=utf8mb4  
> ReadOnly=false  
>
> Through ODBC (Engine=odbc): the SQL dialect and the ODBC driver  
> Dialect=postgresql           sqlserver, postgresql, mysql, sqlite, oracle or generic  
> ODBCDriver=PostgreSQL Unicode  
> ODBCDataSourceName=          a DSN of odbc.ini instead of the driver and the server  
> ConnectionString=SSLmode=require  
> Layer=auto                   auto, pdo\_odbc or odbc  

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
