---
title: exp:exptroncatalogueexport
audience: developer, admin
category: examples
summary: Den Werkzeugkatalog von tron (jedes Werkzeug, mit JSON-Schemas für Ein- und Ausgabe und Hashes) als tron-catalogue.json und seine .sha-Datei schreiben, die Referenz, aus der @exponentialcms/ai-tools generiert wird.
keywords: Konsole, Befehl, exp:exptroncatalogueexport, exptroncatalogueexport, console, command, CLI, exptroncatalogueexport.php, exp:tron:catalogue:export
type: generated
generated: exp:help:examples
---
# exp:exptroncatalogueexport

Den Werkzeugkatalog von tron (jedes Werkzeug, mit JSON-Schemas für Ein- und Ausgabe und Hashes) als tron-catalogue.json und seine .sha-Datei schreiben, die Referenz, aus der @exponentialcms/ai-tools generiert wird.

Skript `bin/php/exptroncatalogueexport.php`, Code in `kernel/private/classes/commands/exptroncatalogueexport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:exptroncatalogueexport --help
./console exp:tron:catalogue:export --help
php bin/php/exptroncatalogueexport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Write tron's tool catalogue
Every tool tron's registry holds in this installation (the programs it loads, the switches of
Setup > tron), whatever a user's policies allow: name, program, input and output JSON Schema, flags,
policy, a hash per tool and the catalogue hash. The file is what @exponentialcms/ai-tools generates its
tool types from; the .sha file next to it holds the catalogue hash. Over HTTP the same entries, filtered
by the requester's policies, are GET /api/content/v1/tron/tools (the set tron).

./console exp:tron:catalogue:export --output=tron-catalogue.json
./console exp:tron:catalogue:export --check=<hash>

Exit code: 0 written (or the hash matches); 1 tron is not installed or cannot start, the file could not
be written, or the hash differs; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | in diese Datei (und <file>.sha) statt auf den Bildschirm schreiben |
| `--check` | erforderlich | nur den Hash des Katalogs mit diesem vergleichen |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/exptroncatalogueexport.php`, `kernel/private/classes/commands/exptroncatalogueexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
