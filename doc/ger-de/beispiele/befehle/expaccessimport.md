---
title: exp:expaccessimport
audience: developer, admin
category: examples
summary: Die Tabellen einer Microsoft-Access-Datei (.accdb, .mdb) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.
keywords: Konsole, Befehl, exp:expaccessimport, expaccessimport, console, command, CLI, expaccessimport.php, exp:access:import
type: generated
generated: exp:help:examples
---
# exp:expaccessimport

Die Tabellen einer Microsoft-Access-Datei (.accdb, .mdb) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.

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
| `--list` |  | Die Tabellen der Datei mit ihren Spalten auflisten und anhalten |
| `--apply` |  | Die Tabellen anlegen und die Zeilen kopieren (ohne die Option: nur den Plan zeigen) |
| `--dry-run` |  | Nur den Plan zeigen (der Standard) |
| `--connection` | erforderlich | Die Datenbank, in die importiert wird: site (der Standard) oder der Bezeichner einer Datentabellen-Verbindung |
| `--tables` | erforderlich | Nur diese Access-Tabellen (eine Kommaliste; Namen wie in der Datei) |
| `--prefix` | erforderlich | Dies vor jeden Tabellennamen setzen (Kleinbuchstaben, Ziffern, _), z. B. shop_ |
| `--mode` | erforderlich | create (der Standard: nur neue Tabellen), append (Zeilen hinzufügen), replace (zuerst die Zeilen löschen) |
| `--reader` | erforderlich | auto (der Standard), mdbtools oder odbc |
| `--mdbtools-bin` | erforderlich | Das Verzeichnis der MDBTools-Programme (Standard: der PATH) |
| `--driver` | erforderlich | Der ODBC-Treiber für --reader=odbc (Standard: Microsoft Access Driver (*.mdb, *.accdb)) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[file]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expaccessimport.php`, `kernel/private/classes/commands/expaccessimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
