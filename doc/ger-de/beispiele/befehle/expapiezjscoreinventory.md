---
title: exp:expapiezjscoreinventory
audience: developer, admin
category: examples
summary: "Die ezjscore-Serverfunktionen eines Siteaccess, für die Dienstbrücke eingeordnet: headless-useful, ui-only, unsafe oder dead; Anzahlen je Klasse, jede Funktion mit ihrem Grund, die Allowlist-Zeilen der nützlichen."
keywords: Konsole, Befehl, exp:expapiezjscoreinventory, expapiezjscoreinventory, console, command, CLI, expapiezjscoreinventory.php, exp:api:ezjscore:inventory
type: generated
generated: exp:help:examples
---
# exp:expapiezjscoreinventory

Die ezjscore-Serverfunktionen eines Siteaccess, für die Dienstbrücke eingeordnet: headless-useful, ui-only, unsafe oder dead; Anzahlen je Klasse, jede Funktion mit ihrem Grund, die Allowlist-Zeilen der nützlichen.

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
| `--format` | erforderlich | table, md oder json |
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--class` | erforderlich | nur die Funktionen dieses Abschnitts oder dieser Klasse |
| `--category` | erforderlich | nur diese Kategorie |
| `--allowlist` |  | die rest.ini-Zeilen der headless-useful-Funktionen ausgeben |
| `--reads` |  | mit --allowlist: nur Lesezugriffe |
| `--fail-on` | erforderlich | mit 1 beenden, wenn eine Funktion dieser Kategorie gefunden wird |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapiezjscoreinventory.php`, `kernel/private/classes/commands/expapiezjscoreinventory.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
