---
title: exp:explanguageextra
audience: developer, admin
category: examples
summary: Inhaltssprachen über die 62. hinaus ein- oder ausschalten und zeigen, was dagegen spricht; ohne Argument zeigt der Befehl nur den Zustand.
keywords: Konsole, Befehl, exp:explanguageextra, explanguageextra, console, command, CLI, explanguageextra.php, exp:language:extra
type: generated
generated: exp:help:examples
---
# exp:explanguageextra

Inhaltssprachen über die 62. hinaus ein- oder ausschalten und zeigen, was dagegen spricht; ohne Argument zeigt der Befehl nur den Zustand.

Skript `bin/php/explanguageextra.php`, Code in `kernel/private/classes/commands/explanguageextra.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:explanguageextra --help
./console exp:language:extra --help
php bin/php/explanguageextra.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Content languages beyond the 62nd
An installation has 62 places for content languages. Switched on here, it can have more: a further
language takes a free place if there is one, else it is a language without a place. Content can be
translated into such a language, but not be created in it: the main language has a place.
Without an argument the command shows the state, what stands against switching on, and which
extensions and settings read the 62 places themselves; they do not see the other languages.
enable is refused while old software on the same database could lose translations. It takes two
runs, at least 6 minutes apart by the clock of the database: a Platform on it can have the old
answer that long. The second run needs --confirm-other-software: not every other software on the
database can be recognized, so you confirm that none could lose translations.
disable is refused while there is a language without a place.

./console exp:language:extra
./console exp:language:extra --files
./console exp:language:extra enable
./console exp:language:extra enable --confirm-other-software
./console exp:language:extra enable --platform-cache-cleared
./console exp:language:extra disable
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--files` |  | Jede Datei nennen, die die 62 Plätze selbst liest, nicht nur ihre Zahl |
| `--confirm-other-software` |  | Mit enable, zweiter Lauf: Keine andere Software schreibt in diese Datenbank, oder es ist eine Version, die Sprachen über die 62. hinaus kennt oder das Speichern verweigert, und ihr Cache wurde nach dem ersten Lauf geleert |
| `--platform-cache-cleared` |  | Mit enable, zweiter Lauf, genügt, wenn die Datenbank eine Platform nennt: Ihr Cache wurde nach dem ersten Lauf geleert |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[action]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/explanguageextra.php`, `kernel/private/classes/commands/explanguageextra.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
