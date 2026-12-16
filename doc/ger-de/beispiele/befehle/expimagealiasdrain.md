---
title: exp:expimagealiasdrain
audience: developer, admin
category: examples
summary: Die im Rückstau dieses Servers wartenden Bild-Aliase erzeugen, als eigener Prozess (von einer Webanfrage gestartet).
keywords: Konsole, Befehl, exp:expimagealiasdrain, expimagealiasdrain, console, command, CLI, expimagealiasdrain.php
type: generated
generated: exp:help:examples
---
# exp:expimagealiasdrain

Die im Rückstau dieses Servers wartenden Bild-Aliase erzeugen, als eigener Prozess (von einer Webanfrage gestartet).

Skript `bin/php/expimagealiasdrain.php`, Code in `kernel/private/classes/commands/expimagealiasdrain.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expimagealiasdrain --help
php bin/php/expimagealiasdrain.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Makes the image aliases waiting in the backlog of this server (settings/image.ini
[AliasSettings] Backlog, BacklogDrainer). Started by web requests after their answer;
one process per drainer slot (--slot, 0 to MaxParallel - 1).
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--slot` | erforderlich | der Drainer-Slot, den dieser Prozess belegt (0 bis MaxParallel - 1) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expimagealiasdrain.php`, `kernel/private/classes/commands/expimagealiasdrain.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
