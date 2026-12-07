# Bearbeitungssperren: ein Redakteur je Objekt und Sprache (6.0.15)

Lesen Sie diese Seite, wenn zwei Redakteure, oder ein Redakteur und ein Headless-Frontend, erst beim Veröffentlichen
merken, dass sie dieselbe Seite bearbeitet haben, oder wenn Sie ein Werkzeug schreiben, das zeigen soll, wer ein
Objekt gerade bearbeitet.

## Was eine Sperre ist

Eine Bearbeitungssperre sagt, dass ein Benutzer ein Inhaltsobjekt in einer Sprache zum Bearbeiten hält. Sie hat einen
Halter, einen Beginn und ein Ende, und sie ist **beratend**: Sie sagt es den anderen und hält einen zweiten Redakteur
davon ab, das Bearbeitungsformular versehentlich zu öffnen, blockiert aber nie das Veröffentlichen. Nichts, was ohne
Sperren funktioniert, hört mit ihnen auf zu funktionieren.

| | |
|---|---|
| Genommen | wenn sich die Bearbeitungsseite eines Entwurfs öffnet, oder über `editorial.lock.acquire` |
| Verlängert | durch jeden Aufruf der Bearbeitungsseite: jedes Speichern und jedes automatische Speichern des Entwurfs |
| Zurückgegeben | wenn der Entwurf veröffentlicht oder verworfen wird, oder über `editorial.lock.release` |
| Endet | `Timeout` Sekunden nach der letzten Verlängerung (standardmäßig 1800): dann darf jeder sie nehmen |
| Gebrochen | von einem Benutzer mit der Richtlinie `content/unlock`, auf der Bearbeitungsseite oder über `editorial.lock.forceRelease` |

Eine Sperre je Objekt **und Sprache**: Ein englischer und ein deutscher Redakteur desselben Objekts halten einander
nicht auf.

Der Kernel kannte schon drei Arten von Sperren, keine mit einem Halter: die Objektzustandsgruppe `ez_lock` (ein
Zustand, der nur Benutzer bindet, deren Richtlinien eine Zustandseinschränkung tragen), die Sperre des Klasseneditors
und die Prüfung auf Bearbeitungskonflikte beim Veröffentlichen. Bearbeitungssperren kommen als Viertes hinzu und ändern
keine davon.

## Einschalten

Standardmäßig aus. Ausgeschaltet liest und schreibt der Kernel keine Sperre, und die Sperroperationen der API werden
nicht aufgeführt.

```ini
# settings/override/content.ini.append.php (oder ein Siteaccess)
[EditLockSettings]
Enabled=true
# Sekunden, die eine Sperre nach dem letzten Speichern oder automatischen Speichern hält (mindestens 60)
Timeout=1800
```

Die Sperren stehen in der Tabelle `ezcontentobject_lock` (Objekt-ID, Sprache, Benutzer-ID, genommen, endet, gebrochen
von). Neue Installationen haben sie; eine aktualisierte bekommt sie aus dem Upgrade-Schritt `6.0.15-content-lock-table`
oder aus dem Update-SQL Ihrer Datenbank in `update/database/<engine>/6.0/`:

```bash
./console exp:upgrade:scripts --only=6.0.15-content-lock-table           # was er ändern würde (Probelauf)
./console exp:upgrade:scripts --only=6.0.15-content-lock-table --apply
```

Der Cronjob-Teil `unlock` entfernt die beendeten Sperren. Er gehört nicht zum Standardlauf
(`cronjob.ini [CronjobSettings] ForbiddenParts[]`): Lassen Sie ihn laufen, wann Sie wollen, etwa nachts. Beendete
Sperren sind für jeden frei, ob der Teil läuft oder nicht; er hält nur die Tabelle klein.

```bash
php runcronjobs.php unlock
```

Der Teil `unlock` gibt wie bisher auch den Objektzustand `ez_lock/locked` frei.

## Auf der Bearbeitungsseite

- **Niemand sonst hält die Sperre**: Das Formular öffnet sich wie immer, und der Redakteur hält ab jetzt die Sperre.
- **Ein anderer Benutzer hält sie**: Statt des Formulars sagt die Seite, wer seit wann bearbeitet und bis wann die
  Sperre hält, und bietet **Ansehen** (das Objekt, nur lesend). Ein Benutzer mit `content/unlock` bekommt auch **Sperre
  brechen und bearbeiten**: Die Sperre wird gebrochen, das Brechen im Prüfprotokoll festgehalten, und das Formular
  öffnet sich.
- **Die eigene Sperre wurde gebrochen**, während der Redakteur bearbeitete: Das nächste Speichern (oder automatische
  Speichern) sagt es über den Feldern („Your edit lock was broken by an administrator“), und der Redakteur hält die
  Sperre wieder, wenn niemand sonst sie genommen hat.
- **Ein anderer Benutzer hat die Sperre genommen**, nachdem sie gebrochen wurde oder endete: Das Speichern bleibt wie
  immer erhalten (der Entwurf gehört dem Redakteur), und die Seite sagt, wer die Sperre jetzt hält. Veröffentlichen
  bleibt möglich; die Konfliktprüfung beim Veröffentlichen zeigt wie immer die inzwischen veröffentlichten Versionen.

Der Hinweis über den Feldern ist das Template `content/edit/lock_notice.tpl`, eingebunden über
`content.ini [EditSettings] AdditionalTemplates[]`; die Seite statt des Formulars ist `content/edit_locked.tpl`. Beide
gibt es für das Standard-Design und admin4, und beide lassen sich wie jedes Template überschreiben.

## Wer eine Sperre brechen darf

Die Richtlinienfunktion `content/unlock` (ohne eigene Einschränkungen). Administrator hat sie über `content/*`; geben
Sie sie der Rolle eines Chefredakteurs (Rollen und Richtlinien, die Rolle, Neue Richtlinie: Modul content, Funktion
unlock), wenn er eine Seite übernehmen können soll.

Jedes Brechen wird im Prüfprotokoll als `content.object.lock.break` festgehalten (standardmäßig an): das Objekt, die
Sprache, der Halter, wann er die Sperre nahm und wann sie geendet hätte, und wer sie brach.

## In der API

Der Bereich `editorial` führt vier Operationen auf, solange Sperren eingeschaltet sind
([Versionen und Redaktion](../../headless/versionen-und-redaktion.md)):

| Operation | REST | Antwort |
|---|---|---|
| `editorial.lock.get` | `GET .../editorial/objects/{objectId}/lock?language=` | `held`, der Halter (`userId`, `userName`), `acquired`, `expires`, `mine` |
| `editorial.lock.acquire` | `POST .../editorial/objects/{objectId}/lock` | die Sperre; 409 `locked` mit dem Halter in `lock`, solange ein anderer Benutzer sie hält |
| `editorial.lock.release` | `POST .../editorial/objects/{objectId}/lock/release` | die Sperre nach der Rückgabe der eigenen |
| `editorial.lock.forceRelease` | `POST .../editorial/objects/{objectId}/lock/force-release` | bricht die Sperre eines anderen Benutzers; 403 ohne `content/unlock` |

Die Sprache ist standardmäßig die Hauptsprache des Objekts. Ein unbekanntes Objekt oder eines, das der Anfragende
nicht lesen darf, antwortet mit 404. Ein Headless-Editor ruft `acquire` auf, wenn er sein Formular öffnet, und wieder,
während der Redakteur arbeitet (jeder Aufruf verlängert die Sperre), und `release`, wenn er fertig ist.

```bash
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"language":"eng-GB"}' https://www.example.com/api/content/v1/editorial/objects/57/lock
# {"objectId":57,"language":"eng-GB","held":true,"userId":14,"userName":"Jane Editor",
#  "acquired":"2026-12-06T09:00:00Z","expires":"2026-12-06T09:30:00Z","mine":true}
```

Zwei Ereignisse gehen ins Ereignisjournal (Webhooks, GraphQL-Subscriptions, `events.feed`), an das Objekt und
`content/versionread` gebunden, damit ein Frontend eine Sperre zeigen kann, sobald sie entsteht:

| Art | Felder |
|---|---|
| `content.lock.acquired` | `language`, `userId` (der Halter), `expires` |
| `content.lock.released` | `language`, `userId` (der Halter), `forced` (true: von einem Administrator gebrochen) |

Halter erscheinen nur mit ID und Namen; sonst wird nichts vom Konto geantwortet.

## Grenzen

- Die Sperre ist beratend. Wer die Bearbeitungsseite nie öffnet (ein Skript, ein Import, ein API-Client, der nicht
  nach der Sperre fragt), wird von ihr nicht aufgehalten.
- Eine gebrochene Sperre erfährt ihr Halter nur, solange der Vermerk des Brechens da ist: Der Cronjob-Teil `unlock`
  entfernt ihn mit den beendeten Sperren.
- Der Klasseneditor behält seine eigene Sperre (`content.ini [ClassSettings] DraftTimeout`); Klassen sind keine
  Inhaltsobjekte.
