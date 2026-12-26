---
title: exp:expcustomtagparity
audience: developer, admin
category: examples
summary: "Compare the custom tag library with the Exponential Platform custom tag library (exponential:custom-tags:list --json): ids, aliases, inline, attributes, types, options."
keywords: Konsole, Befehl, exp:expcustomtagparity, expcustomtagparity, console, command, CLI, expcustomtagparity.php, exp:customtag:parity
type: generated
generated: exp:help:examples
---
# exp:expcustomtagparity

Compare the custom tag library with the Exponential Platform custom tag library (exponential:custom-tags:list --json): ids, aliases, inline, attributes, types, options.

Skript `bin/php/expcustomtagparity.php`, Code in `kernel/private/classes/commands/expcustomtagparity.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expcustomtagparity --help
./console exp:customtag:parity --help
php bin/php/expcustomtagparity.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Compare the custom tag library with the Exponential Platform custom tag library
--against is the JSON that exponential:custom-tags:list --json prints in a Platform project.
Same tag ids and aliases, same inline flag, same attribute names, compatible types, same
options and required flags; the same rules as exponential:custom-tags:parity on the
Platform side. --exceptions names tags that differ on purpose (YAML-like lines
'<tag>: <reason>', or the Platform bundle's parity-exceptions.yaml).

./console exp:customtag:parity --against=platform-library.json
./console exp:customtag:parity --against=platform-library.json --exceptions=parity-exceptions.yaml

Exit code: 0 the libraries match; 1 they differ; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--against` | erforderlich | the Platform library as JSON (exponential:custom-tags:list --json) |
| `--exceptions` | erforderlich | tags that differ on purpose, one "<tag>: <reason>" per line |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expcustomtagparity.php`, `kernel/private/classes/commands/expcustomtagparity.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
