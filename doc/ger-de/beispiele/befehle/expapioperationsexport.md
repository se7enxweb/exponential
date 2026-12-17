---
title: exp:expapioperationsexport
audience: developer, admin
category: examples
summary: "Das Referenz-OpenAPI-Dokument der Funktionsgruppen schreiben: das Kerndokument der Content-API mit den Operationen jedes verfügbaren Providers, eingeschaltet oder nicht (woraus @exponentialcms/api generiert wird)."
keywords: Konsole, Befehl, exp:expapioperationsexport, expapioperationsexport, console, command, CLI, expapioperationsexport.php, exp:api:operations:export
type: generated
generated: exp:help:examples
---
# exp:expapioperationsexport

Das Referenz-OpenAPI-Dokument der Funktionsgruppen schreiben: das Kerndokument der Content-API mit den Operationen jedes verfügbaren Providers, eingeschaltet oder nicht (woraus @exponentialcms/api generiert wird).

Skript `bin/php/expapioperationsexport.php`, Code in `kernel/private/classes/commands/expapioperationsexport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expapioperationsexport --help
./console exp:api:operations:export --help
php bin/php/expapioperationsexport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Write the reference OpenAPI 3.1 document of the feature sets
The core document of the content API (no content classes) with the operations of every provider of
rest.ini [ApiOperationSettings] ProviderList[] that is available, whether or not EnabledSetList[]
switches its set on. The generated SDK (@exponentialcms/api) is made from it; a site generates its own
client from /api/openapi.json instead.

./console exp:api:operations:export --output=exponential-operations.openapi.json
./console exp:api:operations:export --set=health --set=services

Exit code: 0 written; 1 a provider has faults or the file could not be written; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--server-url` | erforderlich | die Adresse der API im Dokument (servers) |
| `--set` | erforderlich | nur diese Gruppen (die Option wiederholen) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapioperationsexport.php`, `kernel/private/classes/commands/expapioperationsexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
