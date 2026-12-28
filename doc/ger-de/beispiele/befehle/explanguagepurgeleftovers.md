---
title: exp:explanguagepurgeleftovers
audience: developer, admin
category: examples
summary: Entfernen, was entfernte Inhaltssprachen zurückgelassen haben (Entwürfe und alte Versionen, Namen, URL-Aliase, Zustände, Tags, Workflow-Ereignisse), damit ihre Plätze für andere Sprachen frei sind; ein Probelauf ohne --apply.
keywords: Konsole, Befehl, exp:explanguagepurgeleftovers, explanguagepurgeleftovers, console, command, CLI, explanguagepurgeleftovers.php, exp:language:purge-leftovers
type: generated
generated: exp:help:examples
---
# exp:explanguagepurgeleftovers

Entfernen, was entfernte Inhaltssprachen zurückgelassen haben (Entwürfe und alte Versionen, Namen, URL-Aliase, Zustände, Tags, Workflow-Ereignisse), damit ihre Plätze für andere Sprachen frei sind; ein Probelauf ohne --apply.

Skript `bin/php/explanguagepurgeleftovers.php`, Code in `kernel/private/classes/commands/explanguagepurgeleftovers.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:explanguagepurgeleftovers --help
./console exp:language:purge-leftovers --help
php bin/php/explanguagepurgeleftovers.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Remove what removed content languages left behind
An installation has 62 places for content languages. A language can be removed while drafts, old
versions, URL aliases, states, tags or workflow events still have it; its place is then not given
to another language, or they would turn up in that one. This command shows them by table and
removes them: a draft or old version that exists in no other language, else only the translation.
An object, class, state or tag that exists in a removed language only, and a workflow event that
is limited to one, stays and is listed (exit 1 with --apply). A version whose object is gone is
removed. Without --apply nothing is removed, and the list says how many objects lose a version. A
read or write that fails ends the run (exit 1); the output then says what was done and where the
backup is.
Removed drafts and versions cannot be restored, so --apply first makes the backup of
exp:upgrade:backup (var/backup/upgrade/<time>/) and stops when that fails.

./console exp:language:purge-leftovers
./console exp:language:purge-leftovers --apply
./console exp:language:purge-leftovers --apply --no-backup     (a backup was made another way)
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--apply` |  | Eine Sicherung erstellen und die Reste entfernen; ohne die Option listet der Befehl sie nur auf (ein Probelauf) |
| `--dry-run` |  | Die Vorgabe: auflisten, was entfernt würde, nichts ändern |
| `--no-backup` |  | Entfernen, ohne vorher eine Sicherung zu erstellen |
| `--format` | erforderlich | text (Vorgabe) oder json (die maschinenlesbare Ausgabe exp-language-leftovers/1) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/explanguagepurgeleftovers.php`, `kernel/private/classes/commands/explanguagepurgeleftovers.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
