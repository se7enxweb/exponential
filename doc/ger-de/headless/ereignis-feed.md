# Der Ereignis-Feed

**Worum es geht.** Der Bereich `events` ([Funktionsbereiche](funktionsbereiche.md)) bringt das Ereignisjournal als seitenweisen Feed in
den Vertrag: was sich nach einem Cursor geändert hat, so wie der Anfragende es lesen darf. Er ist das Gegenstück zum
Abfragen neben den GraphQL-Subscriptions und den Webhooks ([Ereignisse und Webhooks](ereignisse-und-webhooks.md)): dasselbe Journal, dieselben Regeln, wer welches Ereignis
sieht, dieselben öffentlichen Felder von `ContentEvent`. Ein statischer Build holt die Änderungen seit dem letzten
Lauf, eine App holt nach, was offline geschah, ein Agent folgt einem Teilbaum ohne dauerhafte Verbindung.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `events.kinds` | `GET /api/content/v1/events/kinds` | `eventsKinds` | die Arten, die der Anfragende erhalten darf: die Inhaltsarten, die explizite Art clear, die Paketarten, deren Richtlinie er hat oder die Inhalt betreffen; und ob das Journal hier geschrieben wird |
| `events.feed` | `GET /api/content/v1/events/feed[?after=&events=&classes=&subtreeId=&limit=]` | `eventsFeed` | die Ereignisse nach dem Cursor `after`, älteste zuerst, höchstens `limit` (50, bis 200); ohne `after`: keine Ereignisse und die Position des Endes |

**Cursor.** `position` ist, wo die nächste Anfrage beginnt (`after=`); nach einer vollen Seite ist `more` wahr und die
nächste Anfrage folgt sofort. Ein Cursor älter als die behaltenen Journaldateien macht mit der ältesten weiter und
antwortet `lost: true`. Ereignisse, die der Anfragende nicht lesen darf oder nicht verlangt hat, werden übergangen;
der Cursor rückt über sie hinweg. Eine Anfrage sieht höchstens 2000 Ereignisse an.

**Wer was sieht.** Öffentliche Operationen: anonyme Anfragen und öffentliche Leseschlüssel erhalten die Ereignisse
der Inhalte, die sie lesen dürfen. Ein Inhaltsereignis nur, solange der Anfragende den Inhalt jetzt lesen darf; ein
gelöschtes Objekt nach den Richtlinien von `content/read` gegen das, was das Ereignis festhielt; ein Paketereignis
nach Objekt oder Richtlinie seiner Art; `clear` nur, wenn in `events` genannt. Nie Klassen-ID, Sektion, Besitzer,
Zustände, Pfade oder der handelnde Benutzer.

**Standardmäßig aus.** Pro Siteaccess einschalten. Das Journal wird nur geschrieben, solange die GraphQL-API an ist und
jemand zuhört (Subscriptions, ein Webhook oder dieser Bereich). Ist der Bereich nur in einem Front-Siteaccess an,
erreichen die Änderungen der Administration das Journal mit:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=events

[EventsApiSettings]
WriteJournal=enabled
```
