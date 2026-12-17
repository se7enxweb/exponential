---
title: exp:changelog
audience: developer, admin
category: examples
summary: "Die Changelog-Fragmente von Pull-Requests (doc/changelogs/<series>/unreleased/*.md): sie auflisten oder in den Changelog des Release einarbeiten."
keywords: Konsole, Befehl, exp:changelog, changelog, console, command, CLI, changelog.php
type: generated
generated: exp:help:examples
---
# exp:changelog

Die Changelog-Fragmente von Pull-Requests (doc/changelogs/<series>/unreleased/*.md): sie auflisten oder in den Changelog des Release einarbeiten.

Skript `bin/php/changelog.php`, Code in `kernel/private/classes/commands/changelog.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:changelog --help
php bin/php/changelog.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md)

./console exp:changelog list                 the fragments of every series, in the order they fold
./console exp:changelog fold                 append them to the release's changelog and remove them
./console exp:changelog fold --dry-run       show what fold would do, change nothing
./console exp:changelog fold --series=6.0    one series only

Exit code: 0 fine, 1 a fragment could not be folded, 2 usage error.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--series` | erforderlich | Nur diese Serie (6.0); Standard: jede Serie mit einem Verzeichnis unreleased/ |
| `--dry-run` |  | Mit fold: auflisten, was eingearbeitet würde, nichts schreiben |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[ACTION]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/changelog.php`, `kernel/private/classes/commands/changelog.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
