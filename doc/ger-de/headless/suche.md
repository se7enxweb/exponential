# Suche

**Worum es geht.** Der Bereich `search` ([Funktionsbereiche](funktionsbereiche.md)) gibt Frontends, was eine
Suchseite und ein Suchfeld brauchen, über den API-Vertrag, mit der Suchmaschine des Siteaccess (der eigenen des
Kernels oder Solr über ezfind): Treffer mit hervorgehobenen Namen und Textausschnitten, Filter, Sortierungen, Facetten,
Vorschläge beim Tippen und für Redakteure die Begriffe, nach denen gesucht wird.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `search.query` | `GET /api/content/v1/search/query` | `searchQuery` | alle (Treffer nach Leserechten) | Treffer, Gesamtzahl, Facetten (`class`, `section`) |
| `search.suggest` | `GET /api/content/v1/search/suggest?q=` | `searchSuggest` | alle | Titel von Inhalten, dann Begriffe, nach denen andere gesucht haben |
| `search.top` | `GET /api/content/v1/search/top` | `searchTop` | `search/stats`, nie öffentlich | die häufigsten Suchbegriffe; `zeroHits=true`: die ohne Treffer |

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
| `sort` | `relevance` (Standard), `published`, `modified` (neueste zuerst), `name` (A bis Z) |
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
| `search.query`, `search.suggest` | öffentlich; jeder Treffer nach `content/read` (die Suchmaschine wendet die Rechte an), nur Klassen, die der Vertrag dem Anfragenden zeigt | ja, nie interne Klassen (Benutzer, Benutzergruppe ...) |
| `search.top` | `search/stats` | nie (intern) |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Datum, das keines ist; ein Parameter außerhalb seines Schemas (mit `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | `search.top` ohne `search/stats` |
| 404 | `not_found` | der Bereich ist aus |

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

## Als Nächstes in diesem Bereich

Rechtschreibvorschläge, ähnliche Inhalte, Benachrichtigung zu gespeicherten Suchen sowie semantische und hybride Suche
(mit den Embeddings des Intelligence-Bereichs) folgen in späteren Änderungen.

## Tests

`tests/tests/kernel/classes/api/expApiSearchOperationsTest.php`: Deskriptoren, wer welche Operation sieht, die
Parameter der Suchmaschine (Sortierung für Kernel und Solr), Hervorhebungen, die HTML maskieren, Textausschnitte,
Facetten-Zählung, Vorschläge.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
