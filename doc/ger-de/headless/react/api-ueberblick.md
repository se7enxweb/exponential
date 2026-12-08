# Die Inhalts-API, die der SSR-Dienst nutzt

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der SSR-Dienst von `react_media` (Erweiterung `sevenx_themes_react` 0.0.1.5) liest alles, was er darstellt, aus dem
API-Vertrag von Exponential: aus der GraphQL-API unter `/api/graphql` und, für einige Seiten, aus dem
Sitzungsendpunkt des Siteaccess. Diese Seite listet jede Anfrage, die er sendet, welche Seite sie braucht und welche
Kernel-Funktion sie beantwortet. So wissen Sie, was eingeschaltet sein muss und wo Sie nachsehen, wenn eine Seite
stattdessen von PHP kommt.

## Der Client

`makeClient()` in `ssr/src/data.ts` baut einen einzigen `@exponentialcms/client` für den ganzen Prozess:

```ts
createClient({ url: config.apiUrl, siteaccess: config.siteaccess, timeoutMs: config.timeoutMs, retry: { attempts: 1 },
  ...(config.apiKey ? { auth: apiKey(config.apiKey) } : {}), fetch: signedFetch(fetch ?? ((i, n) => globalThis.fetch(i, n))) });
```

- `url` ist `EXP_SSR_API_URL` (Vorgabe: der Ursprung der Site); `siteaccess` geht bei jeder Anfrage als `X-Siteaccess` mit.
- `timeoutMs` ist `EXP_SSR_API_TIMEOUT_MS` (4000 ms); ein Versuch, keine Wiederholung. Eine langsame API schickt die
  Seite also an PHP.
- `signedFetch()` fügt die Eigenanfrage-Signatur `X-Exp-Self` des Request Shields hinzu, wenn dessen Schlüsseldatei
  vorhanden ist.
- Ist der API-Antwortcache eingeschaltet, steht `cachingFetch()` aus `ssr/src/apicache.ts` davor
  ([API-Antwortcache](api-antwortcache.md)).

## Jede Anfrage, nach Seite

| Anfrage | Operationsname / Feld | Gesendet für | Kernel-Funktion |
|---|---|---|---|
| Die Seitenabfrage | `ReactMediaPage`: `node(urlAlias:)` mit einem Inline-Fragment je Klasse, dazu der Rahmen (`siteInfo`, `footerLinks`, die Menüknoten) | jede Inhaltsseite | GraphQL-Inhalts-API |
| Das Layout | `ExponentialLayout` von `fetchLayout()` (`@exponentialcms/layouts`), je Block um `totalCount` ergänzt | jede Inhaltsseite, parallel zur Seitenabfrage | GraphQL-Layouts-Erweiterung, dynamische Sammlungen (PR 466), `LayoutBlock.totalCount` |
| Die Themen | eine unbenannte Abfrage der `ng_topic`-Kinder von `homeNodeId` | jede Seite außer der Startseite | GraphQL-Inhalts-API |
| Seitenergänzungen | `ReactMediaPageExtras`: `teaser_intro`, `sponsored_content_disclosure` | Inhaltsseiten | GraphQL-Inhalts-API (mit kleinerer Ersatzfrage) |
| Kinder einer Kategorie | `ReactMediaChildren` (12 je Seite, neueste zuerst) | `ng_category` mit `show_children` | GraphQL-Inhalts-API |
| Galeriebilder | `ReactMediaGallery` (50 Bild-Kinder nach Priorität) | `ng_gallery` | GraphQL-Inhalts-API |
| Felder des Kontaktformulars | `ReactMediaContactForm`: `formFields(all: true)` | `ng_contact_form` | `Content.formFields` (PR 478) |
| Brotkrümelpfad | ein `node(id:)` mit Alias je Vorfahre unterhalb von `homeNodeId` | Inhaltsseiten | GraphQL-Inhalts-API |
| Block-Links | ein `node(remoteId:)` oder `node(id:)` mit Alias je referenziertem Link | Seiten mit Button- oder verlinkten Titelblöcken | GraphQL-Inhalts-API |
| Warum kein Inhalt da ist | `ReactMediaResolve`: `viewResolve(path:) { kind status kernelError }` | eine Adresse ohne Knoten | Funktionsbereich `view` ([view.resolve in React](ansicht-aufloesen-in-react.md)) |
| Die Suchseite | `ReactMediaSearch`: `searchPage(path:)` und kleine Feldproben je Klasse | `content/search` | Funktionsbereich `search` ([search.page](suchseite-operation.md)) |
| Sitzungsseiten | `accountForms`, `commerceBasketGet`, `commerceWishlistGet` an `<prefix>/graphql/query` mit dem Cookie des Besuchers | `user/login`, `user/edit`, `user/register`, Warenkorb, Wunschliste | `accountForms` (PR 484), Bereich commerce |

Zwei Anfragen gehen nicht an GraphQL:

- **Der Kopfbereich von media**: `themeAssets()` holt die PHP-Seite mit `X-Exp-SSR: off`, um ihre Stylesheet- und
  Kopfskript-Links zu lesen ([Kopfbereich von media](media-kopfbereich.md)).
- **Mehr laden**: nur im Browser, nach der Hydration, ruft der Link einer seitenweisen Sammlung den öffentlichen
  ezjscore-Endpunkt `<prefix>/ezjscore/call/expajaxloadmore::loadMore` auf ([Mehr laden](mehr-laden-endpunkt.md)).

## Wie die Abfragen zusammengesetzt werden

`loadPage()` startet Layout und Themen, bevor es auf die Seitenabfrage wartet, und lehnt eine Seite ab, sobald der
Knoten bekannt ist:

```ts
const layoutPromise = fetchLayout(totalsClient(client, totals), { urlAlias: alias }, { items: ITEM_SELECTION, depth: 3 });
const topicsPromise = alias === '' ? Promise.resolve(null) : client.execute<Raw>(TOPICS_QUERY(siteConfig.homeNodeId));
const base = await client.execute<Raw>(pageQuery([...new Set(menuIds)]), { alias, siteInfo: ..., footerLinks: ... });
```

Eine Seite einer Klasse ohne Komponente beantwortet PHP, ohne auf das Layout zu warten. Einzelheiten:
[Die Seitenabfrage](graphql-seitenabfrage.md).

## Cache-Tags

Jede GraphQL-Antwort trägt die Cache-Tags des Kernels (`X-Exponential-Cache-Tags`). `loadPage()` sammelt sie, der
Dienst sendet sie mit der Seite (`X-Exponential-Cache-Tags`) und leert mit ihnen seine beiden Caches, wenn der Webhook
des Kernels eine Änderung meldet ([Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)).

## Was eingeschaltet sein muss

| Einstellung | Wofür |
|---|---|
| `./console exp:graphql:enable --siteaccess=<name> --apply` | die GraphQL-API (und die Inhalts-REST-API, `[ContentApiSettings] Enabled=graphql`) für den Siteaccess |
| `rest.ini [ApiOperationSettings] EnabledSetList[]=view` | Fehlerseiten aus React (in den Einstellungen des Siteaccess `react` mitgeliefert) |
| `EnabledSetList[]=search` | die Suchseite aus React |
| Richtlinie `graphql/query` für Anonymous im Siteaccess | die Anmeldeseite (`accountForms` am Sitzungsendpunkt) |

Siehe [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md).

## Siehe auch

- [Die Seitenabfrage: loadPage() Schritt für Schritt](graphql-seitenabfrage.md)
- [Exponential Layouts über die API](layouts-api.md)
- [Dieselben Operationen über REST](rest-inhalts-api.md)
- [Der Sitzungsendpunkt](graphql-sitzungsendpunkt.md)
- [GraphQL-API-Referenz](../graphql-referenz.md)
- [Funktionsbereiche](../funktionsbereiche.md)
