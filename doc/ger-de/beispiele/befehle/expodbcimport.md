---
title: exp:expodbcimport
audience: developer, admin
category: examples
summary: Import the tables of an ODBC platform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) into the site's database or a data table connection.
keywords: Konsole, Befehl, exp:expodbcimport, expodbcimport, console, command, CLI, expodbcimport.php, exp:odbc:import
type: generated
generated: exp:help:examples
---
# exp:expodbcimport

Import the tables of an ODBC platform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) into the site's database or a data table connection.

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
| `--source` | erforderlich | The data table connection to read (engine snowflake, bigquery, databricks, teradata, openedge, filemaker, exasol, ingres, or odbc with such a dialect) |
| `--list` |  | List the tables of the source with their columns, and stop |
| `--apply` |  | Make the tables and copy the rows (without it: show the plan only) |
| `--dry-run` |  | Show the plan only (the default) |
| `--connection` | erforderlich | The database to import into: site (the default) or the identifier of a data table connection |
| `--tables` | erforderlich | Only these tables (a comma list; names as the source lists them) |
| `--keys` | erforderlich | Primary keys of the new tables: table:column[+column],table:column ... (the source enforces none) |
| `--prefix` | erforderlich | Put this in front of every table name (lower case letters, digits, _), e.g. wh_ |
| `--mode` | erforderlich | create (the default: new tables only), append (add rows), replace (delete the rows first) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expodbcimport.php`, `kernel/private/classes/commands/expodbcimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
