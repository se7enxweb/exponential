---
title: exp:expapiopenapiexport
audience: developer, admin
category: examples
summary: Write the OpenAPI 3.1 document of the content API of a siteaccess, generated from its content classes (or the core document without classes), for code generators and CI.
keywords: Konsole, Befehl, exp:expapiopenapiexport, expapiopenapiexport, console, command, CLI, expapiopenapiexport.php, exp:api:openapi:export
type: generated
generated: exp:help:examples
---
# exp:expapiopenapiexport

Write the OpenAPI 3.1 document of the content API of a siteaccess, generated from its content classes (or the core document without classes), for code generators and CI.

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
types, ContentBase, Location, pages and errors (share/api/exponential-core.openapi.json).

./console exp:api:openapi:export --siteaccess=site --output=openapi.json
./console exp:api:openapi:export --server-url=https://www.example.com/api/content/v1
./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json

Exit code: 0 written; 1 the file could not be written; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--server-url` | erforderlich | the address of the API in the document (servers) |
| `--core` |  | the core document, without classes |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapiopenapiexport.php`, `kernel/private/classes/commands/expapiopenapiexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
