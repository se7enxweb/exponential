---
title: exp:expclusters3migrate
audience: developer, admin
category: examples
summary: Die Dateien der Cluster-Metadaten von der DFS-Freigabe (NFS oder lokal) in den S3-Bucket kopieren; fortsetzbar.
keywords: Konsole, Befehl, exp:expclusters3migrate, expclusters3migrate, console, command, CLI, expclusters3migrate.php, exp:cluster:s3:migrate
type: generated
generated: exp:help:examples
---
# exp:expclusters3migrate

Die Dateien der Cluster-Metadaten von der DFS-Freigabe (NFS oder lokal) in den S3-Bucket kopieren; fortsetzbar.

Skript `bin/php/expclusters3migrate.php`, Code in `kernel/private/classes/commands/expclusters3migrate.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expclusters3migrate --help
./console exp:cluster:s3:migrate --help
php bin/php/expclusters3migrate.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Copies the cluster's files into the S3 bucket of file.ini [eZDFSS3Settings]
Walks the file names of the cluster metadata (file.ini [eZDFSClusteringSettings] DBBackend)
and uploads each file from the share given with --from-mount (the current MountPointPath
by default). A file already in the bucket with the same size is skipped, so a stopped run
is resumed by starting it again. The share is only read: switching DFSBackend back is the
rollback.

./console exp:cluster:s3:migrate --siteaccess=<siteaccess> --dry-run
./console exp:cluster:s3:migrate --from-mount=/mnt/nfs --path=var/site/storage

Exit code: 0 every file is in the bucket; 1 a file failed or is missing on the share; 2 wrong settings.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--from-mount` | erforderlich | Die Freigabe, von der kopiert wird (--from-mount=/mnt/nfs); Standard: file.ini MountPointPath |
| `--path` | erforderlich | Nur Namen, die mit diesem Pfad beginnen (--path=var/site/storage) |
| `--dry-run` |  | Auflisten, was kopiert würde; nichts schreiben |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expclusters3migrate.php`, `kernel/private/classes/commands/expclusters3migrate.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
