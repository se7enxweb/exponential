---
title: exp:expgraphqlschemaexport
audience: developer, admin
category: examples
summary: Write the GraphQL schema of a siteaccess in the schema language (SDL) with its hash beside it (<file>.sha), for code generators and CI.
keywords: Konsole, Befehl, exp:expgraphqlschemaexport, expgraphqlschemaexport, console, command, CLI, expgraphqlschemaexport.php, exp:graphql:schema:export
type: generated
generated: exp:help:examples
---
# exp:expgraphqlschemaexport

Write the GraphQL schema of a siteaccess in the schema language (SDL) with its hash beside it (<file>.sha), for code generators and CI.

Skript `bin/php/expgraphqlschemaexport.php`, Code in `kernel/private/classes/commands/expgraphqlschemaexport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expgraphqlschemaexport --help
./console exp:graphql:schema:export --help
php bin/php/expgraphqlschemaexport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Write the GraphQL schema of a siteaccess in the schema language (SDL)
The same schema /api/graphql/schema.graphql serves, generated from the content classes, whether
or not the API is switched on. Its hash is written beside it (<output>.sha) and printed.

./console exp:graphql:schema:export --siteaccess=site --output=schema.graphql

Exit code: 0 written; 1 the file could not be written; 2 wrong options; 3 the library is missing.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | the file to write (default schema.graphql) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expgraphqlschemaexport.php`, `kernel/private/classes/commands/expgraphqlschemaexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
