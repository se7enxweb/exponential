# Suche

**Worum es geht.** Der Bereich `search` ([Funktionsbereiche](funktionsbereiche.md)) gibt Frontends, was eine
Suchseite und ein Suchfeld brauchen, über den API-Vertrag, mit der Suchmaschine des Siteaccess (der eigenen des
Kernels oder Solr über ezfind): Treffer mit hervorgehobenen Namen und Textausschnitten, Filter, Sortierungen, Facetten,
Vorschläge beim Tippen und für Redakteure die Begriffe, nach denen gesucht wird.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `search.query` | `GET /api/content/v1/search/query` | `searchQuery` | alle (Treffer nach Leserechten) | Treffer, Gesamtzahl, Facetten (`class`, `section`) |
| `search.page` | `GET /api/content/v1/search/page?path=` | `searchPage` | alle (Treffer nach Leserechten) | die Suchseite der Site, wie ihr Template sie sieht: Filterleiste, aktive Filter, Treffer, Seitenleiste |
| `search.suggest` | `GET /api/content/v1/search/suggest?q=` | `searchSuggest` | alle | Titel von Inhalten, dann Begriffe, nach denen andere gesucht haben |
| `search.top` | `GET /api/content/v1/search/top` | `searchTop` | `search/stats`, nie öffentlich | die häufigsten Suchbegriffe; `zeroHits=true`: die ohne Treffer |
| `search.spell` | `GET /api/content/v1/search/spell?q=` | `searchSpell` | alle | der Text, wie die Rechtschreibprüfung der Suchmaschine ihn korrigiert (ezfind); mit der Suchmaschine des Kernels ohne Wirkung |
| `search.similar` | `GET /api/content/v1/search/similar?nodeId=` | `searchSimilar` | alle (Quelle und Treffer nach Leserechten) | Inhalte ähnlich einem Knoten |

Das eigene `GET /api/content/v1/search` der Content-API (typisierte Inhalte) bleibt, wie es ist; `search.query`
liefert Treffer für eine Ergebnisliste.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=search
```

## search.query

| Parameter | Was |
|---|---|
| `q` | der Text (bis 500 Zeichen); es gilt die Syntax der Suchmaschine (`"Phrase"`, `Wort*`, wo Platzhalter an sind) |
| `classes` | Klassen-Identifier, kommagetrennt (`classes=article,blog_post`); Standard: jede Klasse, die der Vertrag dem Anfragenden zeigt |
| `subtree`, `sections` | Knoten-IDs, Sektions-IDs, kommagetrennt |
| `publishedAfter`, `publishedBefore` | ISO-8601-Datum oder -Zeit; 400 `bad_request` für alles andere |
| `language` | `ger-DE` ... |
| `sort` | `relevance` (Standard; mit der Suchmaschine des Kernels: Treffer im Titel, dann der genaue Wortlaut, dann der Rest nach Datum), `published`, `modified` (neueste zuerst), `name` (A bis Z) |
| `facets` | `class`, `section`, kommagetrennt |
| `limit`, `offset` | 1 bis 100 (Standard 10); 0 bis 10000 |

```bash
curl -s 'https://www.example.com/api/content/v1/search/query?q=fit&limit=1&facets=class,section'
```

```graphql
{ searchQuery(q: "fit", limit: 10, sort: published, facets: [class]) {
    total hits { name highlight snippet urlAlias } facets { field values { value name count } } } }
```

- `highlight` und `snippet` sind **HTML**: der Text ist maskiert, nur `<mark>` kommt hinzu, sie können also als HTML
  eingefügt werden. `snippet` ist ein Ausschnitt von bis zu 200 Zeichen des ersten Textfelds (String, Text, Rich Text),
  das ein gesuchtes Wort enthält, oder null.
- **Facetten.** Mit ezfind zählt die Suchmaschine alle Treffer. Die Suchmaschine des Kernels hat keine Facetten: der
  Bereich zählt die ersten `rest.ini [SearchApiSettings] FacetScanLimit` Treffer (200) und meldet
  `facetsExact: false`, wenn es mehr gab.
- **Ein leeres `q`** listet, was die Filter erlauben, wo die Suchmaschine leere Suchen erlaubt (ezfind); die
  Suchmaschine des Kernels liefert dann keine Treffer.
- Die erste Seite einer Suche mit Text wird in die Suchstatistik geschrieben, wenn `site.ini [SearchSettings]
  LogSearchStats=enabled`, wie es die Suchseite tut.

## search.page

Die Suchseite der Site (`content/search`, das Template `content/front_search_page.tpl`) als Daten, damit ein Front
End dieselbe Seite zeichnet: dieselbe Suchmaschine, Sortierung, Seitengröße, derselbe Teilbaum
(`[SiteAccessSettings] PathPrefix`) und dieselben Filter wie die PHP-Seite, aus demselben Code
(`fetch( 'content', 'filtered_search' )`).

| Parameter | Was |
|---|---|
| `path` | die View-Parameter der Adresse nach `content/search`: `/(text)/ostern/(class)/2,16/(sort)/name_asc/(offset)/10`; leer: die leere Suchseite |

Die Antwort: `requested` (false: die leere Seite), `engine`, `text`, `textShortened`, `failed`, `total`, `offset`,
`limit` (Treffer je Seite), `sort` (die geltende Sortierung: als Standard `relevance`; `modified_desc` mit der Suchmaschine
des Kernels und `site.ini [SearchSettings] DefaultSortOrder=date`) und `sorts` (die angebotenen), `hasFilters`, `query` (die Suche als View-Parameter ohne Seite:
das Suffix der Seitenleiste), `chips` (jeder aktive Filter mit der `query` der Suche ohne ihn), `spellcheck`
("Meinten Sie", ezfind), `subtrees` (Knoten-IDs, auf die die Anfrage die Suche begrenzt), `classGroups` (der
Inhaltstyp-Filter, wie die Seite ihn anbietet: nicht in `[SiteSearchSuggestSettings] ExcludeClasses`, in
`IncludeClasses`, wenn gesetzt, mit Treffern oder gewählt, wo die Suchmaschine zählt; `count` ist mit der
Suchmaschine des Kernels null) und `hits` (`nodeId`, `contentId`, `name`, `classIdentifier`, `className`,
`urlAlias`, `published` und `exposed`: die Inhalts-API liefert die Klasse, ihre Felder sind dort lesbar).

Die Formulare der Seite senden wie bisher an `content/search`; der Kernel antwortet mit einem 303 auf die
View-Parameter.

## search.suggest

Zuerst Inhalte (`kind: content`, Knoten und URL-Alias; mit `site.ini [SearchSettings] EnableWildcard=true` wird das
letzte Wort ergänzt, "fitn" findet also "fitness"), dann Begriffe aus der Suchstatistik, die so beginnen wie der Text
und etwas gefunden haben (`kind: phrase`), ohne einen Titel zu wiederholen. Mindestens 2 Zeichen für Inhalte.

## search.top

`{"items":[{"phrase":"zzqqxx","count":1,"averageHits":0}]}`: wonach gesucht und nichts gefunden wird, ist der Inhalt,
den man als Nächstes schreiben sollte. Braucht die neue Richtlinien-Funktion `search/stats` (ein Administrator hat sie
über `search/*`).

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage (anonym, öffentlicher Leseschlüssel) |
|---|---|---|
| `search.page` | öffentlich; die Treffer sind, was die Suchseite der Site listet (`content/read`), auch von Klassen, die der Vertrag nicht zeigt (`exposed: false`: nur Name, Adresse und Daten) | ja |
| `search.query`, `search.suggest` | öffentlich; jeder Treffer nach `content/read` (die Suchmaschine wendet die Rechte an), nur Klassen, die der Vertrag dem Anfragenden zeigt | ja, nie interne Klassen (Benutzer, Benutzergruppe ...) |
| `search.top` | `search/stats` | nie (intern) |
| `search.spell`, `search.similar` | öffentlich; `search.similar` liest den Knoten mit `content/read`, nimmt Wörter nur aus Feldern, die die Anfrage bekommen darf, und findet Treffer nach `content/read` | ja |
| `search.saved.*` samt `alert.get`, `alert.set` | angemeldet, nur die eigenen gespeicherten Suchen | nie |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Datum, das keines ist |
| 422 | `invalid` | ein Parameter außerhalb seines Schemas (mit `errors[]`) |
| 422 | `refused` | `search.saved.create` hat die gespeicherte Suche abgelehnt |
| 401 / 403 | `unauthorized` / `forbidden` | `search.top` ohne `search/stats` |
| 404 | `not_found` | der Bereich ist aus |
| 404 | `not_found` | `search.similar`: ein Knoten, den es nicht gibt oder den der Anfragende nicht lesen darf; eine gespeicherte Suche, die nicht die eigene ist |
| 409 | `alert_limit` | `search.saved.alert.set`, wenn schon `AlertsPerUser` Benachrichtigungen eingeschaltet sind |

## Cache

Antworten von `search.query` tragen den Cache-Tag `exp-search`; anonyme Antworten sind für
`[ContentApiSettings] AnonymousMaxAge` Sekunden cachebar.

## Gespeicherte Suchen

Angemeldete Benutzer speichern Suchen (Text, Sektion, Teilbaum) unter einem Namen. Es sind die Lesezeichen von
`content/search`, die auch die Administration führt (Lesezeichen-Art `search`); eine in einem gespeicherte Suche
steht im anderen.

| Operation | REST | Was |
|---|---|---|
| `search.saved.list` | `GET /api/content/v1/search/saved` | die eigenen gespeicherten Suchen: `id`, `name`, `q`, `sectionId`, `subtreeId`, `folderId` |
| `search.saved.create` | `POST /api/content/v1/search/saved` | `q` (Pflicht), `name`, `sectionId`, `subtreeId`, `folderId`; dieselbe Suche erneut behält einen Eintrag mit dem neuen Namen |
| `search.saved.delete` | `DELETE /api/content/v1/search/saved/{id}` | entfernt eine |
| `search.saved.run` | `GET /api/content/v1/search/saved/{id}/run?limit=&offset=` | die Treffer, wie `search.query` sie liefert |

Nur angemeldete Benutzer, nur die eigenen Suchen (die eines anderen ergibt 404).

### Benachrichtigungen

Sind Benachrichtigungen eingeschaltet, lässt sich ein Benutzer melden, wenn eine gespeicherte Suche Neues findet. Der
Cronjob `searchalerts.php` (Teil des seltenen Cron-Laufs, `php runcronjobs.php infrequent`; einzeln: `php runcronjobs.php searchalerts`) führt jede
fällige Suche **als ihr Benutzer** aus, mit dessen Leserechten und den Klassen, die der Vertrag ihm zeigt, und fragt
nur nach Treffern, die nach der letzten Meldung veröffentlicht wurden. Neue Treffer werden eine Benutzer-Benachrichtigung
vom Typ `search.saved_matched` (die Glocke, `notifications.list` und die Kanäle, die `usernotification.ini` dem Typ
gibt) und das Ereignis `search.saved.matched` nur für diesen Benutzer. Die Meldung enthält die Kennung der Suche, die
Anzahl und bis zu zehn Knoten-Kennungen, nie Text; ihr Titel liest den Namen der Suche beim Anzeigen aus dem eigenen
Lesezeichen des Benutzers.

| Operation | REST | Was |
|---|---|---|
| `search.saved.alert.get` | `GET /api/content/v1/search/saved/{id}/alert` | `enabled`, `since` (danach veröffentlichte Treffer sind neu), `lastChecked`, `lastNotified` |
| `search.saved.alert.set` | `PUT /api/content/v1/search/saved/{id}/alert` | `{"enabled": true}` schaltet ein (neue Treffer ab jetzt), `false` aus; 409 `alert_limit` bei `AlertsPerUser` eingeschalteten |

```ini
# settings/override/rest.ini.append.php (oder eine Siteaccess)
[SearchApiSettings]
SavedSearchAlerts=enabled
# Sekunden zwischen zwei Läufen einer Suche (60 bis 604800)
AlertInterval=3600
# höchstens so viele eingeschaltete Benachrichtigungen je Benutzer (1 bis 100)
AlertsPerUser=10
# höchstens so viele Meldungen je Benutzer in 24 Stunden (1 bis 100); Treffer darüber kommen in einem späteren Lauf
AlertNotificationsPerDay=5
```

Standardmäßig aus: mit `SavedSearchAlerts=disabled` werden die beiden Operationen nicht angeboten und der Cronjob tut
nichts. Wer eine gespeicherte Suche entfernt, entfernt ihre Benachrichtigung; der Cronjob vergisst die Benachrichtigungen
entfernter oder deaktivierter Konten. „Neu“ heißt nach der letzten Meldung veröffentlicht: Inhalte, die mit einem
früheren Datum veröffentlicht werden (ein Import), werden nicht gemeldet. `search.saved.matched` ist ein
Empfänger-Ereignis: der Ereignis-Feed und der Live-Stream geben es seinem Benutzer, ein Webhook nie.

## search.spell

Die eigene Rechtschreibprüfung der Suchmaschine. Mit ezfind (Solr) ist die Antwort deren Korrektur (`SpellCheck`,
ezfind.ini `[SpellCheck]`); `suggestion` ist `null`, wenn der Text stimmt. Die eingebaute Suchmaschine des Kernels hat
keine Rechtschreibprüfung: dort ist die Operation dokumentiert ohne Wirkung und antwortet `"supported": false,
"suggestion": null`, sodass ein Frontend sie überall aufrufen und „Meinten Sie“ nur dort zeigen kann, wo es eines gibt.

```bash
curl -s 'https://www.example.com/api/content/v1/search/spell?q=helthy'
# {"query":"helthy","engine":"kernel","supported":false,"suggestion":null}
```

## search.similar

Mehr davon, über die Suche, die die Site schon hat: die aussagekräftigen Wörter eines Knotens (der Name zählt dreifach,
dann die Textfelder, die die Anfrage bekommen darf, dieselben Feldregeln wie überall in der API) werden danach gewichtet,
wie selten sie in der Wortliste der Kernel-Suchmaschine sind; die schwersten `[SearchApiSettings] SimilarTerms`
(Standard 5) werden einzeln mit den Leserechten des Anfragenden gesucht, und ein Treffer zählt das Gewicht jedes
Wortes, das ihn fand. Der Knoten selbst ist nie ein Treffer.

| Parameter | Was |
|---|---|
| `nodeId` | der Knoten (Pflicht); 404 `not_found`, wenn es ihn nicht gibt oder der Anfragende ihn nicht lesen darf |
| `classes` | Klassen-Kennungen; Standard: alle Klassen, die der Vertrag dem Anfragenden zeigt |
| `sameClass` | `true`: nur Inhalte der Klasse des Knotens |
| `limit` | 1 bis 20 (Standard 5) |

```graphql
{ searchSimilar(nodeId: 82, limit: 3) { terms hits { nodeId name urlAlias snippet } } }
```

```ts
import { searchSimilar } from '@exponentialcms/api/search';
const { terms, hits } = await searchSimilar(client, { nodeId: 82, limit: 3 });
```

## Als Nächstes in diesem Bereich

Semantische und hybride Suche (mit den Embeddings des Intelligence-Bereichs) folgen in einer späteren Änderung.

## Tests

`tests/tests/kernel/classes/api/expApiSearchOperationsTest.php`: Deskriptoren, wer welche Operation sieht, die
Parameter der Suchmaschine (Sortierung für Kernel und Solr), Hervorhebungen, die HTML maskieren, Textausschnitte,
Facetten-Zählung, Vorschläge. `expApiSearchMoreTest.php`: Rechtschreibung (die der Suchmaschine oder ohne Wirkung),
die Wörter ähnlicher Inhalte und ihre Gewichte, Einstellungen, Datensätze, Abstand und Tageslimit der
Benachrichtigungen, was ein Lauf meldet, Benachrichtigungen nur eingeschaltet, das Empfänger-Ereignis.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
