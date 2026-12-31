---
title: exp:expradsurvey
audience: developer, admin
category: examples
summary: Ausgeben, wie viele Erweiterungspunkte diese Installation hat und welche es sind, als Text, JSON oder Markdown, und die dokumentierten Zahlen prüfen oder erneuern.
keywords: Konsole, Befehl, exp:expradsurvey, expradsurvey, console, command, CLI, expradsurvey.php, exp:rad:survey
type: generated
generated: exp:help:examples
---
# exp:expradsurvey

Ausgeben, wie viele Erweiterungspunkte diese Installation hat und welche es sind, als Text, JSON oder Markdown, und die dokumentierten Zahlen prüfen oder erneuern.

Skript `bin/php/expradsurvey.php`, Code in `kernel/private/classes/commands/expradsurvey.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expradsurvey --help
./console exp:rad:survey --help
php bin/php/expradsurvey.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The extension points of this installation: how many there are and what they are
Reads the settings, the modules, the templates' operators and the source, as Setup > RAD does,
and changes nothing. The extensions of a siteaccess count too: give the one of the
administration (-s <admin siteaccess>) to get the numbers its page shows.

./console exp:rad:survey                      the numbers
./console exp:rad:survey --list               the numbers and every extension point
./console exp:rad:survey --format=json        for a program
./console exp:rad:survey --check              compare with the documented numbers

Exit code: 0 done; 1 the check failed or nothing could be written; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--format` | erforderlich | text (Vorgabe), json oder markdown |
| `--language` | erforderlich | Die Sprache von --format=markdown: eng-us (Vorgabe) oder ger-de |
| `--list` |  | Auch jeden Erweiterungspunkt, nicht nur die Zahlen |
| `--check` |  | Die Zahlen mit share/extension-points.json vergleichen (für eine Standardinstallation) |
| `--strict` |  | Mit --check: Auch dann mit 1 enden, wenn sich die Zahlen weiter als die Toleranz bewegt haben |
| `--write-docs` |  | share/extension-points.json und die erzeugten Teile der Dokumentation schreiben (auf einer frischen Standardinstallation) |
| `--curated-only` |  | Mit --write-docs: nur die Zahlen der in kernel/setup/expradcatalogue.php erklärten Liste (in jedem Checkout) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expradsurvey.php`, `kernel/private/classes/commands/expradsurvey.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
