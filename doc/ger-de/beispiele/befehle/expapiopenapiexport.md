---
title: exp:expapiopenapiexport
audience: developer, admin
category: examples
summary: Das OpenAPI-3.1-Dokument der Content-API eines Siteaccess schreiben, aus seinen Inhaltsklassen generiert (oder das Kerndokument ohne Klassen), für Codegeneratoren und die CI.
keywords: Konsole, Befehl, exp:expapiopenapiexport, expapiopenapiexport, console, command, CLI, expapiopenapiexport.php, exp:api:openapi:export
type: generated
generated: exp:help:examples
---
# exp:expapiopenapiexport

Das OpenAPI-3.1-Dokument der Content-API eines Siteaccess schreiben, aus seinen Inhaltsklassen generiert (oder das Kerndokument ohne Klassen), für Codegeneratoren und die CI.

Skript `bin/php/expapiopenapiexport.php`, Code in `kernel/private/classes/commands/expapiopenapiexport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expapiopenapiexport --help
./console exp:api:openapi:export --help
php bin/php/expapiopenapiexport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Write the OpenAPI 3.1 document of the content API (/api/content/v1)
It is generated from the content classes of the siteaccess, as /api/openapi.json serves it,
whether or not the API is switched on. --core writes the document without classes: the value
types, ContentBase, Location, pages and errors, and the operations of the feature sets an app
edits with (share/api/exponential-core.openapi.json); --extended adds every other feature set
(share/api/exponential-extended.openapi.json).

./console exp:api:openapi:export --siteaccess=site --output=openapi.json
./console exp:api:openapi:export --server-url=https://www.example.com/api/content/v1
./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json
./console exp:api:openapi:export --extended --output=share/api/exponential-extended.openapi.json

Exit code: 0 written; 1 the file could not be written; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--server-url` | erforderlich | die Adresse der API im Dokument (servers) |
| `--core` |  | das Kerndokument, ohne Klassen |
| `--extended` |  | das erweiterte Dokument: das Kerndokument und jedes Feature-Set |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapiopenapiexport.php`, `kernel/private/classes/commands/expapiopenapiexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
