---
title: exp:expreadonlycheck
audience: developer, admin
category: examples
summary: Jeden Pfad auflisten, in den der Kernel schreibt und der nicht im beschreibbaren Verzeichnis einer schreibgeschützten Installation liegt.
keywords: Konsole, Befehl, exp:expreadonlycheck, expreadonlycheck, console, command, CLI, expreadonlycheck.php, exp:readonly:check
type: generated
generated: exp:help:examples
---
# exp:expreadonlycheck

Jeden Pfad auflisten, in den der Kernel schreibt und der nicht im beschreibbaren Verzeichnis einer schreibgeschützten Installation liegt.

Skript `bin/php/expreadonlycheck.php`, Code in `kernel/private/classes/commands/expreadonlycheck.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expreadonlycheck --help
./console exp:readonly:check --help
php bin/php/expreadonlycheck.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Checks an installation for a read-only code directory
For every siteaccess (or --siteaccess-list): each path setting the kernel writes to
(VarDir, cache, log, storage, INI cache, ExpiryDir) must lie below var/, which leads to the
writable directory (EXP_WRITABLE_DIR / site.ini [FileSettings] WritableDir).

./console exp:readonly:check

Exit code: 0 every path is inside; 1 a path is outside (setting and value named).
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--siteaccess-list` | erforderlich | Zu prüfende Siteaccesses, durch Kommas getrennt (Standard: AvailableSiteAccessList) |
| `--step-one` |  | Intern: nur den Siteaccess von --siteaccess prüfen |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expreadonlycheck.php`, `kernel/private/classes/commands/expreadonlycheck.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
