---
title: exp:expcustomtagexport
audience: developer, admin
category: examples
summary: Write the manifest of the custom tag library (JSON, translated labels on request), for the draft generator and the parity check of the Exponential Platform custom tag library.
keywords: Konsole, Befehl, exp:expcustomtagexport, expcustomtagexport, console, command, CLI, expcustomtagexport.php, exp:customtag:export
type: generated
generated: exp:help:examples
---
# exp:expcustomtagexport

Write the manifest of the custom tag library (JSON, translated labels on request), for the draft generator and the parity check of the Exponential Platform custom tag library.

Skript `bin/php/expcustomtagexport.php`, Code in `kernel/private/classes/commands/expcustomtagexport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expcustomtagexport --help
./console exp:customtag:export --help
php bin/php/expcustomtagexport.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Write the manifest of the custom tag library
One JSON document with every library tag of the siteaccess: id, family, since, inline,
typed attributes, nesting, aliases, outputs and, with --labels, the translated labels from
the .ts files (share/translations-customtags, then share/translations; context
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--output` | erforderlich | in diese Datei schreiben statt auf den Bildschirm |
| `--labels` |  | add the translated labels of every language that has them |
| `--check` | erforderlich | compare with this manifest file instead of writing; exit 1 when it differs |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expcustomtagexport.php`, `kernel/private/classes/commands/expcustomtagexport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
