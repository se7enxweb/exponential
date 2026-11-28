---
title: exp:expaccessimport
audience: developer, admin
category: examples
summary: Import the tables of a Microsoft Access file (.accdb, .mdb) into the site's database or a data table connection.
keywords: Konsole, Befehl, exp:expaccessimport, expaccessimport, console, command, CLI, expaccessimport.php, exp:access:import
type: generated
generated: exp:help:examples
---
# exp:expaccessimport

Import the tables of a Microsoft Access file (.accdb, .mdb) into the site's database or a data table connection.

Skript `bin/php/expaccessimport.php`, Code in `kernel/private/classes/commands/expaccessimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expaccessimport --help
./console exp:access:import --help
php bin/php/expaccessimport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Import the tables of a Microsoft Access file into a database of this installation
Reads the file with MDBTools (Linux; read only) or with Microsoft's Access ODBC driver (Windows), makes
the tables in the site's database or in a data table connection (--connection), and copies the rows,
ids and all. Without --apply it shows the tables it would make and does nothing.

./console exp:access:import shop.accdb --list
./console exp:access:import shop.accdb --prefix=shop_
./console exp:access:import shop.accdb --prefix=shop_ --connection=archive --apply
./console exp:access:import shop.mdb --tables=Customers,Orders --mode=replace --apply --format=json

Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or an unreadable file.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--list` |  | List the tables of the file with their columns, and stop |
| `--apply` |  | Make the tables and copy the rows (without it: show the plan only) |
| `--dry-run` |  | Show the plan only (the default) |
| `--connection` | erforderlich | The database to import into: site (the default) or the identifier of a data table connection |
| `--tables` | erforderlich | Only these Access tables (a comma list; names as in the file) |
| `--prefix` | erforderlich | Put this in front of every table name (lower case letters, digits, _), e.g. shop_ |
| `--mode` | erforderlich | create (the default: new tables only), append (add rows), replace (delete the rows first) |
| `--reader` | erforderlich | auto (the default), mdbtools or odbc |
| `--mdbtools-bin` | erforderlich | The directory of the MDBTools programs (default: the PATH) |
| `--driver` | erforderlich | The ODBC driver for --reader=odbc (default: Microsoft Access Driver (*.mdb, *.accdb)) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[file]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expaccessimport.php`, `kernel/private/classes/commands/expaccessimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
