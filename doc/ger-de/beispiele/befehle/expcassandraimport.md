---
title: exp:expcassandraimport
audience: developer, admin
category: examples
summary: Die Tabellen eines Keyspace von Apache Cassandra oder ScyllaDB in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.
keywords: Konsole, Befehl, exp:expcassandraimport, expcassandraimport, console, command, CLI, expcassandraimport.php, exp:cassandra:import
type: generated
generated: exp:help:examples
---
# exp:expcassandraimport

Die Tabellen eines Keyspace von Apache Cassandra oder ScyllaDB in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.

Skript `bin/php/expcassandraimport.php`, Code in `kernel/private/classes/commands/expcassandraimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expcassandraimport --help
./console exp:cassandra:import --help
php bin/php/expcassandraimport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Import the tables of an Apache Cassandra or ScyllaDB keyspace into a database of this installation
Reads the keyspace through CQL (PHP 8.1 and the library mroosz/php-cassandra), makes the tables in the
site's database or in a data table connection (--connection), and copies the rows page by page. The
source is a data table connection of the engine cassandra or scylladb (--source), or a server named here.
Without --apply it shows the tables it would make and does nothing.

./console exp:cassandra:import --source=events --list
./console exp:cassandra:import --source=events --prefix=ev_
./console exp:cassandra:import --server=cass1,cass2 --keyspace=shop --user=reader --secret=env:CASSANDRA_PASSWORD --apply
./console exp:cassandra:import --source=events --tables=orders --connection=archive --mode=replace --apply --format=json

Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--list` |  | Die Tabellen des Keyspace mit ihren Spalten auflisten und anhalten |
| `--apply` |  | Die Tabellen anlegen und die Zeilen kopieren (ohne die Option: nur den Plan zeigen) |
| `--dry-run` |  | Nur den Plan zeigen (der Standard) |
| `--source` | erforderlich | Die zu lesende Datentabellen-Verbindung (Engine cassandra oder scylladb) |
| `--engine` | erforderlich | Ohne --source: cassandra (der Standard) oder scylladb |
| `--server` | erforderlich | Ohne --source: der Knoten oder die Knoten (host, host:port, eine Kommaliste) |
| `--port` | erforderlich | Ohne --source: der Port (9042) |
| `--keyspace` | erforderlich | Ohne --source: der Keyspace |
| `--user` | erforderlich | Ohne --source: der Benutzer |
| `--secret` | erforderlich | Ohne --source: das Passwort, als Name eines Geheimnisses (Setup > Secrets) oder env:VARIABLE |
| `--connection` | erforderlich | Die Datenbank, in die importiert wird: site (der Standard) oder der Bezeichner einer Datentabellen-Verbindung |
| `--tables` | erforderlich | Nur diese Tabellen (eine Kommaliste) |
| `--prefix` | erforderlich | Dies vor jeden Tabellennamen setzen (Kleinbuchstaben, Ziffern, _), z. B. ev_ |
| `--mode` | erforderlich | create (der Standard: nur neue Tabellen), append (Zeilen hinzufügen), replace (zuerst die Zeilen löschen) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expcassandraimport.php`, `kernel/private/classes/commands/expcassandraimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
