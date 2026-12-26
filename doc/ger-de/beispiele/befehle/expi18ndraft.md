---
title: exp:expi18ndraft
audience: developer, admin
category: examples
summary: "Bringt neue Quelltexte in jeden Katalog eines Übersetzungsverzeichnisses: maschinell entworfen mit dem Glossar oder aus Arbeitslisten, die eine Übersetzerin ausgefüllt hat, und nach den Regeln von TRANSLATING.md geprüft, bevor etwas geschrieben wird; --check für CI."
keywords: Konsole, Befehl, exp:expi18ndraft, expi18ndraft, console, command, CLI, expi18ndraft.php, exp:i18n:draft
type: generated
generated: exp:help:examples
---
# exp:expi18ndraft

Bringt neue Quelltexte in jeden Katalog eines Übersetzungsverzeichnisses: maschinell entworfen mit dem Glossar oder aus Arbeitslisten, die eine Übersetzerin ausgefüllt hat, und nach den Regeln von TRANSLATING.md geprüft, bevor etwas geschrieben wird; --check für CI.

Skript `bin/php/expi18ndraft.php`, Code in `kernel/private/classes/commands/expi18ndraft.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expi18ndraft --help
./console exp:i18n:draft --help
php bin/php/expi18ndraft.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Translation drafts: new source strings into every catalogue (doc/eng-us/translation-drafts.md)

./console exp:i18n:draft status --input=strings.json         per catalogue: how many strings are missing
./console exp:i18n:draft status --input=strings.json --check exit 1 when one is missing or breaks a rule (CI)
./console exp:i18n:draft translate --input=strings.json      draft the missing ones with the engine (expai),
                                                             check them and write them into every catalogue
./console exp:i18n:draft export --input=strings.json --out=var/tmp/drafts
                                                             one worklist <locale>.json a catalogue, to fill in
./console exp:i18n:draft import --input=strings.json --from=var/tmp/drafts
                                                             check the filled worklists and write them

The input is a JSON list of { context, source, comment } or a TSV file (context, source, comment).
--catalogue=extension/<name>/translations works on an extension's catalogues; --locale=ger-DE,fre-FR on some.
--dry-run checks and counts, writes nothing. Running it again changes nothing.

Exit code: 0 fine, 1 problems found (a string missing or failing a rule), 2 usage error.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--input` | erforderlich | Die Texte: eine JSON-Liste von { context, source, comment } oder TSV (context TAB source [TAB comment]) |
| `--catalogue` | erforderlich | Das Übersetzungsverzeichnis, relativ zur Installation (Vorgabe share/translations) |
| `--locale` | erforderlich | Nur diese Kataloge, durch Kommas getrennt (ger-DE,fre-FR) |
| `--out` | erforderlich | Mit export: das Verzeichnis der Arbeitslisten; mit translate: die Entwürfe zusätzlich dort behalten |
| `--from` | erforderlich | Mit import: das Verzeichnis der ausgefüllten Arbeitslisten |
| `--engine` | erforderlich | Mit translate: expai (Vorgabe, i18n.ini [TranslationDraftSettings] Engine) oder custom (EngineClass) |
| `--model` | erforderlich | Mit translate und expai: der Modell-Alias (Vorgabe: [TranslationDraftSettings] Model, sonst das Standardmodell von expai) |
| `--batch` | erforderlich | Mit translate: Texte je Anfrage (Vorgabe [TranslationDraftSettings] BatchSize) |
| `--jobs` | erforderlich | Mit translate: Kataloge, die gleichzeitig übersetzt werden (Vorgabe [TranslationDraftSettings] Jobs) |
| `--dry-run` |  | Prüfen und zählen, nichts schreiben |
| `--replace` |  | Auch fertige Übersetzungen ändern (Vorgabe: eine fertige Übersetzung, die die Prüfungen besteht, bleibt) |
| `--check` |  | Mit status: Exit 1, wenn einem Katalog ein Text fehlt oder ein Text eine Regel verletzt |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[ACTION]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expi18ndraft.php`, `kernel/private/classes/commands/expi18ndraft.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
