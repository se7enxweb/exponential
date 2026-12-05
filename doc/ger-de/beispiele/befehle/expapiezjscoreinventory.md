---
title: exp:expapiezjscoreinventory
audience: developer, admin
category: examples
summary: "The ezjscore server functions of a siteaccess, classified for the services bridge: headless-useful, ui-only, unsafe or dead; counts per class, every function with its reason, the allowlist lines of the useful ones."
keywords: Konsole, Befehl, exp:expapiezjscoreinventory, expapiezjscoreinventory, console, command, CLI, expapiezjscoreinventory.php, exp:api:ezjscore:inventory
type: generated
generated: exp:help:examples
---
# exp:expapiezjscoreinventory

The ezjscore server functions of a siteaccess, classified for the services bridge: headless-useful, ui-only, unsafe or dead; counts per class, every function with its reason, the allowlist lines of the useful ones.

Skript `bin/php/expapiezjscoreinventory.php`, Code in `kernel/private/classes/commands/expapiezjscoreinventory.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expapiezjscoreinventory --help
./console exp:api:ezjscore:inventory --help
php bin/php/expapiezjscoreinventory.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The ezjscore server functions of a siteaccess ([ezjscServer_*] of ezjscore.ini), classified for the
services bridge of the API contract: headless-useful, ui-only, unsafe or dead, with the reason.
--format=table (the default) prints the counts per class; md and json every function as well.
--allowlist prints rest.ini lines for the headless-useful functions (--reads: reads only).

./console exp:api:ezjscore:inventory --siteaccess=site
./console exp:api:ezjscore:inventory --format=md --output=var/tmp/ezjscore-inventory.md
./console exp:api:ezjscore:inventory --category=unsafe --format=json
./console exp:api:ezjscore:inventory --allowlist --reads
./console exp:api:ezjscore:inventory --fail-on=dead

Exit code: 0 done; 1 --fail-on found a function of that category; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--format` | erforderlich | table, md or json |
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--class` | erforderlich | only the functions of this section or class |
| `--category` | erforderlich | only this category |
| `--allowlist` |  | print the rest.ini lines of the headless-useful functions |
| `--reads` |  | with --allowlist: reads only |
| `--fail-on` | erforderlich | exit 1 when a function of this category is found |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapiezjscoreinventory.php`, `kernel/private/classes/commands/expapiezjscoreinventory.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
