---
title: exp:expcassandraimport
audience: developer, admin
category: examples
summary: Import the tables of an Apache Cassandra or ScyllaDB keyspace into the site's database or a data table connection.
keywords: Konsole, Befehl, exp:expcassandraimport, expcassandraimport, console, command, CLI, expcassandraimport.php, exp:cassandra:import
type: generated
generated: exp:help:examples
---
# exp:expcassandraimport

Import the tables of an Apache Cassandra or ScyllaDB keyspace into the site's database or a data table connection.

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
| `--list` |  | List the tables of the keyspace with their columns, and stop |
| `--apply` |  | Make the tables and copy the rows (without it: show the plan only) |
| `--dry-run` |  | Show the plan only (the default) |
| `--source` | erforderlich | The data table connection to read (engine cassandra or scylladb) |
| `--engine` | erforderlich | Without --source: cassandra (the default) or scylladb |
| `--server` | erforderlich | Without --source: the node or nodes (host, host:port, a comma list) |
| `--port` | erforderlich | Without --source: the port (9042) |
| `--keyspace` | erforderlich | Without --source: the keyspace |
| `--user` | erforderlich | Without --source: the user |
| `--secret` | erforderlich | Without --source: the password, as the name of a secret (Setup > Secrets) or env:VARIABLE |
| `--connection` | erforderlich | The database to import into: site (the default) or the identifier of a data table connection |
| `--tables` | erforderlich | Only these tables (a comma list) |
| `--prefix` | erforderlich | Put this in front of every table name (lower case letters, digits, _), e.g. ev_ |
| `--mode` | erforderlich | create (the default: new tables only), append (add rows), replace (delete the rows first) |
| `--format` | erforderlich | text (Standard) oder json |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expcassandraimport.php`, `kernel/private/classes/commands/expcassandraimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
