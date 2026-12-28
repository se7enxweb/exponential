# SQLite: Transaktionen warten in einer Schlange auf die Schreibsperre

Lesen Sie diese Seite, wenn Ihre Installation unter SQLite läuft (der Standard einer schnellen lokalen Installation).
Sie erklärt, was sich daran geändert hat, wie SQLite-Transaktionen beginnen, ob ein früheres Verschieben eines
Teilbaums Ihre Daten beschädigt hat, und die eine Einstellung, die Sie anpassen können. Die Änderung wurde am
2026-10-01 eingeführt und am 2026-10-02 abgeschlossen. Installationen mit MySQL, PostgreSQL, Oracle und MongoDB sind
nicht betroffen.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | Transaktionen beginnen mit `BEGIN IMMEDIATE` und warten auf die Schreibsperre, statt mit „database is locked“ fehlzuschlagen. Das Verschieben eines Knotens schneidet bei den verschobenen Pfaden kein Zeichen mehr ab. |
| Wer betroffen ist | Nur SQLite-Installationen. |
| Wie Sie es prüfen | `grep -n "SQLiteTransactionWait" settings/site.ini`, dann öffnen Sie einige Knoten, die Sie früher unter SQLite verschoben haben. |
| Wie Sie es beheben | Für neue Arbeit ist nichts zu ändern. Verschieben Sie einen beschädigten Teilbaum erneut. |

## Was sich geändert hat

- **Transaktionen beginnen mit `BEGIN IMMEDIATE`.** Veröffentlichen und Bearbeiten neben anderen Schreibenden
  (asynchrones Veröffentlichen, Inhaltsjobs, Cronjobs) schlagen nicht mehr mit „database is locked“ fehl.
- **Der Beginn einer Transaktion wartet, bis er an der Reihe ist.** Er wartet auf die Schreibenden vor ihm, bis zu
  `[DatabaseSettings] SQLiteTransactionWait` Sekunden (Standard 25), statt nach dem Busy-Timeout von SQLite von
  5 Sekunden fehlzuschlagen. Ein Beginn, der die Sperre nie erhält, schlägt sofort mit dem Grund fehl und schreibt
  nichts: Entweder wird die ganze Transaktion übernommen oder nichts.
- **`subString()` ohne Länge gibt den Rest der Zeichenkette zurück.** Bisher entfernte das Verschieben eines Knotens
  unter SQLite das letzte Zeichen von `path_string` und `path_identification_string` des verschobenen Teilbaums.

## Warten auf der Kommandozeile und bei einzelnen Anweisungen (5. November 2026)

- **Cronjobs und Skripte warten länger.** Auf der Kommandozeile wartet der Start einer Transaktion
  `[DatabaseSettings] SQLiteCLITransactionWait` Sekunden (Standard 300), nicht die 25 s einer Webanfrage. Bisher
  brach ein Cronjob (`runcronjobs.php frequent`, `global`) hinter einem langen Import mit "A database transaction in
  Exponential failed" ab.
- **Ein einzelner Schreibbefehl außerhalb einer Transaktion reiht sich ein wie eine Transaktion.** Er wartet an
  `<Datenbank>.writer-lock` bis zu `SQLiteBusyTimeout` ms in einer Webanfrage (Standard 5000) oder
  `SQLiteCLIBusyTimeout` ms auf der Kommandozeile (Standard 30000). Bisher verlor er jedes Rennen gegen eine Schleife
  kurzer Transaktionen und scheiterte mit "database is locked": ein im Online-Editor gespeicherter externer Link
  konnte während eines Imports seine URL-ID verlieren.
- **Eine Sperre, die SQLite sofort meldet, wird erneut versucht**, innerhalb derselben Wartezeit.
- **Die Fehlermeldung sagt, was passiert ist**: "database is busy: the statement waited 5.0 s for another write to
  end (limit 5 s, [DatabaseSettings] SQLiteBusyTimeout) and was not run; nothing was written".
- `SQLitePragmas[]=busy_timeout=<ms>`, wo eine Installation es gesetzt hat, gilt weiterhin vor beiden neuen
  Einstellungen.

## Gescheiterte Commits, Sperrdateien und geforkte Prozesse (28. Dezember 2026)

- **Ein `COMMIT`, der scheitert, ist eine gescheiterte Transaktion.** SQLite kann einen `COMMIT` ablehnen (volle
  Festplatte, ein aufgeschobener Fremdschlüssel, ein Leser, der im Rollback-Journal-Modus die Sperre hielt). Bisher
  gab `eZDB::commit()` `true` zurück, gespeichert war nichts, und die Verbindung behielt ihre Transaktion und die
  Schreibsperre. Jetzt wird die Transaktion zurückgerollt, die Sperre freigegeben und der Fehler gemeldet wie jede
  gescheiterte Transaktion: mit einer Fehlerseite oder einer `eZDBException`, wo der Aufrufer Ausnahmen verlangt. Bei
  allen anderen Treibern gibt `commit()` `false` zurück, wenn die Datenbank den `COMMIT` abgelehnt hat.
- **Eine Sperrdatei je Datenbank.** Mit `[DatabaseSettings] SQLiteLockDirectory` entsteht der Name der Sperrdatei aus
  dem aufgelösten Pfad der Datenbank, sodass zwei Installationen, die dieselbe Datei verschieden angeben (relativ,
  absolut, über einen Link), sich gemeinsam einreihen. Unter Windows machen auch umgekehrte und normale Schrägstriche
  sowie Groß- und Kleinbuchstaben keinen Unterschied. Ohne die Einstellung ändert sich nichts, außer bei einer
  Datenbank, die selbst ein Link ist: Ihre Sperrdateien liegen neben der Datei, auf die der Link zeigt. Prozesse, die
  vor dem Update gestartet wurden, verwenden bis zu ihrem Ende womöglich eine andere Sperrdatei; die Schreibsperre von
  SQLite selbst hält sie auseinander, nur die Reihenfolge der Warteschlange gilt dann nicht.
- **Ein geforkter Prozess gibt die Sperre seines Elternprozesses nicht mehr frei**, wenn er seine Kopie der Verbindung
  schließt.
- **Eine Sperrdatei, die sich nicht sperren lässt, ist keine Warteschlange.** Bisher wartete eine Transaktion ihre
  ganze Zeit darauf.
- **Eine Transaktion, die beginnt, während ein `SELECT` derselben Verbindung noch gelesen wird** und ein anderer
  Prozess inzwischen geschrieben hat, scheitert sofort mit diesem Grund. Bisher wartete sie ihre ganze Zeit, obwohl
  Warten das nicht beendet.

## So prüfen Sie es

1. Stellen Sie sicher, dass die Einstellung vorhanden ist:

   ```bash
   grep -n "SQLiteTransactionWait" settings/site.ini
   ```

   Erwartete Ausgabe:

   ```
   81:SQLiteTransactionWait=25
   ```

2. Haben Sie mit einer früheren Version unter SQLite Teilbäume verschoben, öffnen Sie einige der verschobenen Knoten
   über ihren URL-Alias. Bei jedem Nachfahren eines solchen Teilbaums wurden `path_string` und
   `path_identification_string` um ein Zeichen gekürzt. Ein Knoten, dessen URL-Alias sich nicht auflöst, war
   betroffen.

## So beheben Sie es

- **Beschädigter Teilbaum:** Verschieben Sie den Teilbaum erneut. Das Verschieben baut die Pfade mit dem korrigierten
  `subString()` neu auf.
- **Lange laufende Schreibende:** Gibt der Beginn einer Transaktion weiterhin auf, erhöhen Sie die Wartezeit. Halten
  Sie sie unter dem Anfrage-Timeout des Webservers (Velocity: `Q.webserver.requestTimeout`, 30 s, sofern nicht
  geändert; PHP-FPM: `request_terminate_timeout`) und erhöhen Sie beide gemeinsam.

## Einstellungen

| Datei | Block | Schlüssel | Standard | Geltungsbereich |
|---|---|---|---|---|
| `settings/site.ini` | `DatabaseSettings` | `SQLiteTransactionWait` | `25` (Sekunden) | Installation |
| `settings/site.ini` | `DatabaseSettings` | `SQLiteCLITransactionWait` | `300` (Sekunden) | Kommandozeile |
| `settings/site.ini` | `DatabaseSettings` | `SQLiteBusyTimeout` | `5000` (ms) | Webanfragen |
| `settings/site.ini` | `DatabaseSettings` | `SQLiteCLIBusyTimeout` | `30000` (ms) | Kommandozeile |

Überschreiben Sie sie in `settings/override/site.ini.append.php` und leeren Sie dann den INI-Cache:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
```

## Verwandte Seiten

- [Datenbankunterstützung](../../hilfe/datenbankunterstuetzung.md): die unterstützten Datenbanken in ihrer offiziellen Reihenfolge, SQLite zuerst
- [Spezifikation: Datenbanktreiber (SQLite und Oracle)](../../spezifikationen/6.0/datenbanktreiber-sqlite-oracle.md)
- [SQLite-Datenbankunterstützung](../../funktionen/6.0/sqlite-datenbank.md)
- [Spezifikation: der SQLite3-Datenbanktreiber](../../spezifikationen/6.0/sqlite3-datenbanktreiber.md)
- [SQLite für Exponential Platform: kein Datenbankserver nötig](../../funktionen/6.0/plattform-sqlite-installation.md)
- [Platform-SQLite-Installer](../../spezifikationen/6.0/platform-sqlite-installer.md)
- Geschichte: [Januar 2024, 1. bis 15.](../../geschichte/2024/2024-01a.md), [Januar 2024, 16. bis 31.](../../geschichte/2024/2024-01b.md),
  [April 2026](../../geschichte/2026/2026-04.md), [Juni 2026, 16. bis 30.](../../geschichte/2026/2026-06b.md)
