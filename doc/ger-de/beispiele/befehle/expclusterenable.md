---
title: exp:expclusterenable
audience: developer, admin
category: examples
summary: "Die Installation zu einem DFS-Cluster mit einem Knoten machen: die Freigabe, die Cluster-Tabellen, die Einstellungen, die Dateien hineinverschoben; ein Probelauf ohne --apply."
keywords: Konsole, Befehl, exp:expclusterenable, expclusterenable, console, command, CLI, expclusterenable.php, exp:cluster:enable
type: generated
generated: exp:help:examples
---
# exp:expclusterenable

Die Installation zu einem DFS-Cluster mit einem Knoten machen: die Freigabe, die Cluster-Tabellen, die Einstellungen, die Dateien hineinverschoben; ein Probelauf ohne --apply.

Skript `bin/php/expclusterenable.php`, Code in `kernel/private/classes/commands/expclusterenable.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expclusterenable --help
./console exp:cluster:enable --help
php bin/php/expclusterenable.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Make the installation a one-node DFS cluster
Makes the share folder (default: dfs next to the installation, --share another one outside it), the
kernel's cluster tables in the site's own database (kernel/sql/<engine>/cluster_dfs_schema.sql; the
collections of cluster_dfs_schema.json on MongoDB), the
cluster settings as a marked block of settings/override/file.ini.append.php and config.cluster.php
for the cluster gateway, clears the INI caches, and moves the stored files in with clusterize.php
(once per var directory; --no-move leaves that for later). MySQL/MariaDB, PostgreSQL, MongoDB, Oracle, SQL Server,
or SQLite for
one node only. The rewrite rule of the gateway is printed for the web server: add it
in front of the site's own rules. Files that change are backed up to var/backup/cluster/. Without
--apply nothing is written.

./console exp:cluster:enable                                  what would be done
./console exp:cluster:enable --apply
./console exp:cluster:enable --share=/mnt/e1/dfs/example.com --apply

Exit code: 0 done, shown, or on already; 1 a step failed (what was written is put back); 2 wrong
options or the installation cannot be a cluster (its database, its own cluster settings).
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--share` | erforderlich | der Freigabeordner, ein absoluter Pfad außerhalb der Installation (Standard: dfs daneben) |
| `--backend` | erforderlich | auto (der Standard: die Datenbank der Website), mysqli, postgresql, sqlite, mongodb, oracle oder sqlserver |
| `--no-move` |  | die gespeicherten Dateien jetzt nicht hineinverschieben (selbst bin/php/clusterize.php ausführen) |
| `--apply` |  | schreiben; ohne diese Option wird nichts geändert |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expclusterenable.php`, `kernel/private/classes/commands/expclusterenable.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
