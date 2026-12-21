---
title: exp:expbuild
audience: developer, admin
category: examples
summary: "Eine Installation für ein schreibgeschütztes Code-Verzeichnis vorbereiten: Autoloads, INI- und Template-Caches, Übersetzungen, gepackte Assets, der beschreibbare Link."
keywords: Konsole, Befehl, exp:expbuild, expbuild, console, command, CLI, expbuild.php, exp:build
type: generated
generated: exp:help:examples
---
# exp:expbuild

Eine Installation für ein schreibgeschütztes Code-Verzeichnis vorbereiten: Autoloads, INI- und Template-Caches, Übersetzungen, gepackte Assets, der beschreibbare Link.

Skript `bin/php/expbuild.php`, Code in `kernel/private/classes/commands/expbuild.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expbuild --help
./console exp:build --help
php bin/php/expbuild.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Prepares the installation for a read-only code directory (AWS Lambda, containers)
Steps (each PASS/FAIL with its time): autoloads, ini (compiled INI files of every siteaccess),
templates (compiled templates of every design of every siteaccess), translations, assets
(packed JavaScript and CSS, written through the cluster file handler: DFS, bucket, CDN),
image-aliases (with --image-aliases), seed (the caches into var-seed/), link (with
--writable-dir: var/ becomes a link to <dir>/var). Run it in the image build, never on a
running installation.

./console exp:build --writable-dir=/tmp/exp
./console exp:build --only=ini,templates --siteaccess-list=site,admin

Exit code: 0 every step passed; 1 a step failed (it names the file); 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--siteaccess-list` | erforderlich | Zu erstellende Siteaccesses, durch Kommas getrennt (Standard: AvailableSiteAccessList) |
| `--only` | erforderlich | Nur diese Schritte ausführen, durch Kommas getrennt |
| `--skip` | erforderlich | Diese Schritte überspringen, durch Kommas getrennt |
| `--image-aliases` |  | Auch die Bildaliase jedes gespeicherten Bildes erzeugen |
| `--writable-dir` | erforderlich | Das beschreibbare Verzeichnis zur Laufzeit (EXP_WRITABLE_DIR): var/ wird ein Link auf <dir>/var |
| `--step` | erforderlich | Intern: ein Schritt für den Siteaccess von --siteaccess (läuft in einem eigenen Prozess) |
| `--dry-run` |  | Die Schritte und Siteaccesses auflisten, nichts ändern |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expbuild.php`, `kernel/private/classes/commands/expbuild.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
