# Cache-Tags und Invalidierung

**Worum es geht.** Jeder Cache zwischen den Inhalten von Exponential und dem Bildschirm eines Lesers, und wie jeder
davon aktuell gehalten wird: der Antwort-Cache des Servers für gespeicherte Abfragen, ETags und `304`, HTTP-Cache-Header,
die Purge-Tags in `X-Exponential-Cache-Tags`, das Leeren eines CDN nach Tags und die Caches des SDK und der
Frontend-Frameworks.

**Wann Sie es brauchen.** Wenn Sie das Caching eines Frontends entwerfen, ein CDN vor die API oder vor Ihre Seiten
stellen oder herausfinden, warum eine Seite alte Inhalte zeigt.

**Kurzes Beispiel**: Jede Antwort einer Abfrage nennt, was sie gezeigt hat.

```bash
EXP=https://www.example.com
curl -s -D - -o /dev/null "$EXP/api/graphql" -H 'Content-Type: application/json' \
  -d '{"query":"{ node(id: 89) { name children(limit: 2) { nodes { name } } } }"}' | grep -i -E 'cache-tags|etag|cache-control'
# Cache-Control: private, no-store
# X-Exponential-Cache-Tags: ez-all c87 ct43 s1 l89 pl2 p2 p89 pl89 c90 ct45 l92 p92 c128 l130 p130
# ETag: W/"2f0229ecf10c2b8f137da5dbf8ac24d4"
```

Wenn das Objekt `90` erneut veröffentlicht wird, trägt sein Ereignis `objectId: 90`, `nodeIds: [92]`,
`parentNodeIds: [89]`; das Leeren von `c90`, `l92`, `pl89` und `l89` verwirft diese Antwort (sie trägt `c90` und
`pl89`).

## Inhalt

1. [Die Caches, von der Datenbank bis zum Bildschirm](#die-caches-von-der-datenbank-bis-zum-bildschirm)
2. [Der Antwort-Cache](#der-antwort-cache)
3. [ETags und 304](#etags-und-304)
4. [Cache-Control und gemeinsam genutzte Caches](#cache-control-und-gemeinsam-genutzte-caches)
5. [Purge-Tags](#purge-tags)
6. [Vom Ereignis zu den zu leerenden Tags](#vom-ereignis-zu-den-zu-leerenden-tags)
7. [Ein CDN leeren](#ein-cdn-leeren)
8. [Die Caches des SDK und der Frameworks](#die-caches-des-sdk-und-der-frameworks)
9. [Strategien nach Projekt](#strategien-nach-projekt)
10. [Sonderfälle](#sonderfälle)
11. [Caches von Hand leeren](#caches-von-hand-leeren)
12. [Einstellungen](#einstellungen)

## Die Caches, von der Datenbank bis zum Bildschirm

| Ebene | Hält | Aktuell gehalten durch | Eingestellt in |
|---|---|---|---|
| Kernel-Caches (Inhalt, View, Template, INI) | gerenderte Views, Objekte, Einstellungen | den Kernel bei jeder Veröffentlichung | `site.ini`, `ezcache.php` |
| **GraphQL-Antwort-Cache** | Antworten gespeicherter Abfragen, je Siteaccess, Rechten, Variablen, Adresse | läuft als Ganzes ab bei jeder Veröffentlichung, Klassenänderung und Änderung gespeicherter Abfragen | `graphql.ini [GraphQLSettings] ResponseCache*` |
| Cache der Anmeldedaten | die Rechte eines kürzlich gesehenen Schlüssels oder Tokens | vergessen, wenn sich ein Schlüssel, eine Rolle oder die Rechte eines Benutzers ändern; `CredentialCacheTtl` | `CredentialCacheTtl` |
| Browser / HTTP-Client | jede Antwort, mit `ETag` erneut geprüft | `If-None-Match` → `304` oder eine neue Antwort | `Cache-Control`, das die API sendet |
| Der Daten-Cache Ihres Frameworks (Next.js, Nuxt, SvelteKit ...) | Antworten, die Sie abgerufen haben | Ihre Webhook-Route leert nach Tags | Ihr Code, mit dem SDK |
| Ein CDN vor Ihren Seiten | Ihr HTML | Ihre Webhook-Route ruft die Purge-by-Tag-API des CDN auf | der Tag-Header, den Sie senden |
| Ein CDN vor der API | Antworten gespeicherter `GET`-Anfragen | kurze TTLs oder eigene Tag-Purges | siehe [Sonderfälle](#sonderfälle) |

Der Kernel sendet nie Purge-Anfragen an einen Proxy oder ein CDN vor ihm. Er sagt Ihnen, **was** sich geändert hat
(Ereignisse) und **was jede Antwort gezeigt hat** (Tags); Ihr Code verbindet beides.

## Der Antwort-Cache

Der Server hält die Antworten **gespeicherter Abfragen** (und nur diese) in `var/cache/graphql/responses/`.

**Was gecacht wird:** eine Antwort auf eine gespeicherte Abfrage (nach `id` oder nach Hash), die eine `query`-Operation
ist, keine Fehler hat und `data` enthält. Eine angemeldete Abfrage, die `currentUser` auswählt, wird nicht gecacht (die
Antwort würde den Benutzer nennen). Ad-hoc-Abfragen werden nie gecacht; sie werden mit `X-GraphQL-Cache: BYPASS`
beantwortet.

**Der Schlüssel** eines Eintrags besteht aus dem Siteaccess, dem Schema-Hash, den Rechten des Benutzers (einem Hash der
Rollen und ihrer Einschränkungen, demselben, den der View-Cache verwendet), der gespeicherten Abfrage, den Variablen,
dem Operationsnamen und der Adresse (Schema und Host). Zwei Benutzer mit denselben Rollen teilen sich Einträge; alle
anonymen Besucher teilen sich einen.

**Die frühe Antwort.** Ganz am Anfang von `index_rest.php`, vor den Einstellungen und der Datenbank, wird ein `GET`
oder ein JSON-`POST`, das eine gespeicherte Abfrage nennt, nachgeschlagen:

- anonym: aus dem Cache beantwortet, wenn es einen Eintrag gibt;
- mit einem Schlüssel oder einem OAuth-Token: beantwortet, wenn der Kernel diese Anmeldedaten innerhalb der letzten
  `CredentialCacheTtl` Sekunden (60) geprüft und sich ihre Rechte gemerkt hat; die Ratenbegrenzung der Anmeldedaten
  wird trotzdem gezählt;
- sonst: Die Anfrage geht weiter an den Kernel, der antwortet und speichert.

`X-GraphQL-Cache` sagt `HIT` (aus dem Cache), `MISS` (jetzt berechnet und gespeichert) oder `BYPASS` (eine
Ad-hoc-Abfrage).

**Ablauf.** Der ganze Cache läuft auf einmal ab (eine Markierung `expired` mit einer Zeit; ältere Einträge werden
ignoriert), wenn:

- Inhalt veröffentlicht, verschoben, verborgen oder entfernt wird (immer dann, wenn der Kernel View-Caches leert);
- eine GraphQL-Mutation etwas geändert hat;
- sich eine Inhaltsklasse ändert;
- gespeicherte Abfragen gespeichert oder entfernt werden;
- `php bin/php/ezcache.php --clear-id=graphql` (auch `--clear-tag=ini` und `--clear-tag=content`) läuft.

Ein Eintrag endet außerdem nach `ResponseCacheTtl` Sekunden (86400), wenn nichts davon eintritt; `0` behält ihn bis zum
Ablauf. Der Cache gilt je Server: Auf mehreren Webservern hat jeder seinen eigenen, und jeder läuft durch seine eigenen
Veröffentlichungen nur dann ab, wenn `var/cache` gemeinsam genutzt wird oder jeder Server ihn leert (siehe
[Betrieb, „Mehrere Server“](betrieb.md#several-servers)).

**Aus:** `ResponseCache=disabled` oder `Debug=enabled`.

**Prüfen Sie ihn** mit zwei Anfragen einer gespeicherten Abfrage:

```bash
curl -s -o /dev/null -D - -G "$EXP/api/graphql" --data-urlencode 'id=articles' | grep -i x-graphql-cache   # MISS
curl -s -o /dev/null -D - -G "$EXP/api/graphql" --data-urlencode 'id=articles' | grep -i x-graphql-cache   # HIT
```

Messen Sie ihn mit `./console exp:graphql:bench --url=$EXP/api/graphql --id=articles`: Gecachte Antworten müssen
innerhalb von 33 ms kommen (Zielwerte 20 ms und 13 ms für den Median und p95).

## ETags und 304

Jede Antwort hat ein `ETag`:

- eine Ad-hoc-Abfrage: ein schwaches Tag `W/"<32 hexadecimal characters of the SHA-1 of the answer without its request id>"`;
- eine gespeicherte Abfrage: ein starkes Tag `"<32 hexadecimal characters of the SHA-1 of the cached body>"`.

Senden Sie es als `If-None-Match` zurück; wäre die Antwort dieselbe, antwortet die API mit `304 Not Modified` ohne
Body. Bei gespeicherten Abfragen kommt die `304` aus der frühen Antwort, bevor der Kernel startet: die günstigste
Anfrage, die es dort gibt.

```bash
ETAG=$(curl -s -D - -o /dev/null -G "$EXP/api/graphql" --data-urlencode 'id=articles' | awk 'tolower($1)=="etag:" {print $2}' | tr -d '\r')
curl -s -o /dev/null -w '%{http_code}\n' -G "$EXP/api/graphql" --data-urlencode 'id=articles' -H "If-None-Match: $ETAG"   # 304
```

```js
let etag = null, cached = null;
async function articles() {
  const url = 'https://www.example.com/api/graphql?id=articles';
  const res = await fetch(url, { headers: etag ? { 'If-None-Match': etag } : {} });
  if (res.status === 304) return cached;
  etag = res.headers.get('ETag');
  cached = await res.json();
  return cached;
}
```

Browser tun das von sich aus bei `GET`-Anfragen, die sie cachen dürfen.

## Cache-Control und gemeinsam genutzte Caches

| Antwort | `Cache-Control` | `Vary` |
|---|---|---|
| Ad-hoc-Abfrage, Mutation, Fehler der Anfrage | `private, no-store` | |
| gespeicherte Abfrage, anonym | `public, max-age=0, must-revalidate` | `Origin, Authorization` |
| gespeicherte Abfrage, angemeldet | `private, no-cache` | `Origin, Authorization` |

- `max-age=0, must-revalidate` erlaubt einem Browser oder einem gemeinsam genutzten Cache, eine anonyme Antwort zu
  behalten, aber jedes Mal neu zu fragen (günstig, mit `If-None-Match`). Die API verspricht nie eine Aktualität, die sie
  nicht halten kann: Sie weiß nicht, wann Ihr CDN leeren würde.
- `Vary: Origin, Authorization` verhindert, dass ein gemeinsam genutzter Cache die CORS-Header eines Origins oder die
  Antwort eines Benutzers einem anderen ausliefert.
- Angemeldete Antworten sind `private`: Cachen Sie sie nie in einem gemeinsam genutzten Cache.

## Purge-Tags

Jede Antwort einer **Abfrage** trägt `X-Exponential-Cache-Tags`: die Purge-Tags von allem, was sie gezeigt hat, durch
Leerzeichen getrennt, `ez-all` zuerst. Es sind die Tags des eigenen HTTP-Caches des Kernels, sodass ein einziges
Purge-Vokabular beiden dient.

| Tag | Hinzugefügt für | Leeren, wenn |
|---|---|---|
| `ez-all` | jede Antwort | sich irgendetwas ändert (ein Leeren des ganzen Caches) |
| `c<object id>` | jeden gezeigten Inhalt | sich dieses Objekt ändert (Veröffentlichen, Aktualisieren, Papierkorb, Löschen, Zustände, Sektion) |
| `ct<class id>` | jeden gezeigten Inhalt | (sich die Klasse ändert; Klassenänderungen lassen den Server-Cache als Ganzes ablaufen) |
| `s<section id>` | jeden gezeigten Inhalt | (Sektionen neu zugewiesen werden) |
| `l<node id>` | jeden Ort, über den ein Inhalt erreicht wurde | sich dieser Ort ändert, verschoben oder verborgen wird |
| `pl<parent node id>` | den Elternknoten jedes gezeigten Inhalts und den Elternknoten jeder Liste (`children`) | ein Kind dieses Elternknotens hinzukommt, wegverschoben, entfernt, verborgen oder geändert wird |
| `p<node id>` | jeden Knoten auf dem Pfad jedes gezeigten Inhalts (`/1/2/89/92/` ergibt `p2 p89 p92`) und den Elternknoten einer Liste, die tiefer als seine Kinder reicht (`depth > 1`) | sich irgendetwas unterhalb dieses Knotens ändert |
| `dq` | jede `search`-Antwort (und die dynamischen Abfragen des Kernels) | sich irgendein Inhalt ändert |

Regeln:

- Höchstens 500 Tags je Antwort (`MAX_CACHE_TAGS`); eine Antwort, die mehr nennen würde, nennt nur `ez-all`. Eine
  Antwort, deren Inhalt seine Tags nicht nennen konnte, nennt ebenfalls nur `ez-all`.
- Mutationen und Fehler der Anfrage nennen keine Tags.
- `CacheTags=disabled` sendet keine.
- Wenn `httpcache.ini [HttpCacheSettings] TagHeader` einen Header nennt (`xkey`, `Surrogate-Key`, `Cache-Tag`), geht
  derselbe Wert auch dorthin, für einen leerenden Proxy vor der API.
- Um den Header in einem Browser auf einem anderen Origin zu lesen, tragen Sie ihn in
  `rest.ini [CorsSettings] ExposedHeaders[]` ein
  ([CORS](cors-ratenlimits-und-request-shield.md#exposing-the-headers-a-client-needs)).

Mit dem SDK: `result.cacheTags` (geparst), `parseCacheTags(header)` und `CACHE_TAG_HEADER`.

## Vom Ereignis zu den zu leerenden Tags

Ein [Webhook- oder Subscription-Ereignis](ereignisse-und-webhooks.md) trägt die Ids dessen, was sich geändert hat. Die
zu leerenden Tags:

| Ereignis | Tags |
|---|---|
| `publish`, `update` | `c<objectId>`, `l<n>` für alle `nodeIds`, `pl<p>` und `l<p>` für alle `parentNodeIds` und `dq` |
| `trash`, `delete` | dieselben (der Inhalt verlässt die Listen seiner Elternknoten) |
| `move` | `c<objectId>`, `l<n>`, `pl` und `l` von `oldParentNodeId` und `newParentNodeId` und `dq` |
| `hide`, `reveal` | `c<objectId>`, `l<n>`, `pl` und `l` der Elternknoten und `dq` |
| `mutation` | wie das Ereignis, das sie ausgelöst hat (eine Mutation schreibt auch ihr eigenes `publish`-, `move`- ... Ereignis) |
| `clear` | `ez-all` |
| ein Paketereignis | was Ihr Code darüber weiß, was es betrifft |

`tagsForEvent(event)` des SDK liefert genau `c`, `l` und `pl` und `l` der Elternknoten (und `ez-all` für `clear`).
Zwei Dinge liefert es nicht; fügen Sie sie hinzu, wenn Ihre Seiten sie brauchen:

1. **`dq`** für Suchantworten: Fügen Sie es bei jedem Inhaltsereignis hinzu, wenn Sie Suchergebnisse cachen.
2. **`p<ancestor>`** für Listen, die tiefer als die Kinder reichen (`children(depth: 4)`, `Tag.content`): Das Ereignis
   hat keinen Pfad. Lesen Sie entweder den Pfad des Inhalts im Empfänger, halten Sie solche Listen auf einer kurzen TTL,
   oder lassen Sie einen Webhook mit `Payload=query` den Pfad liefern (siehe das Rezept
   [Webhooks mit einer Abfrage als Payload](rezepte.md#20-a-search-index-from-webhooks-with-a-query-payload)).

```ts
import { tagsForEvent, type ContentEvent } from '@exponentialcms/client';

async function tagsToPurge(event: ContentEvent): Promise<string[]> {
  const tags = new Set(tagsForEvent(event));
  if (event.event !== 'clear') tags.add('dq');
  // die Vorfahren, für Teilbaumlisten: fragen, wo der Inhalt jetzt ist (nach einem delete ist er weg; seine Elternknoten genügen)
  if (event.objectId && event.event !== 'delete' && event.event !== 'trash') {
    const { content } = await serverClient.request<{ content: { locations: { pathString: string }[] } | null }>(
      'query($id: Int!) { content(id: $id) { locations { pathString } } }', { id: event.objectId });
    for (const location of content?.locations ?? []) {
      for (const id of location.pathString.split('/').filter(Boolean)) if (Number(id) > 1) tags.add(`p${id}`);
    }
  }
  for (const parent of event.parentNodeIds ?? []) tags.add(`p${parent}`);
  return [...tags];
}
```

## Ein CDN leeren

Zwei Orte für ein CDN, mit unterschiedlichem Leeren.

### Ein CDN vor Ihren Seiten (empfohlen)

Ihr Frontend rendert Seiten aus API-Antworten. Senden Sie jede Seite mit der Vereinigung der Tags aller Antworten, die
sie verwendet hat, im Tag-Header des CDN, und leeren Sie aus Ihrem Webhook-Empfänger nach Tags.

| CDN | Header | Trennzeichen | Grenzen (SDK) |
|---|---|---|---|
| Cloudflare | `Cache-Tag` | `,` | etwa 16 KB je Header |
| Fastly | `Surrogate-Key` | Leerzeichen | etwa 16 KB |
| Netlify | `Netlify-Cache-Tag` | `,` | |
| Akamai | `Edge-Cache-Tag` | `,` | 128 Zeichen je Tag |
| Varnish (xkey) | `xkey` | Leerzeichen | |

```ts
import { cdnCacheTagHeaders, CacheTagOverflowError } from '@exponentialcms/client';

const page = await client.execute(PageQuery, { alias });
const nav = await client.execute(MenuQuery);
let headers: Record<string, string>;
try {
  headers = cdnCacheTagHeaders([...page.cacheTags, ...nav.cacheTags], 'cloudflare', 'site1-');   // { 'Cache-Tag': 'site1-ez-all,site1-c87,...' }
} catch (e) {
  if (!(e instanceof CacheTagOverflowError)) throw e;
  headers = { 'Cache-Control': 'public, max-age=60' };   // zu viele Tags: stattdessen eine kurze TTL
}
```

Verwenden Sie ein **Präfix** je Site oder Umgebung (`site1-`), wenn sich mehrere eine CDN-Zone teilen, sodass ein
Leeren von `c90` auf Staging nie die Produktion leert. Das SDK kürzt nie Tags; bei einem Überlauf wirft es
`CacheTagOverflowError`, und `applyCacheTags()` verwirft die Tags und setzt `no-store` (oder den Wert, den Sie angeben).

Der Purge-Aufruf selbst, aus dem Webhook-Empfänger (Cloudflare als Beispiel):

```ts
async function purgeCloudflare(tags: string[]) {
  for (let i = 0; i < tags.length; i += 30) {                   // Cloudflare nimmt bis zu 30 Tags je Aufruf
    const res = await fetch(`https://api.cloudflare.com/client/v4/zones/${process.env.CF_ZONE}/purge_cache`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${process.env.CF_TOKEN}`, 'Content-Type': 'application/json' },
      body: JSON.stringify({ tags: tags.slice(i, i + 30).map((t) => `site1-${t}`) }),
    });
    if (!res.ok) throw new Error(`purge failed: ${res.status}`);
  }
}
```

Prüfen Sie die aktuelle API und die Grenzen Ihres CDN; sie ändern sich öfter als diese Seite.

### Ein CDN vor der API

Nur für **anonyme gespeicherte Abfragen per `GET`** möglich. Die API sendet `public, max-age=0, must-revalidate`, also
prüft ein CDN bei jeder Anfrage erneut (günstig: eine `304` aus der frühen Antwort). Damit das CDN ausliefert, ohne zu
fragen, überschreiben Sie die TTL am CDN (einige Sekunden bis eine Minute) und nehmen diese Veraltung in Kauf, oder Sie
leeren nach Tags: Mit gesetztem `TagHeader` in `httpcache.ini` tragen die Antworten den Tag-Header des CDN, und Ihr
Webhook-Empfänger leert dieselben Tags am CDN.

Cachen Sie nie `POST`-Anfragen, angemeldete Antworten (`private`) oder `/api/graphql/subscribe` an einem CDN. Behalten
Sie `Vary: Origin, Authorization` bei.

## Die Caches des SDK und der Frameworks

Der Client selbst hält keinen Cache: Jedes `request()`/`execute()` geht an den Server. Er gibt Ihnen, was ein Cache
braucht:

| Feld von `ClientResult` | Verwendung |
|---|---|
| `cacheTags` | Ihren Cache-Eintrag taggen |
| `cacheState` | `HIT`, `MISS` oder `BYPASS` des Antwort-Caches des Servers |
| `schemaHash` | alles verwerfen, wenn er sich ändert |
| `requestId` | Logs |
| `rateLimit` | `{ limit, remaining, resetSeconds }` |

Die Framework-Pakete verbinden die Tags mit dem Cache des Frameworks:

| Paket | Cache | Leeren |
|---|---|---|
| [@exponentialcms/next](https://github.com/se7enxweb/exponentialcms-next) | der Daten-Cache von Next.js (`fetch`-Tags, `unstable_cache`) | eine Webhook-Route, die `revalidateTag()` aufruft |
| [@exponentialcms/nuxt](https://github.com/se7enxweb/exponentialcms-nuxt) | der Nitro-Cache mit einem Tag-Index | der Webhook-Handler |
| [@exponentialcms/sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit) | die Purge-Tags der Seite in Load-Funktionen | die Webhook-Route |
| [@exponentialcms/astro](https://github.com/se7enxweb/exponentialcms-astro) | gecachte Seiten | der Webhook-Endpunkt |
| [@exponentialcms/edge](https://github.com/se7enxweb/exponentialcms-edge) | Antworten im Edge-Cache | der Webhook-Fetch-Handler |
| [@exponentialcms/node](https://github.com/se7enxweb/exponentialcms-node) | CDN-Tag-Header für Express, Fastify, Hono | die Webhook-Route |

Ein minimaler eigener Cache mit Tag-Index (für jede Laufzeitumgebung):

```ts
const entries = new Map<string, { value: unknown; tags: string[] }>();
const byTag = new Map<string, Set<string>>();

export async function cachedQuery<T>(key: string, run: () => Promise<{ data: T; cacheTags: string[] }>): Promise<T> {
  const hit = entries.get(key);
  if (hit) return hit.value as T;
  const { data, cacheTags } = await run();
  entries.set(key, { value: data, tags: cacheTags });
  for (const tag of cacheTags) (byTag.get(tag) ?? byTag.set(tag, new Set()).get(tag)!).add(key);
  return data;
}

export function purge(tags: string[]) {
  for (const tag of tags) {
    for (const key of byTag.get(tag) ?? []) entries.delete(key);
    byTag.delete(tag);
  }
}
// cachedQuery('page:recipes', () => client.execute(Page, { alias: 'recipes' }))
```

## Strategien nach Projekt

| Projekt | Strategie |
|---|---|
| Kleine Site, SSR | kein eigener Cache; gespeicherte Abfragen; der Antwort-Cache des Servers erledigt die Arbeit |
| Stark besuchte Site, SSR oder ISR | Framework-Cache, getaggt mit `cacheTags`, ein Webhook-Empfänger, der `tagsToPurge(event)` leert, ein CDN vor den Seiten mit denselben Tags |
| Statische Site | Neuaufbau bei einem Webhook, gedrosselt (höchstens ein Build pro Minute); Tags nicht nötig |
| SPA | anonymes gespeichertes `GET` + `ETag`; der Browser prüft erneut |
| App | ein eigener Speicher, aufgefrischt beim Fortsetzen und bei Push-Nachrichten, die Ihr Server aus Webhooks sendet |
| Suchseiten | mit `dq` cachen und bei jedem Inhaltsereignis leeren, oder gar nicht cachen |

## Sonderfälle

- **Zeitgesteuertes Veröffentlichen und Ablauf.** Inhalt, den ein Cronjob veröffentlicht (ein künftiges
  Veröffentlichungsdatum, ein Workflow, der weiterläuft), schreibt seine Ereignisse, wenn der Cronjob läuft; das Leeren
  folgt dann. Inhalt, der über ein Datumsfeld ohne Veröffentlichung „abläuft“, schreibt kein Ereignis: Cachen Sie solche
  Seiten mit einer TTL.
- **Sichtbarkeit nach Datum oder Zustand in Templates.** Wenn Ihre Abfrage zur Lesezeit nach einem Datum filtert (in
  Ihrem Code), ändert sich die Antwort nicht, wenn Zeit vergeht: TTL.
- **Rollenänderungen.** Eine geänderte Rolle ändert, welche Antworten ein Benutzer bekommt; der Antwort-Cache des
  Servers ist nach Rechten geschlüsselt, also ist er sofort richtig. Ihre eigenen Caches angemeldeter Antworten sind es
  nicht: Schlüsseln Sie sie nach Benutzer, oder cachen Sie sie nicht.
- **Mehrere Server.** Der Antwort-Cache, die Ratenzähler und der Cache der Anmeldedaten gelten je Server, solange
  `var/cache` nicht gemeinsam genutzt wird. Eine Veröffentlichung auf Server A lässt den Cache von A ablaufen; der Cache
  von Server B folgt, wenn er seine eigenen View-Caches leert (Cluster-Setups tun das), oder nach `ResponseCacheTtl`.
- **Verschobener Inhalt.** Ein Verschieben ändert URLs: Leeren Sie beide Elternknoten (`move`-Ereignisse nennen sie)
  und jede Seite, die auf die alte URL verlinkt hat (`c<objectId>` deckt Antworten ab, die das Objekt gezeigt haben).
- **Übersetzungen.** Eine neue Übersetzung ist ein `update`- (oder `publish`-)Ereignis mit `language` und `languages`;
  die Tags sind dieselben.
- **Layouts.** Das Ändern eines Layouts im Layout-Editor schreibt kein Inhaltsereignis. Antworten von `layout` tragen
  die Tags ihrer Elemente, nicht die des Layouts: Geben Sie Seiten mit Layouts eine TTL, oder leeren Sie `ez-all` aus
  dem Arbeitsablauf des Editors.
- **Bildaliase.** Ein bei Bedarf erzeugter Alias ist eine neue Datei, keine Inhaltsänderung; seine URL ist stabil,
  sobald er erzeugt ist.
- **Über 500 Tags.** Die Antwort nennt nur `ez-all`; jedes Ereignis leert sie dann. Teilen Sie sehr große Abfragen auf.

## Caches von Hand leeren

```bash
php bin/php/ezcache.php --clear-id=graphql --allow-root-user        # der GraphQL-Antwort-Cache (lässt ihn ablaufen)
php bin/php/ezcache.php --clear-tag=content --allow-root-user       # Inhalts-Caches, der GraphQL-Cache mit ihnen
```

Setup > GraphQL zeigt den Antwort-Cache (Einträge, Größe, letzter Ablauf) und leert ihn (`graphql/administrate`). Das
Leeren der Inhalts-Caches als Ganzes schreibt ein `clear`-Ereignis (mit `data.scope` `content` oder `graphql`) an
Empfänger, die danach fragen; leeren Sie dann `ez-all`.

## Einstellungen

| `graphql.ini [GraphQLSettings]` | Standard | Bedeutung |
|---|---|---|
| `ResponseCache` | `enabled` | Antworten gespeicherter Abfragen cachen |
| `ResponseCacheTtl` | `86400` | Sekunden, die eine Antwort höchstens behalten wird; 0 bis zum Ablauf |
| `CredentialCacheTtl` | `60` | Sekunden, die die Rechte eines Schlüssels oder Tokens für frühe Antworten gemerkt werden; bei 0 gehen angemeldete Anfragen immer durch den Kernel |
| `CacheTags` | `enabled` | `X-Exponential-Cache-Tags` senden |
| `PersistedQueries` | `enabled` | |
| `httpcache.ini [HttpCacheSettings] TagHeader` | `disabled` | die Tags auch in `xkey`, `Surrogate-Key` oder `Cache-Tag` senden |

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md) ·
  [Betrieb](betrieb.md) · [Rezepte](rezepte.md)
- [Der rollenbewusste HTTP-Cache](../bc/6.0/httpcache.md) (der eigene Seiten-Cache des Kernels und seine Tags)
