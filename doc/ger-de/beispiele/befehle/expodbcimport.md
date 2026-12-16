---
title: exp:expodbcimport
audience: developer, admin
category: examples
summary: Die Tabellen einer ODBC-Plattform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.
keywords: Konsole, Befehl, exp:expodbcimport, expodbcimport, console, command, CLI, expodbcimport.php, exp:odbc:import
type: generated
generated: exp:help:examples
---
# exp:expodbcimport

Die Tabellen einer ODBC-Plattform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.

Skript `bin/php/expodbcimport.php`, Code in `kernel/private/classes/commands/expodbcimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expodbcimport --help
./console exp:odbc:import --help
php bin/php/expodbcimport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Import the tables of an ODBC platform into a database of this installation
Reads a data table connection of the engines snowflake, bigquery, databricks, teradata, openedge,
filemaker, exasol or ingres (the vendor's ODBC driver through the generic ODBC driver), makes the tables
in the site's database or in another connection (--connection), and copies the rows. The tables come
without a primary key unless --keys names one. Without --apply it shows the plan and does nothing.

./console exp:odbc:import --source=warehouse --list
./console exp:odbc:import --source=warehouse --tables=orders,customers --prefix=wh_
./console exp:odbc:import --source=warehouse --tables=orders --keys=orders:order_id --prefix=wh_ --apply
./console exp:odbc:import --source=warehouse --connection=archive --mode=replace --apply --format=json

Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--source` | erforderlich | Die zu lesende Datentabellen-Verbindung (Engine snowflake, bigquery, databricks, teradata, openedge, filemaker, exasol, ingres oder odbc mit einem solchen Dialekt) |
| `--list` |  | Die Tabellen der Quelle mit ihren Spalten auflisten und anhalten |
| `--apply` |  | Die Tabellen anlegen und die Zeilen kopieren (ohne die Option: nur den Plan zeigen) |
| `--dry-run` |  | Nur den Plan zeigen (der Standard) |
| `--connection` | erforderlich | Die Datenbank, in die importiert wird: site (der Standard) oder der Bezeichner einer Datentabellen-Verbindung |
| `--tables` | erforderlich | Nur diese Tabellen (eine Kommaliste; Namen so, wie die Quelle sie auflistet) |
| `--keys` | erforderlich | Primärschlüssel der neuen Tabellen: table:column[+column],table:column ... (die Quelle erzwingt keine) |
| `--prefix` | erforderlich | Dies vor jeden Tabellennamen setzen (Kleinbuchstaben, Ziffern, _), z. B. wh_ |
| `--mode` | erforderlich | create (der Standard: nur neue Tabellen), append (Zeilen hinzufügen), replace (zuerst die Zeilen löschen) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expodbcimport.php`, `kernel/private/classes/commands/expodbcimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
