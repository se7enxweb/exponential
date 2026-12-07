---
title: exp:expuserpurgeleftovers
audience: developer, admin
category: examples
summary: Die Zeilen entfernen, die entfernte Benutzerkonten zurückgelassen haben (letzter Besuch, Zuweisungen von Rollen und Rabattregeln, Posteingang der Zusammenarbeit, Benutzerbenachrichtigungen, OAuth- und Diensttokens); ein Probelauf ohne --apply.
keywords: Konsole, Befehl, exp:expuserpurgeleftovers, expuserpurgeleftovers, console, command, CLI, expuserpurgeleftovers.php, exp:user:purge-leftovers
type: generated
generated: exp:help:examples
---
# exp:expuserpurgeleftovers

Die Zeilen entfernen, die entfernte Benutzerkonten zurückgelassen haben (letzter Besuch, Zuweisungen von Rollen und Rabattregeln, Posteingang der Zusammenarbeit, Benutzerbenachrichtigungen, OAuth- und Diensttokens); ein Probelauf ohne --apply.

Skript `bin/php/expuserpurgeleftovers.php`, Code in `kernel/private/classes/commands/expuserpurgeleftovers.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expuserpurgeleftovers --help
./console exp:user:purge-leftovers --help
php bin/php/expuserpurgeleftovers.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Remove the rows that removed user accounts left behind
An account removed before this version left rows in tables whose classes had no removal by
user: the last visit, role and discount rule assignments, the collaboration inbox, the user
notifications, the OAuth tokens of the REST API and the service tokens. A row is left over when
the id in it names no content object any more. Removing an account now removes them with it.
History stays: who created a version, an object or an order, and the audit. Without --apply
nothing is removed.

./console exp:user:purge-leftovers
./console exp:user:purge-leftovers --apply
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--apply` |  | Die Änderung vornehmen; ohne die Option listet der Befehl nur auf, was er ändern würde (ein Probelauf) |
| `--dry-run` |  | Die Vorgabe, beibehalten für Skripte, die sie übergeben: auflisten, was sich ändern würde, nichts ändern |
| `--as` | erforderlich | Als dieser Benutzer handeln (Anmeldename, E-Mail-Adresse oder ID; Vorgabe der Benutzer aus [UserSettings] UserCreatorID); das Audit hält ihn als Handelnden fest |
| `--format` | erforderlich | text (Vorgabe) oder json (die maschinenlesbare Ausgabe exp-user/1) |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expuserpurgeleftovers.php`, `kernel/private/classes/commands/expuserpurgeleftovers.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
