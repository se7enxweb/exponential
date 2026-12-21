---
title: exp:expclusters3check
audience: developer, admin
category: examples
summary: "Das S3-DFS-Backend prüfen: Einstellungen, Bucket-Zugriff (ein Testobjekt schreiben, lesen, auflisten, löschen), verwaiste Objekte."
keywords: Konsole, Befehl, exp:expclusters3check, expclusters3check, console, command, CLI, expclusters3check.php, exp:cluster:s3:check
type: generated
generated: exp:help:examples
---
# exp:expclusters3check

Das S3-DFS-Backend prüfen: Einstellungen, Bucket-Zugriff (ein Testobjekt schreiben, lesen, auflisten, löschen), verwaiste Objekte.

Skript `bin/php/expclusters3check.php`, Code in `kernel/private/classes/commands/expclusters3check.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expclusters3check --help
./console exp:cluster:s3:check --help
php bin/php/expclusters3check.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Checks the S3 DFS backend before and after switching to it
Reads file.ini [eZDFSS3Settings] of the siteaccess, checks the settings, then writes,
reads, lists and deletes a test object below <Prefix>.exp-check/. Changes no stored file.
--orphans lists the objects below the prefix that the cluster metadata does not know
(left by an interrupted rename); --orphans --delete-orphans deletes exactly those.

./console exp:cluster:s3:check --siteaccess=<siteaccess>
./console exp:cluster:s3:check --orphans

Exit code: 0 every check passed; 1 a check failed; 2 wrong settings or options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--orphans` |  | Objekte unterhalb des Präfixes ohne Metadatenzeile auflisten (liest das ganze Präfix) |
| `--delete-orphans` |  | Mit --orphans: die aufgelisteten Objekte löschen |
| `--limit` | erforderlich | Mit --orphans: nach so vielen verwaisten Objekten anhalten (--limit=1000) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expclusters3check.php`, `kernel/private/classes/commands/expclusters3check.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
