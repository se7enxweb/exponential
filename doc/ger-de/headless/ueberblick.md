# Headless-Überblick: Architektur, Datenfluss und die Wahl eines Ansatzes

**Was das ist.** Das Gesamtbild von Exponential als Headless-CMS: welche Teile des Kernels einem Programm antworten,
wie eine Anfrage durch sie hindurchläuft, wie Änderungen wieder nach außen gelangen und wie Sie zwischen einfachem
HTTP, dem TypeScript SDK, Persisted Queries, Webhooks und Subscriptions wählen.

**Wann Sie es verwenden.** Bevor Sie ein Frontend, eine App oder eine Integration entwerfen; wenn Sie das System einem
neuen Teammitglied erklären; wenn Sie entscheiden, wohin ein Cache oder ein CDN gehört.

**Kurzes Beispiel.** Die Startseite und ihre ersten drei Kinder, anonym:

```bash
EXP=https://www.example.com
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' \
  -d '{"query":"{ node(urlAlias: \"\") { name url children(limit: 3) { totalCount nodes { name urlAlias } } } }"}'
```

```json
{"data":{"node":{"name":"Fit & Healthy","url":"https://www.example.com/","children":{"totalCount":16,
 "nodes":[{"name":"Fitness","urlAlias":"fitness"},{"name":"Healthy eating","urlAlias":"healthy-eating"},
 {"name":"Recipes","urlAlias":"recipes"}]}}},"extensions":{"requestId":"9ec7706373d6dfc4","schemaHash":"19deb36636de"}}
```

## Inhalt

1. [Was „Headless“ hier bedeutet](#was-headless-hier-bedeutet)
2. [Die Bestandteile](#die-bestandteile)
3. [Der Weg einer Anfrage](#der-weg-einer-anfrage)
4. [Der Weg einer Änderung](#der-weg-einer-änderung)
5. [Wer was lesen und ändern darf](#wer-was-lesen-und-ändern-darf)
6. [Einen Ansatz wählen](#einen-ansatz-wählen)
7. [Rendering-Strategien](#rendering-strategien)
8. [Das TypeScript SDK](#das-typescript-sdk)
9. [Clients, Integrationen und Werkzeuge](#clients-integrationen-und-werkzeuge)
10. [Was die API nicht tut](#was-die-api-nicht-tut)
11. [Grenzwerte auf einen Blick](#grenzwerte-auf-einen-blick)
12. [Langfristig planen](#langfristig-planen)

## Was „Headless“ hier bedeutet

Exponential rendert seine eigenen Seiten mit Templates, und es kann seine Inhalte auch an Programme übergeben, die sie
selbst rendern: ein React- oder Vue-Frontend, eine mobile App, einen Generator für statische Websites, einen
Suchindexer, einen Shop, einen KI-Agenten. „Headless“ meint den zweiten Weg. Beide können gleichzeitig auf derselben
Installation laufen: Die Redakteure behalten die Administration, die Templates bedienen weiterhin die klassische
Website, und die API bedient die neuen Clients. Am Inhaltsmodell ändert sich für die API nichts: Inhaltsklassen,
Übersetzungen, Locations, Sektionen, Objektzustände, Rollen und Workflows sind genau die der Administration.

Der Kernel bietet diese programmatischen Schnittstellen. Dieser Abschnitt behandelt die ersten drei, die sich einen
Vertrag, einen Satz Zugangsdaten und ein Ratenlimit teilen:

| Schnittstelle | Adresse | Verwenden Sie sie für |
|---|---|---|
| **GraphQL-API** | `/api/graphql` (je Siteaccess) | alles Neue: Inhalte mit genau den Feldern lesen, die eine Seite braucht, sie mit Prüfung der Richtlinien schreiben, Ereignisse in Echtzeit |
| **Content-REST-API** | `/api/content/v1`, das OpenAPI-3.1-Dokument unter `/api/openapi.json` | einfaches HTTP und JSON mit denselben Klassen und Feldern; Clients, die aus dem OpenAPI-Dokument generiert werden ([Die Content-REST-API](rest-und-openapi.md)); eingeschaltet, wo GraphQL eingeschaltet ist |
| **Funktionsbereiche** | `/api/content/v1/<set>/...` und Root-Felder von GraphQL | Suche, Medien, Formulare, Handel, Webhooks, Cache-Leerung und 30 weitere, jeder einzeln per Namen eingeschaltet ([Funktionsbereiche](funktionsbereiche.md)) |
| REST API v1/v2 | `/api/ezp/v1/...`, `/api/ezp/v2/...` | bestehende Integrationen, die darauf aufbauen; siehe [REST API v1 und v2](../anleitungen/rest-api-v1-und-v2.md) |
| Templates und `ezjscore`-Aufrufe | die Seiten der Website | klassische, auf dem Server gerenderte Seiten |

## Die Bestandteile

```
                       ┌───────────────────────────── Exponential installation ─────────────────────────────┐
 browser / app /       │                                                                                    │
 server / build ──────►│ request shield ─► index_rest.php ─► early answer (response cache) ──► 200/304       │
   ▲                   │  (exp_request_     │   (anonymous GET, or a key/token whose rights are remembered)  │
   │                   │   shield)          ▼                                                                │
   │                   │              REST kernel: siteaccess (host, path, X-Siteaccess), CORS, auth         │
   │                   │              (API key, OAuth token, none) ─► rate limit ─► expGraphQLServer          │
   │                   │                                  │ schema per siteaccess (classes → types)          │
   │                   │                                  ▼                                                  │
   │                   │                  queries read through the user's policies ─► database, search       │
   │                   │                  mutations: policies, workflows, audit ─► publish ─┐                │
   │                   │                                                                    ▼                │
   │                   │  event journal (var/<site>/graphql/events/*.jsonl) ◄── every content change          │
   │                   │      │                         │                                                    │
   │ signed POST       │      ▼                         ▼                                                    │
   └───────────────────┤  webhooks (cron part or      subscriptions (/api/graphql/subscribe:                 │
     (webhook) / SSE   │  expqueue jobs)               SSE, WebSocket through Velocity)                       │
                       └────────────────────────────────────────────────────────────────────────────────────┘
```

| Bestandteil | Code | Was er tut |
|---|---|---|
| Request Shield | Erweiterung `exp_request_shield` | entscheidet über jede Anfrage vor dem Kernel: Methoden, Pfade, Budgets, Browserprüfungen. Siehe [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md). |
| Frühe Antwort | `index_rest.php`, `expGraphQLResponseCache` | beantwortet eine zwischengespeicherte Persisted Query, bevor die Einstellungen und die Datenbank geladen werden. Siehe [Cache-Tags und Invalidierung](caching-und-invalidierung.md). |
| REST-Kernel | `kernel/private/rest/` | wählt den Siteaccess, beantwortet CORS-Preflights, meldet die Anfrage an (`expApiKeyRest`, OAuth), leitet `/api/graphql` an `expGraphQLRestController` weiter. |
| Ratenbegrenzer | `expGraphQLRateLimiter` | zählt Anfragen je Schlüssel, Benutzer oder Adresse in `var/cache/graphql/rate/`. |
| Schema-Builder | `expGraphQLSchemaBuilder`, `expGraphQLTypes`, `expGraphQLFieldMapper`, `expGraphQLNaming` | baut aus den Inhaltsklassen ein Schema je Siteaccess; dessen Hash ist der Schema-Hash. |
| Server | `expGraphQLServer` | parst, prüft die Grenzwerte (Tiefe, Komplexität, Länge), löst Persisted Queries auf, führt die Query aus, formatiert Fehler. |
| Repository | `expGraphQLRepository`, `expGraphQLContent`, `expGraphQLLocation`, `expGraphQLBatchLoader` | liest Inhalte über die Fetch-Funktionen des Kernels mit den Richtlinien des Benutzers und bündelt, was eine Ebene der Query anfordert. |
| Writer | `expGraphQLWriter`, `expGraphQLMutations`, `expGraphQLFieldInput`, `expGraphQLUpload` | die Mutationen: dieselben Operationen, Workflows und Audits wie in der Administration. |
| Ereignis-Listener und Journal | `expGraphQLEventListener`, `expGraphQLEvents` | notiert jede Inhaltsänderung während einer Anfrage und hängt sie am Ende der Anfrage an das Journal an. |
| Webhooks | `expGraphQLWebhooks`, Cron-Teil `graphqlwebhooks`, `expGraphQLWebhookQueueHandler` | sendet Ereignisse signiert und mit Wiederholungen an Endpunkte. |
| Subscriptions | `expGraphQLSubscriptions` | streamt Ereignisse an Clients, die sie lesen dürfen. |

## Der Weg einer Anfrage

1. **Der Shield** betrachtet die Methode, den Pfad und das Budget des Clients. Für `/api/**` beantworten die
   mitgelieferten Regeln eine Browserprüfung als JSON (HTTP 429 mit dem Header `Request-Shield-Challenge`), niemals
   als HTML-Seite.
2. **Die frühe Antwort.** Bei einem `GET` (oder einem JSON-`POST`) einer Persisted Query sieht `index_rest.php` zuerst
   im Response-Cache nach. Eine anonyme Anfrage oder eine Anfrage, deren Schlüssel oder Token in den letzten
   `CredentialCacheTtl` Sekunden gesehen wurde, wird von dort mit `X-GraphQL-Cache: HIT` beantwortet, bevor
   Einstellungen oder Datenbank berührt werden. Ein Client, der `If-None-Match` mit dem `ETag` sendet, das er hat,
   erhält `304 Not Modified`.
3. **Der Siteaccess** wird wie bei jeder REST-Anfrage gewählt: über Host oder Pfad oder über den Header
   `X-Siteaccess`, wenn er einen existierenden Siteaccess nennt (ein unbekannter Name wird ignoriert, und der Host
   entscheidet). Die API antwortet nur dort, wo `graphql.ini [GraphQLSettings] Enabled=enabled` gilt und, wenn
   `SiteAccessList[]` nicht leer ist, der Siteaccess aufgeführt ist; anderswo `404` mit `extensions.code` `DISABLED`.
4. **Anmeldung.** `Authorization: Bearer expk_...` ist ein persönlicher API-Schlüssel; ein anderes `Bearer`-Token ist
   ein OAuth-Token; kein Header bedeutet den anonymen Benutzer. Ein Schlüssel, der falsch, abgelaufen, widerrufen, auf
   andere Siteaccesses beschränkt ist oder dessen Besitzer deaktiviert ist, antwortet mit `401` und
   `{"error":"invalid_token"}`, bevor GraphQL läuft. Ein Schlüssel darf niemals im Query-String oder im Body gesendet
   werden.
5. **Das Ratenlimit** wird gezählt, bevor das Schema gebaut wird: Über dem Limit gibt es `429` mit `RATE_LIMITED` und
   `Retry-After`.
6. **Das Schema** des Siteaccess wird aus den Inhaltsklassen gebaut, die er zeigt (je Siteaccess zwischengespeichert,
   mit seinem Hash als Schlüssel).
7. **Die Query** wird geprüft: höchstens `MaxQueryLength` Bytes, `MaxDepth` Ebenen, `MaxComplexity` Punkte;
   Introspection nur dort, wo `Introspection` sie erlaubt; eine Mutation nur per `POST`, angemeldet, mit dem richtigen
   Scope. Dann läuft sie als der Benutzer: Jedes Objekt, jede Location und jedes Feld wird über die Richtlinien dieses
   Benutzers gelesen. Was der Benutzer nicht lesen darf, ist `null` oder fehlt in einer Liste, niemals ein Fehler.
8. **Die Antwort** ist JSON mit `data`, `errors` (falls vorhanden) und `extensions` (`requestId`, `schemaHash`) sowie
   den Headern `X-GraphQL-Schema`, `X-Request-Id`, `ETag`, `X-Exponential-Cache-Tags` (Queries), den Headern
   `X-RateLimit-*` und `Cache-Control`. Eine Antwort einer Persisted Query wird für die nächste Anfrage im
   Response-Cache gespeichert.

Der Status ist `200` für jede Antwort, die GraphQL erzeugt hat, Fehler der Query eingeschlossen. `400` bedeutet, dass
die Anfrage nicht gelesen werden konnte (kein JSON, ein `variables`, das kein Objekt ist), `401` ungültige
Zugangsdaten, `404` eine abgeschaltete API, `429` ein Ratenlimit oder ein Subscription-Limit, `503` eine fehlende
Bibliothek.

## Der Weg einer Änderung

1. Ein Redakteur veröffentlicht in der Administration, eine Migration läuft, ein Skript importiert, oder ein Client
   sendet eine Mutation.
2. Überall, wo sich Inhalte ändern (Veröffentlichen, Verschieben, Verbergen, Anzeigen, Papierkorb, Löschen, eine
   GraphQL-Mutation, das Leeren des gesamten Caches), ruft der Kernel `expGraphQLEventListener` auf. Er notiert die
   Änderung nur.
3. Am Ende der Anfrage, nach der Datenbanktransaktion, werden die Notizen zu Datensätzen und in einem gesperrten
   Schreibvorgang an das Journal `var/<site>/graphql/events/events-<generation>.jsonl` angehängt. Aus der Anfrage, die
   die Änderung vorgenommen hat, wird nichts gesendet; ein Fehler an dieser Stelle wird protokolliert und erreicht den
   Redakteur nie.
4. Der **Response-Cache** verfällt: Jede Veröffentlichung leert die View-Caches und mit ihnen die GraphQL-Antworten.
5. Die **Webhooks**: Der Cron-Teil `graphqlwebhooks` (in der Gruppe `frequent`) liest das Journal ab seinem Cursor,
   legt je interessiertem Endpunkt eine Zustellung in die Outbox (oder die Job-Warteschlange) und sendet sie signiert
   und mit Wiederholungen.
6. Die **Subscriptions**: Jeder offene Stream fragt das Journal ab (alle `SubscriptionPollInterval` ms), prüft für
   jedes passende Ereignis die Rechte des Abonnenten zu diesem Zeitpunkt, führt die Auswahl der Subscription aus und
   sendet sie.
7. Ihr Frontend wandelt das Ereignis in Cache-Tags um (`c<object>`, `l<node>`, `pl<parent>`) und verwirft genau die
   Seiten, die diese Inhalte gezeigt haben. Siehe [Cache-Tags und Invalidierung](caching-und-invalidierung.md).

Das Journal wird nur geschrieben, solange jemand zuhört: Die API ist in irgendeinem Siteaccess eingeschaltet, und
Subscriptions sind aktiviert oder ein Webhook ist konfiguriert.

## Wer was lesen und ändern darf

Jede Anfrage läuft als ein Benutzer der Installation, und dessen Rollen und Richtlinien entscheiden, genau wie in der
Weboberfläche:

| Anfrage | Läuft als | Liest | Schreibt |
|---|---|---|---|
| kein `Authorization` | der anonyme Benutzer | was die Rolle *Anonymous* im Siteaccess erlaubt | nichts (außer bei `AnonymousMutations=enabled` oder wenn eine Schema-Erweiterung eine Mutation für anonyme Aufrufer öffnet) |
| ein persönlicher API-Schlüssel | der Besitzer des Schlüssels | im Rahmen der Richtlinien des Besitzers, wenn der Schlüssel `graphql:read` hat | zusätzlich mit `graphql:write`, im Rahmen der Richtlinien des Besitzers |
| ein öffentlicher Leseschlüssel | sein Besitzer, der nur lesen darf | im Rahmen der Richtlinien des Besitzers | niemals |
| ein OAuth-Token | die angemeldete Person | im Rahmen ihrer Richtlinien | im Rahmen ihrer Richtlinien |
| die Session der Administration (Playground, `/graphql/query`) | der angemeldete Redakteur | im Rahmen seiner Richtlinien | mit dem Formular-Token (`X-CSRF-Token`) |
| die Konsole (`exp:graphql:query --as=<login>`) | dieser Benutzer oder anonym | im Rahmen seiner Richtlinien | im Rahmen seiner Richtlinien |

Die Schema-Einstellungen entscheiden, was überhaupt gefragt werden kann (`ClassList[]`, `ExcludedClassList[]`,
`HiddenFieldList[]`, `HiddenDatatypeList[]`); die Richtlinien entscheiden, was ein bestimmter Benutzer erhält. Die
Klassen der Benutzerkonten (`user`, `user_group`) und die Datentypen `ezuser` und `ezpassword` sind standardmäßig
ausgeschlossen. Details: [Authentifizierung](authentifizierung.md).

## Einen Ansatz wählen

Gehen Sie davon aus, was Ihr Projekt ist, und wählen Sie dann den Transport und die Art, wie Sie von Änderungen
erfahren.

| Ihr Projekt | Abrufen mit | Von Änderungen erfahren durch | Zwischenspeichern in |
|---|---|---|---|
| Auf dem Server gerendertes Frontend (Next.js, Nuxt, SvelteKit, Astro SSR, Remix) | das SDK auf dem Server mit einem Leseschlüssel, Persisted Queries | einen Webhook an eine Revalidierungsroute | dem Daten-Cache des Frameworks, mit den Cache-Tags versehen; ein CDN davor |
| Statische Website (Astro static, Eleventy, Gatsby, Hugo mit einem Skript) | das SDK oder `fetch` zur Build-Zeit, Cursor-Paginierung über alles | einen Webhook, der einen Neuaufbau startet | der Build-Ausgabe |
| Single-Page-App im Browser | anonymes `GET` von Persisted Queries oder ein öffentlicher Leseschlüssel | eine Subscription für Live-Teile, sonst ein normales Neuladen | dem Browser-Cache mit `ETag`/`304` |
| Mobile App | das SDK (`@exponentialcms/expo`) mit einem OAuth-Token je Person oder anonym | Push von Ihrem eigenen Server, der Webhooks empfängt | dem Speicher der App |
| Suchindex, Data Warehouse, ERP-Synchronisation | das SDK oder `fetch` mit einem Server-Schlüssel | einen Webhook mit `Payload=query` (die Antwort einer Persisted Query im Body) | Ihrem Zielsystem |
| Redaktionswerkzeuge, Importer | ein Schlüssel mit `graphql:write`, Mutationen | (Sie sind die Quelle) | keinem |
| Live-Dashboard, Ticker, Benachrichtigungen | eine Subscription | die Subscription selbst | keinem |

**Einfaches HTTP oder das SDK?** Jede Funktion arbeitet mit einfachem HTTP: GraphQL über HTTP ist ein `POST` mit einem
JSON-Body. Verwenden Sie einfaches `fetch` oder `curl` für Skripte, andere Sprachen und einmalige Werkzeuge. Verwenden
Sie das [TypeScript SDK](#das-typescript-sdk) in JavaScript- und TypeScript-Projekten: Es ergänzt typisierte
Ergebnisse, die stabilen Fehlercodes als Fehlerklassen, Wiederholungen, die `Retry-After` beachten, geparste
Cache-Tags, Persisted Queries als `GET`, Subscriptions mit automatischer Wiederaufnahme, die Prüfung von Webhooks und
Framework-Adapter.

**Ad-hoc- oder Persisted Queries?** Ad-hoc-Queries (der Query-Text in jeder Anfrage) sind am einfachsten und für
Server und Builds gut geeignet. Persisted Queries (mit `exp:graphql:persist` gespeichert und über den Namen
aufgerufen) sind der schnelle Weg: Sie sind die einzigen Antworten, die der Server zwischenspeichert, sie können
ausgeliefert werden, bevor der Kernel startet, und mit `PersistedQueriesOnly=anonymous` beschränken sie anonyme
Clients auf die Queries, die Sie ausgeliefert haben. Verwenden Sie sie für jede öffentliche Seite mit viel Verkehr.

**Webhooks oder Subscriptions?** Webhooks erreichen Server (Ihre Revalidierungsroute, einen Build-Dienst, einen
Suchindexer); sie werden über Stunden wiederholt und überstehen einen Ausfall des Empfängers. Subscriptions erreichen
Clients, die eine Verbindung offen halten (einen Browser-Tab, ein Dashboard); sie arbeiten nach bestem Bemühen,
solange die Verbindung besteht, werden über Neuverbindungen hinweg mit `Last-Event-ID` fortgesetzt und belegen jeweils
einen PHP-Prozess (oder einen Velocity-Worker).

**Ein Siteaccess oder mehrere?** Ein Siteaccess hat eigene Sprachen, einen eigenen Wurzelknoten und eigene
Einstellungen. Ein mehrsprachiges oder Multisite-Frontend ruft entweder einen Siteaccess je Sprache oder Website auf
(`X-Siteaccess`) oder einen Siteaccess und übergibt `language:` je Query. Siehe die Rezepte
[Multisite](rezepte.md#14-multisite-ein-frontend-mehrere-siteaccesses) und
[Sprachumschalter](rezepte.md#13-ein-sprachumschalter).

## Rendering-Strategien

| Strategie | Anfragemuster | Invalidierung | Hinweise |
|---|---|---|---|
| Serverseitiges Rendering je Anfrage | eine oder wenige Queries je Seitenaufruf | keine nötig, oder eine kurze CDN-TTL | am einfachsten; der Response-Cache und Persisted Queries halten es schnell |
| Inkrementelle statische Regenerierung / Daten-Cache | vom Framework zwischengespeicherte Queries, mit Tags versehen | Webhook → `revalidateTag()` für `tagsForEvent(event)` | für die meisten Websites am effizientesten |
| Vollständiger statischer Build | Cursor-Durchlauf über den ganzen Baum zur Build-Zeit | Webhook → Build-Hook (entprellt) | einfachstes Hosting; die Build-Zeit wächst mit der Website |
| HTML im CDN-Cache | Ihre Seiten tragen `Cache-Tag`/`Surrogate-Key` aus den Tags der Antworten | Webhook → die Purge-by-Tag-API des CDN | siehe [Cache-Tags und Invalidierung, „Leeren des CDN“](caching-und-invalidierung.md#ein-cdn-leeren) |
| Clientseitiges Rendering | Queries aus dem Browser | normales Neuladen oder Subscriptions | braucht CORS; liefern Sie niemals einen schreibenden Schlüssel aus |

## Das TypeScript SDK

Eine erste App in fünf Minuten, die Starter und die Reihenfolge, in der Sie Pakete ergänzen: [Das TypeScript SDK:
erste Schritte](typescript-sdk.md).

Das SDK ist eine Reihe von npm-Paketen unter `@exponentialcms/`, jedes in einem eigenen Repository, dokumentiert unter
`https://github.com/se7enxweb/exponentialcms-<name>#readme`, auf npm veröffentlicht als `@exponentialcms/<name>`
(`npm install @exponentialcms/client`; Version 1.0.2, und 1.0.3 bei `api` und `mock`). Alle bauen auf dem Client
auf. Jeder Paketname unten verlinkt seine npm-Seite; [Die veröffentlichten Pakete](typescript-sdk.md#die-veröffentlichten-pakete)
nennen Versionen und Versionshinweise.

| Paket (npm) | Repository | Was es ergänzt |
|---|---|---|
| [`@exponentialcms/client`](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme) | der Client ohne Abhängigkeiten: Queries, Mutationen, Persisted Queries, Uploads, Subscriptions (SSE), Schlüssel und Token, Wiederholungen, Fehler, Cache-Tags, Prüfung von Webhooks, Vorschau-Handler, CDN-Tag-Header |
| [`@exponentialcms/query`](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query#readme) | ein typisierter Query-Builder: ein Knoten nach ID, Remote-ID, Pfad oder URL-Alias, Kinder, Teilbaum, Suche |
| [`@exponentialcms/write`](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write#readme) | typisierte Mutationen: Anlegen, Aktualisieren, Übersetzen, Entwürfe veröffentlichen, Vorschau-Token, Verschieben, Verbergen, Anzeigen, Locations, Löschen |
| [`@exponentialcms/codegen`](https://www.npmjs.com/package/@exponentialcms/codegen) | [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen#readme) | TypeScript-Typen je Inhaltsklasse aus `contentClasses` |
| [`@exponentialcms/datatypes`](https://www.npmjs.com/package/@exponentialcms/datatypes) | [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes#readme) | die Typen der Feldwerte und die String-Formate, die Mutationen schreiben |
| [`@exponentialcms/richtext`](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext#readme) | Rich Text (ezxmltext) als Baum; Rendern nach HTML, Text oder Markdown |
| [`@exponentialcms/next`](https://www.npmjs.com/package/@exponentialcms/next) | [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next#readme) | Next.js App Router: Revalidierungsroute, Tags für zwischengespeicherte Funktionen, Vorschauen |
| [`@exponentialcms/nuxt`](https://www.npmjs.com/package/@exponentialcms/nuxt) | [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt#readme) | Nuxt: ein Query-Composable, ein Tag-Index für den Nitro-Cache, der Webhook-Handler |
| [`@exponentialcms/sveltekit`](https://www.npmjs.com/package/@exponentialcms/sveltekit) | [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit#readme) | SvelteKit: Queries in Load-Funktionen mit Tags, die Webhook-Route |
| [`@exponentialcms/astro`](https://www.npmjs.com/package/@exponentialcms/astro) | [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro#readme) | Astro: ein Content Loader, der Webhook-Endpunkt |
| [`@exponentialcms/react`](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react#readme) | React: Provider, Query-Hooks, Komponenten für Rich Text und Bilder |
| [`@exponentialcms/react-router`](https://www.npmjs.com/package/@exponentialcms/react-router) | [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router#readme) | Loader für React Router 7 und Remix mit Tags, Webhook- und Vorschau-Routen |
| [`@exponentialcms/vue`](https://www.npmjs.com/package/@exponentialcms/vue) | [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue#readme) | Vue 3: Plugin, Query-Composable, Rich Text und Bilder |
| [`@exponentialcms/angular`](https://www.npmjs.com/package/@exponentialcms/angular) | [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular#readme) | Angular: Provider, TransferState-Queries, Purge-Tags |
| [`@exponentialcms/solid`](https://www.npmjs.com/package/@exponentialcms/solid) | [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid#readme) | SolidJS und SolidStart |
| [`@exponentialcms/qwik`](https://www.npmjs.com/package/@exponentialcms/qwik) | [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik#readme) | Qwik City |
| [`@exponentialcms/lit`](https://www.npmjs.com/package/@exponentialcms/lit) | [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit#readme) | Lit-Controller und -Templates |
| [`@exponentialcms/ember`](https://www.npmjs.com/package/@exponentialcms/ember) | [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember#readme) | Ember-Helfer und ein über Tags invalidierter Store |
| [`@exponentialcms/web-components`](https://www.npmjs.com/package/@exponentialcms/web-components) | [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components#readme) | `<exp-node>`, `<exp-richtext>`, `<exp-image>` ohne Framework |
| [`@exponentialcms/node`](https://www.npmjs.com/package/@exponentialcms/node) | [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node#readme) | Express, Fastify, Hono: Webhook-Route, Vorschauen, CDN-Tags |
| [`@exponentialcms/edge`](https://www.npmjs.com/package/@exponentialcms/edge) | [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge#readme) | Cloudflare Workers, Vercel- und Netlify-Edge, Deno Deploy |
| [`@exponentialcms/deno-fresh`](https://www.npmjs.com/package/@exponentialcms/deno-fresh) | [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh#readme) | Fresh 2 (Deno) |
| [`@exponentialcms/gatsby`](https://www.npmjs.com/package/@exponentialcms/gatsby) | [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby#readme) | ein Source-Plugin für Gatsby 5 |
| [`@exponentialcms/eleventy`](https://www.npmjs.com/package/@exponentialcms/eleventy) | [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy#readme) | Daten, Filter und Collections für Eleventy 3 |
| [`@exponentialcms/docusaurus`](https://www.npmjs.com/package/@exponentialcms/docusaurus) | [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus#readme) | Plugin und Markdown-Exporter für Docusaurus 3 |
| [`@exponentialcms/vitepress`](https://www.npmjs.com/package/@exponentialcms/vitepress) | [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress#readme) | Data Loader für VitePress |
| [`@exponentialcms/expo`](https://www.npmjs.com/package/@exponentialcms/expo) | [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo#readme) | Expo und React Native |
| [`@exponentialcms/electron`](https://www.npmjs.com/package/@exponentialcms/electron) | [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron#readme) | Electron, der Schlüssel bleibt im Hauptprozess |
| [`@exponentialcms/tauri`](https://www.npmjs.com/package/@exponentialcms/tauri) | [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri#readme) | Tauri, der Schlüssel im Schlüsselbund des Betriebssystems |
| [`@exponentialcms/api`](https://www.npmjs.com/package/@exponentialcms/api) | [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api#readme) | ein typisierter Client jedes Funktionsbereichs, generiert aus dem OpenAPI-Dokument der Operationen des Kernels |
| [`@exponentialcms/layouts`](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts#readme) | Seiten von Exponential Layouts: Zonen und Blöcke zu Komponenten, Live-Bearbeitung mit dem optionalen Layout-Editor |
| [`@exponentialcms/forms`](https://www.npmjs.com/package/@exponentialcms/forms) | [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms#readme) | Formulare aus der Klassendefinition, Validierung, Einsenden über den Bereich `forms` |
| [`@exponentialcms/commerce`](https://www.npmjs.com/package/@exponentialcms/commerce) | [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce#readme) | Produkte, Warenkorb, Checkout und Bestellungen über den Bereich `commerce` |
| [`@exponentialcms/auth`](https://www.npmjs.com/package/@exponentialcms/auth) | [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth#readme) | Anmeldung über das Formular der Site (OAuth-Autorisierungscode mit PKCE), Token, Abmeldung |
| [`@exponentialcms/realtime`](https://www.npmjs.com/package/@exponentialcms/realtime) | [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime#readme) | die Queries neu laden, die eine veröffentlichte Änderung berührt, über Subscriptions |
| [`@exponentialcms/mock`](https://www.npmjs.com/package/@exponentialcms/mock) | [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock#readme) | eine Site im Speicher für Tests |
| [`@exponentialcms/devtools`](https://www.npmjs.com/package/@exponentialcms/devtools) | [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools#readme) | ein Anfragelog für Debug-Panels |
| [`@exponentialcms/ai-tools`](https://www.npmjs.com/package/@exponentialcms/ai-tools) | [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools#readme) | typisierte Werkzeuge für KI-Agenten auf dem Client und Exponential Tron (MCP) |

Der Kernel liefert auch Starterprojekte mit: `./console exp:graphql:starter --kit=next|nuxt|astro|expo|html --to=<dir>
--apply` schreibt ein Projekt mit Queries, die aus dem Schema Ihres Siteaccess erzeugt werden.

## Clients, Integrationen und Werkzeuge

Alle Clients, Framework-Integrationen, Bibliotheken und Werkzeuge des Vertrags, aus einer Liste aktuell gehalten:

<!-- exp:clients:start (generated by xsh clients:pages-sync from the client data; edit the data, not this list) -->

41 Clients, in der CI aus dem Vertrag generiert, und 47 Framework-Integrationen, Bibliotheken, Werkzeuge und Beispiele. Jedes Repository nennt alle anderen in seinem README.

### Web und JavaScript

- **TypeScript**: typed client for browsers, Node.js and edge runtimes. `npm install @exponentialcms/client-typescript`, [npm](https://www.npmjs.com/package/@exponentialcms/client-typescript), source [exponentialcms-client-typescript](https://github.com/se7enxweb/exponentialcms-client-typescript).
- **WebAssembly (WASI)**: WASI 0.2 component built from the Rust client on wasi-http, for wasmtime, jco (Node.js and browsers), Spin and wasmCloud. `wkg oci pull ghcr.io/se7enxweb/exponentialcms-client-wasm:0.0.1`, [GitHub Container Registry](https://github.com/se7enxweb/exponentialcms-client-wasm/pkgs/container/exponentialcms-client-wasm), source [exponentialcms-client-wasm](https://github.com/se7enxweb/exponentialcms-client-wasm).

### Mobil und Apple-Plattformen

- **Dart and Flutter**: client for Dart and Flutter apps on every Flutter platform. `dart pub add exponentialcms_client`, [pub.dev](https://pub.dev/packages/exponentialcms_client), source [exponentialcms-client-dart](https://github.com/se7enxweb/exponentialcms-client-dart).
- **Swift and Objective-C**: Swift package for Linux and Apple platforms, with an Objective-C bridge and SwiftUI examples. `.package(url: "https://github.com/se7enxweb/exponentialcms-client-swift.git", from: "0.0.2")`, [Swift Package Index](https://swiftpackageindex.com/se7enxweb/exponentialcms-client-swift), source [exponentialcms-client-swift](https://github.com/se7enxweb/exponentialcms-client-swift).

### Desktop

- **C++/Qt**: library for KDE and other Qt 5 and Qt 6 applications, built with CMake. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-qt/releases), source [exponentialcms-client-qt](https://github.com/se7enxweb/exponentialcms-client-qt).
- **Vala/GObject**: library for GNOME applications, built with Meson. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-vala/releases), source [exponentialcms-client-vala](https://github.com/se7enxweb/exponentialcms-client-vala).
- **C++/WinRT**: header-only client for Windows 10 1809+ desktop and packaged apps, with a vcpkg port. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cppwinrt/releases), source [exponentialcms-client-cppwinrt](https://github.com/se7enxweb/exponentialcms-client-cppwinrt).
- **C for Windows**: WinHTTP client from Windows 7 SP1 to 11, with a legacy build for Windows 2000 to Vista. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-win32/releases), source [exponentialcms-client-win32](https://github.com/se7enxweb/exponentialcms-client-win32).

### Systemsprachen

- **Rust**: async client on reqwest and Tokio, with an optional blocking feature ([docs.rs](https://docs.rs/exponentialcms-client/0.0.1/exponentialcms_client/)). `cargo add exponentialcms-client`, [crates.io](https://crates.io/crates/exponentialcms-client), source [exponentialcms-client-rust](https://github.com/se7enxweb/exponentialcms-client-rust).
- **Go**: client on the standard library's net/http. `go get github.com/se7enxweb/exponentialcms-client-go@v0.0.1`, [pkg.go.dev](https://pkg.go.dev/github.com/se7enxweb/exponentialcms-client-go), source [exponentialcms-client-go](https://github.com/se7enxweb/exponentialcms-client-go).
- **Zig**: native client on std.http.Client and std.json for Zig 0.17 and 0.16. `zig fetch --save git+https://github.com/se7enxweb/exponentialcms-client-zig#v0.0.1`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-zig/releases), source [exponentialcms-client-zig](https://github.com/se7enxweb/exponentialcms-client-zig).
- **D**: DUB package on Phobos (std.net.curl, std.json) for DMD and LDC on Linux, macOS and Windows. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-d/releases), source [exponentialcms-client-d](https://github.com/se7enxweb/exponentialcms-client-d).
- **Pascal**: client for Free Pascal 3.2+ and Delphi, with a Lazarus package; fphttpclient and fpjson. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-pascal/releases), source [exponentialcms-client-pascal](https://github.com/se7enxweb/exponentialcms-client-pascal).
- **Nim**: client on std/httpclient and std/json for Nim 2.2 and 2.0. `requires "https://github.com/se7enxweb/exponentialcms-client-nim#v0.0.1"`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-nim/releases), source [exponentialcms-client-nim](https://github.com/se7enxweb/exponentialcms-client-nim).
- **Crystal**: shard on HTTP::Client and JSON::Serializable for Crystal 1.10+, no dependencies. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-crystal/releases), source [exponentialcms-client-crystal](https://github.com/se7enxweb/exponentialcms-client-crystal).
- **Ada**: Alire crate for Ada 2012 and later on the Ada Web Server client (HTTP and HTTPS) and GNATCOLL.JSON. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-ada/releases), source [exponentialcms-client-ada](https://github.com/se7enxweb/exponentialcms-client-ada).
- **C++**: standard C++17 library on libcurl and nlohmann/json for Linux, macOS and Windows, with a CMake package, pkg-config, a vcpkg port and a Conan recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cpp/releases), source [exponentialcms-client-cpp](https://github.com/se7enxweb/exponentialcms-client-cpp).

### JVM

- **Kotlin and Java**: client for Android (API 24+) and the JVM (11+). `implementation("earth.exponential:exponentialcms-client:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client), source [exponentialcms-client-kotlin](https://github.com/se7enxweb/exponentialcms-client-kotlin).
- **Java**: pure Java client for Java 11+ on java.net.http and Jackson, synchronous and CompletableFuture, with a JPMS module. `implementation("earth.exponential:exponentialcms-client-java:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-java), source [exponentialcms-client-java](https://github.com/se7enxweb/exponentialcms-client-java).
- **Scala**: client for Scala 3 and 2.13 on sttp client 4 and circe, for any sttp backend (JDK HTTP client, Futures, cats-effect, ZIO). `libraryDependencies += "earth.exponential" %% "exponentialcms-client-scala" % "0.0.1"`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-scala_3), source [exponentialcms-client-scala](https://github.com/se7enxweb/exponentialcms-client-scala).
- **Clojure**: data-oriented client on hato (the JDK's HttpClient) and jsonista, with the contract as data, for Clojure 1.11+ on JDK 11+. Source on GitHub; the Clojars release is pending: [exponentialcms-client-clojure](https://github.com/se7enxweb/exponentialcms-client-clojure).

### .NET

- **.NET (C#)**: client for .NET 8 and .NET Standard 2.0 (.NET Framework 4.6.2+, Unity, MAUI). `dotnet add package ExponentialCMS.Client`, [NuGet](https://www.nuget.org/packages/ExponentialCMS.Client), source [exponentialcms-client-dotnet](https://github.com/se7enxweb/exponentialcms-client-dotnet).
- **PowerShell**: module on the .NET client for Windows PowerShell 5.1 and PowerShell 7. `Install-Module ExponentialCMS`, [PowerShell Gallery](https://www.powershellgallery.com/packages/ExponentialCMS), source [exponentialcms-powershell](https://github.com/se7enxweb/exponentialcms-powershell).
- **F#**: records, Async and Task functions with Result errors, on top of the .NET client ExponentialCMS.Client. Source on GitHub; the NuGet release is pending: [exponentialcms-client-fsharp](https://github.com/se7enxweb/exponentialcms-client-fsharp).

### Skriptsprachen

- **PHP**: client for PHP applications. `composer require se7enxweb/exponentialcms-client-php`, [Packagist](https://packagist.org/packages/se7enxweb/exponentialcms-client-php), source [exponentialcms-client-php](https://github.com/se7enxweb/exponentialcms-client-php).
- **Python**: client for Python, also from PyQt and PyGObject applications. `pip install exponentialcms-client`, [PyPI](https://pypi.org/project/exponentialcms-client/), source [exponentialcms-client-python](https://github.com/se7enxweb/exponentialcms-client-python).
- **Ruby**: client for Ruby 3.1+ on Faraday 2. `gem install exponentialcms-client`, [RubyGems](https://rubygems.org/gems/exponentialcms-client), source [exponentialcms-client-ruby](https://github.com/se7enxweb/exponentialcms-client-ruby).
- **CFML**: components for Lucee 5.4 and 6, Adobe ColdFusion 2021 to 2025 and BoxLang on cfhttp, also a ColdBox and CommandBox module. Source on GitHub; the ForgeBox release is pending: [exponentialcms-client-cfml](https://github.com/se7enxweb/exponentialcms-client-cfml).
- **Lua**: client for Lua 5.1 to 5.4 and LuaJIT, on OpenResty (lua-resty-http), LuaSocket and Neovim. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-lua/releases), source [exponentialcms-client-lua](https://github.com/se7enxweb/exponentialcms-client-lua).
- **Perl**: CPAN distribution for Perl 5.16 and later, on HTTP::Tiny, LWP or Mojo::UserAgent. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-perl/releases), source [exponentialcms-client-perl](https://github.com/se7enxweb/exponentialcms-client-perl).
- **Tcl**: package for Tcl 8.6 and 9, on the http and tls packages. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-tcl/releases), source [exponentialcms-client-tcl](https://github.com/se7enxweb/exponentialcms-client-tcl).

### Funktionale Sprachen

- **Elixir and Erlang**: client on Req and Finch with Telemetry events, and the module exponentialcms for Erlang and rebar3. `{:exponentialcms_client, "~> 0.0.1"}`, [Hex](https://hex.pm/packages/exponentialcms_client), source [exponentialcms-client-elixir](https://github.com/se7enxweb/exponentialcms-client-elixir).
- **OCaml**: client on cohttp-lwt-unix and Yojson, records and variants for every schema, results with the API's problem details. Source on GitHub; the opam release is pending: [exponentialcms-client-ocaml](https://github.com/se7enxweb/exponentialcms-client-ocaml).
- **Haskell**: client on http-client and http-client-tls with aeson records, errors as values with the API's problem details, and a replaceable transport for tests. Source on GitHub; the Hackage release is pending: [exponentialcms-client-haskell](https://github.com/se7enxweb/exponentialcms-client-haskell).

### Daten und Wissenschaft

- **R**: R package on httr2, with content lists as data frames (tibbles when installed). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-r/releases), source [exponentialcms-client-r](https://github.com/se7enxweb/exponentialcms-client-r).
- **Julia**: Julia package ExponentialCMS on HTTP.jl and JSON3, with typed results. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-julia/releases), source [exponentialcms-client-julia](https://github.com/se7enxweb/exponentialcms-client-julia).

### Retro- und alternative Systeme

- **Haiku**: native C++ on the Network Kit, with a HaikuPorts recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-haiku/releases), source [exponentialcms-client-haiku](https://github.com/se7enxweb/exponentialcms-client-haiku).
- **Amiga**: C89 library for AmigaOS 3.x with HTTPS through AmiSSL, also AmigaOS 4.x and MorphOS, as LHA archives. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-amiga/releases), source [exponentialcms-client-amiga](https://github.com/se7enxweb/exponentialcms-client-amiga).
- **C for DOS**: client for 32-bit DOS with DJGPP and Watt-32, TLS through Mbed TLS. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-dos/releases), source [exponentialcms-client-dos](https://github.com/se7enxweb/exponentialcms-client-dos).
- **COBOL**: batch programs on fixed-length records generated from the contract: GnuCOBOL 3.x on libexponentialcms (Linux, the BSDs, macOS, Windows) and a z/OS Enterprise COBOL set on the Client Web Enablement Toolkit (HWTHTTP, HWTJSON). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-cobol/releases), source [exponentialcms-client-cobol](https://github.com/se7enxweb/exponentialcms-client-cobol).

### Eingebettete Systeme

- **C for POSIX and embedded systems**: libexponentialcms for Linux, the BSDs, macOS and illumos (libcurl or Mbed TLS) and for ESP-IDF, Zephyr and FreeRTOS with lwIP, with expcat and the curses reader expread; the canonical copy of the shared C core. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-c/releases), source [exponentialcms-client-c](https://github.com/se7enxweb/exponentialcms-client-c).

### Beispiele

- **Flutter example**: a reader app built on the Dart client. Source [exponentialcms-example-flutter](https://github.com/se7enxweb/exponentialcms-example-flutter).
- **Swift server example**: a Vapor web server that renders a site and serves JSON for apps, built on the Swift client. Source [exponential-swift-server](https://github.com/se7enxweb/exponential-swift-server).

### Framework-Integrationen

- **React**: React bindings for the Exponential CMS: provider, query hook, rich text and image components. `npm install @exponentialcms/react`, [npm](https://www.npmjs.com/package/@exponentialcms/react), source [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react).
- **Next.js**: Next.js App Router integration for the Exponential CMS: revalidation by cache tags and draft previews. `npm install @exponentialcms/next`, [npm](https://www.npmjs.com/package/@exponentialcms/next), source [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next).
- **React Router and Remix**: React Router 7 (framework mode) and Remix integration for the Exponential CMS: queries in loaders with the purge tags of the page, header merging for routes, the webhook action and the draft preview loaders. `npm install @exponentialcms/react-router`, [npm](https://www.npmjs.com/package/@exponentialcms/react-router), source [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router).
- **Vue**: Vue 3 integration for the Exponential CMS: a plugin that provides the client, a query composable that follows reactive variables and drops stale answers, and rich text and image components built with render functions. `npm install @exponentialcms/vue`, [npm](https://www.npmjs.com/package/@exponentialcms/vue), source [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue).
- **Nuxt**: Nuxt integration for the Exponential CMS: query composable on useAsyncData and a tag index for the Nitro cache. `npm install @exponentialcms/nuxt`, [npm](https://www.npmjs.com/package/@exponentialcms/nuxt), source [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt).
- **Angular**: Angular integration for the Exponential CMS: the client as a provider, queries that hydrate through TransferState, the page's purge tags. `npm install @exponentialcms/angular`, [npm](https://www.npmjs.com/package/@exponentialcms/angular), source [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular).
- **SvelteKit**: SvelteKit integration for the Exponential CMS: queries in load functions with the page's purge tags, the webhook route and draft previews. `npm install @exponentialcms/sveltekit`, [npm](https://www.npmjs.com/package/@exponentialcms/sveltekit), source [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit).
- **Astro**: Astro integration for the Exponential CMS: content loader, webhook endpoint and cache tag header. `npm install @exponentialcms/astro`, [npm](https://www.npmjs.com/package/@exponentialcms/astro), source [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro).
- **SolidJS and SolidStart**: SolidJS and SolidStart integration for the Exponential CMS: a query resource that aborts stale requests and exposes cache tags, webhook and preview routes, cache-tag headers for server functions, and safe rich text and image helpers. `npm install @exponentialcms/solid`, [npm](https://www.npmjs.com/package/@exponentialcms/solid), source [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid).
- **Qwik City**: Qwik City integration for the Exponential CMS: queries in routeLoader$ with the purge tags of the page, the webhook end point as onPost and the draft preview routes as onGet. `npm install @exponentialcms/qwik`, [npm](https://www.npmjs.com/package/@exponentialcms/qwik), source [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik).
- **Lit**: Lit integration for the Exponential CMS: a reactive controller for queries that aborts on disconnect and drops stale answers, and rich text and image templates. `npm install @exponentialcms/lit`, [npm](https://www.npmjs.com/package/@exponentialcms/lit), source [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit).
- **Ember**: Ember integration for the Exponential CMS: plain-function template helpers for rich text and images, a deduplicating, tag-invalidated store for route model hooks, and live invalidation over subscriptions. `npm install @exponentialcms/ember`, [npm](https://www.npmjs.com/package/@exponentialcms/ember), source [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember).
- **Gatsby**: Gatsby 5 source plugin for the Exponential CMS: ExponentialContent nodes from a cursor walk that deletes nothing when it fails, explicit base types, and incremental builds through the plugin cache. `npm install @exponentialcms/gatsby`, [npm](https://www.npmjs.com/package/@exponentialcms/gatsby), source [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby).
- **Eleventy**: Eleventy 3 integration for the Exponential CMS: rich text and image filters, an async shortcode, global data, and collections for _data files built on a cursor walk that fails the build instead of publishing a partial site. `npm install @exponentialcms/eleventy`, [npm](https://www.npmjs.com/package/@exponentialcms/eleventy), source [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy).
- **Docusaurus**: Docusaurus 3 integration for the Exponential CMS: a plugin that loads content into global data, and an exporter that writes Markdown docs with escaped frontmatter and MDX-safe bodies, removing only files it wrote, after a complete walk. `npm install @exponentialcms/docusaurus`, [npm](https://www.npmjs.com/package/@exponentialcms/docusaurus), source [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus).
- **VitePress**: VitePress integration for the Exponential CMS: data loaders for *.data.ts files and dynamic route paths with rich text as Markdown that VitePress's Vue compiler cannot misread, built on a cursor walk that fails the build when incomplete. `npm install @exponentialcms/vitepress`, [npm](https://www.npmjs.com/package/@exponentialcms/vitepress), source [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress).
- **Deno Fresh**: Fresh 2 (Deno) integration for the Exponential CMS: a middleware with a query function on ctx.state that tags responses with the purge tags of every answer, the webhook handler and the draft preview handlers. `npm install @exponentialcms/deno-fresh`, [npm](https://www.npmjs.com/package/@exponentialcms/deno-fresh), source [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh).
- **Web components**: Framework-free custom elements for the Exponential CMS: <exp-node> fills a template with the text of a node, <exp-richtext> renders rich text safely and <exp-image> renders an image alias. `npm install @exponentialcms/web-components`, [npm](https://www.npmjs.com/package/@exponentialcms/web-components), source [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components).
- **Expo and React Native**: Expo and React Native bindings for the Exponential CMS: native rich text, image sources and secure-store auth. `npm install @exponentialcms/expo`, [npm](https://www.npmjs.com/package/@exponentialcms/expo), source [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo).
- **Electron**: Electron integration for the Exponential CMS: the client and its API key stay in the main process, renderers run named operations of an allow-list over IPC, and the key is stored encrypted with safeStorage. `npm install @exponentialcms/electron`, [npm](https://www.npmjs.com/package/@exponentialcms/electron), source [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron).
- **Tauri**: Tauri integration for the Exponential CMS: the web view's client sends requests through a Tauri command that adds the API key from the OS keyring on the Rust side, so the key never reaches the web view. `npm install @exponentialcms/tauri`, [npm](https://www.npmjs.com/package/@exponentialcms/tauri), source [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri).
- **Edge runtimes**: Edge runtime integration for the Exponential CMS (Cloudflare Workers, Vercel and Netlify edge functions, Deno Deploy): the webhook fetch handler, query answers cached in the Cache API by purge tag, and tag purges for Cloudflare and Netlify. `npm install @exponentialcms/edge`, [npm](https://www.npmjs.com/package/@exponentialcms/edge), source [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge).
- **Node servers**: Node server integration for the Exponential CMS: the webhook route that drops cached pages on content changes, draft previews and CDN cache tags for Express, Fastify, Hono and NestJS, on shared raw-body and Web Request helpers. `npm install @exponentialcms/node`, [npm](https://www.npmjs.com/package/@exponentialcms/node), source [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node).

### Bibliotheken und Werkzeuge

- **GraphQL client**: Typed, dependency-free TypeScript client for the Exponential CMS GraphQL API. `npm install @exponentialcms/client`, [npm](https://www.npmjs.com/package/@exponentialcms/client), source [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client).
- **Feature-set API client**: The typed client of the Exponential feature sets, generated from the kernel's reference OpenAPI document. `npm install @exponentialcms/api`, [npm](https://www.npmjs.com/package/@exponentialcms/api), source [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api).
- **Code generator**: TypeScript types for the content classes of an Exponential CMS siteaccess. `npm install @exponentialcms/codegen`, [npm](https://www.npmjs.com/package/@exponentialcms/codegen), source [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen).
- **Field types**: Field value types and mutation value formats of the Exponential CMS GraphQL API. `npm install @exponentialcms/datatypes`, [npm](https://www.npmjs.com/package/@exponentialcms/datatypes), source [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes).
- **Query builder**: A typed query builder for the Exponential CMS GraphQL API. `npm install @exponentialcms/query`, [npm](https://www.npmjs.com/package/@exponentialcms/query), source [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query).
- **Mutations**: Typed mutations of the Exponential CMS GraphQL API. `npm install @exponentialcms/write`, [npm](https://www.npmjs.com/package/@exponentialcms/write), source [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write).
- **Rich text**: The rich text of the Exponential CMS as a typed tree, rendered to HTML, text or Markdown. `npm install @exponentialcms/richtext`, [npm](https://www.npmjs.com/package/@exponentialcms/richtext), source [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext).
- **Forms**: Forms of an Exponential site (information collection) for any front end: per-class form definitions, Zod and Valibot schemas generated from the content classes, validation by the kernel's own rules, submit with typed errors, a honeypot and idempotency keys, and adapters for React, Vue, Solid and Qwik. `npm install @exponentialcms/forms`, [npm](https://www.npmjs.com/package/@exponentialcms/forms), source [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms).
- **Sign-in (OAuth and OpenID Connect)**: Sign users of an Exponential site, or any OpenID Connect provider, into apps: authorization code with PKCE where the site's own web form does login and two-step sign-in, single-flight token refresh, a browser redirect flow, a back end for front end with an encrypted HttpOnly cookie, and id_token validation with JWKS. `npm install @exponentialcms/auth`, [npm](https://www.npmjs.com/package/@exponentialcms/auth), source [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth).
- **Live updates**: Live updates for front ends of an Exponential site: one shared SSE or WebSocket connection per tab or per browser, resumed with Last-Event-ID, and cache-tag invalidation that refetches exactly the queries an event made stale, with adapters for React, Vue, TanStack Query, SWR, Next.js, Nuxt and SvelteKit and a server relay for back ends fo. `npm install @exponentialcms/realtime`, [npm](https://www.npmjs.com/package/@exponentialcms/realtime), source [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime).
- **Commerce**: The shop of an Exponential site for any front end: exact money with the kernel's rounding, VAT per country, prices of ezprice and ezmultiprice fields, a basket, checkout, order and business-customer client over the proposed shop API, a back end for front end that keeps the basket token on the server and never trusts client totals, and Rea. `npm install @exponentialcms/commerce`, [npm](https://www.npmjs.com/package/@exponentialcms/commerce), source [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce).
- **Exponential Layouts**: Exponential Layouts (the page builder of the Exponential CMS) in React, Vue, Svelte and Astro: a typed layout, zone and block model, a block registry, zone linking and cache tags; and a click-to-edit overlay that writes drafts, updates the preview over postMessage without a reload, and publishes with a separate Publish button. `npm install @exponentialcms/layouts`, [npm](https://www.npmjs.com/package/@exponentialcms/layouts), source [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts).
- **Mock API**: An in-memory mock of Exponential's GraphQL API for unit and end-to-end tests: real GraphQL execution against the site's schema, fixture and generated content, mutations, cache tags, persisted queries, keys, faults, subscriptions and signed webhooks, with a fetch and an HTTP server. `npm install @exponentialcms/mock`, [npm](https://www.npmjs.com/package/@exponentialcms/mock), source [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock).
- **Developer tools**: Developer tools for the Exponential CMS TypeScript SDK, without a browser extension: a client middleware that records each request (cache tags, schema hash, request id, cache state, rate limit, error codes), an overlay element for development, and the exponential-devtools command line. `npm install @exponentialcms/devtools`, [npm](https://www.npmjs.com/package/@exponentialcms/devtools), source [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools).
- **AI agent tools**: Typed tools for AI agents on the Exponential CMS: read tools, Exponential Tron's tools and their types, adapters for the Vercel AI SDK, LangChain.js and Mastra. `npm install @exponentialcms/ai-tools`, [npm](https://www.npmjs.com/package/@exponentialcms/ai-tools), source [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools).
- **Shared CI**: the shared CI of the @exponentialcms TypeScript packages: the reusable package workflow, the cross-repository version and type sync check, and the internal pin updates. Source [exponentialcms-ci](https://github.com/se7enxweb/exponentialcms-ci).

### Werkzeuge

- **Command line and shells**: `exp`, the content tree as a file system, with an interactive shell and completion for bash, zsh and fish. `pipx install exponentialcms-cli`, [PyPI](https://pypi.org/project/exponentialcms-cli/), source [exponentialcms-cli](https://github.com/se7enxweb/exponentialcms-cli).
- **DuckDB extension**: table functions exp_children, exp_search, exp_content, exp_resolve and exp_classes, with filter pushdown, paging and secrets. [GitHub releases](https://github.com/se7enxweb/exponentialcms-duckdb/releases), source [exponentialcms-duckdb](https://github.com/se7enxweb/exponentialcms-duckdb).
- **PostgreSQL foreign data wrapper**: foreign tables exp_locations, exp_content and exp_search, IMPORT FOREIGN SCHEMA per content class, qual and LIMIT pushdown. [GitHub releases](https://github.com/se7enxweb/exponentialcms-pg-fdw/releases), source [exponentialcms-pg-fdw](https://github.com/se7enxweb/exponentialcms-pg-fdw).
- **Exponential Edge (Swift web front end)**: a Vapor server in front of one Exponential installation or a cluster: SSR with Leaf, static pages renewed by the publish webhook, API and GraphQL routes, image aliases, preview, Valkey/Redis cache, failover between backend nodes. `docker pull ghcr.io/se7enxweb/exponential-edge:0.1.0`, [GitHub Container Registry](https://github.com/se7enxweb/exponential-edge/pkgs/container/exponential-edge), source [exponential-edge](https://github.com/se7enxweb/exponential-edge).
- **The Exponential app**: read, edit and administer any Exponential site; eight apps from one specification: Flutter, the web (PWA), SwiftUI, WinUI 3, Qt for KDE, GTK for GNOME, Jetpack Compose and Haiku. [GitHub releases](https://github.com/se7enxweb/exponential-app/releases), source [exponential-app](https://github.com/se7enxweb/exponential-app).
- **fork-exponential**: forks the official Exponential repositories into a GitHub organization or user account, keeps the forks in sync and reports how far each is ahead or behind; a PHP 8.0 to 8.5 command line tool. [Packagist](https://packagist.org/packages/se7enxweb/fork-exponential), source [fork-exponential](https://github.com/se7enxweb/fork-exponential).

<!-- exp:clients:end -->

## Was die API nicht tut

Die Grenzen zu kennen spart Zeit:

- **Keine Benutzerverwaltung.** Benutzer, Benutzergruppen, Rollen und Richtlinien werden nie über die API geändert
  (die Klassen `user` und `user_group` sind ausgeschlossen, `ezuser` und `ezpassword` verborgen). Administratoren
  können sie über die Funktionsbereiche `users` und `roles` lesen, wenn eine Site diese einschaltet
  ([Benutzerverzeichnis](benutzer.md), [Rollen](rollen.md)); verwalten Sie sie in der Administration oder mit der
  Konsole.
- **Keine Klassenverwaltung.** Inhaltsklassen werden gelesen (`contentClasses`), niemals über GraphQL geändert. Ändern
  Sie sie in der Administration oder mit Migrationen.
- **Kein Rendern von Seiten.** Die API liefert Daten. `RichText.html` ist gerenderter Rich Text, und `url`-Felder sind
  Adressen der Website, aber ganze Seiten kommen aus Ihrem Frontend (oder aus den klassischen Templates).
- **Keine Zustellung genau einmal.** Webhooks werden mindestens einmal zugestellt: Entfernen Sie Duplikate anhand von
  `X-Exponential-Delivery`.
- **Keine Garantie der Reihenfolge über Wiederholungen hinweg.** Zustellungen werden die ältesten zuerst gesendet,
  aber eine wiederholte Zustellung kann nach einer späteren ankommen. Siehe
  [Ereignisse, Webhooks und Subscriptions, „Reihenfolge“](ereignisse-und-webhooks.md#reihenfolge).
- **Such-Facetten brauchen Solr.** Mit der eigenen Suchmaschine des Kernels ist `SearchResult.facets` leer.
- **Kein Zwischenspeichern von Ad-hoc-Queries auf dem Server.** Nur Persisted Queries werden im Response-Cache
  aufbewahrt.

## Grenzwerte auf einen Blick

| Einstellung (`graphql.ini [GraphQLSettings]`) | Standard | Wirkung |
|---|---|---|
| `MaxQueryLength` | `100000` Bytes | eine längere Query: `BAD_USER_INPUT` |
| `MaxDepth` | `12` | tiefer: `DEPTH_LIMIT` |
| `MaxComplexity` | `1000` | jedes Feld 1 Punkt; ein Listenfeld zählt sein `limit`/`first` mal die Felder darunter: `COMPLEXITY_LIMIT` |
| `MaxListLimit` | `100` | ein größeres `limit` oder `first` wird darauf gesenkt |
| `DefaultListLimit` | `25` | eine Liste ohne `limit`/`first` |
| `RateLimit` / `RateLimitAnonymous` / `RateLimitPublicKey` | `600` / `120` / `3000` je `RateLimitWindow` (`60` s) | darüber: `429` `RATE_LIMITED` |
| `MaxUploadSize` | `32M` | eine größere Datei wird abgewiesen |
| `MaxSubscriptions` / `PerUser` / `PerAddress` | `200` / `5` / `10` | darüber: `429` `SUBSCRIPTION_LIMIT` |
| `SubscriptionMaxDuration` | `280` s | der Stream endet; der Client setzt mit `Last-Event-ID` fort |
| `PreviewTokenTtl` / `MaxPreviewTokenTtl` | `3600` / `86400` s | Lebensdauer von Vorschau-Token |

## Langfristig planen

Ein Headless-Projekt lebt viele Jahre und überdauert mehrere Frontend-Frameworks. Entscheidungen, die gut altern:

- **Adressieren Sie Inhalte über die Remote-ID oder den URL-Alias, nicht über die Knoten-ID**, in allem, was
  außerhalb der Installation gespeichert wird. Knoten-IDs unterscheiden sich zwischen Umgebungen; Remote-IDs wandern
  mit Inhaltspaketen und Migrationen mit.
- **Halten Sie Ihre Queries in `.graphql`-Dateien** in Ihrem Repository und persistieren Sie sie beim Deployment
  (`exp:graphql:persist queries/ --apply`). Sie werden dann gegen das Schema geprüft, bevor sie live gehen.
- **Beobachten Sie den Schema-Hash.** Lassen Sie Ihren Build fehlschlagen, wenn `X-GraphQL-Schema` von dem Hash
  abweicht, für den Ihre Typen erzeugt wurden, und erzeugen Sie sie neu (`@exponentialcms/codegen`).
- **Entscheiden Sie anhand von `extensions.code`, niemals anhand von `message`.** Codes sind ein stabiler Vertrag;
  Meldungen werden übersetzt und können umformuliert werden.
- **Behandeln Sie die Zustellung von Webhooks als mindestens einmal und ungeordnet.** Machen Sie jeden Empfänger
  idempotent.
- **Geben Sie jedem Client einen eigenen Schlüssel** mit dem kleinsten Scope und einem Ablaufdatum, und rotieren Sie
  die Schlüssel nach Plan. Siehe [Authentifizierung, „Schlüssel rotieren“](authentifizierung.md#schlüssel-rotieren).
- **Lesen Sie die [Kompatibilitätsrichtlinie](kompatibilitaet-und-upgrades.md)** vor jedem Upgrade.

## Verwandte Seiten

- [Beginnen Sie hier und Glossar](README.md) · [GraphQL-API-Referenz](graphql-referenz.md) ·
  [Authentifizierung](authentifizierung.md) · [Cache-Tags und Invalidierung](caching-und-invalidierung.md) ·
  [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md) · [Rezepte](rezepte.md)
- Die Funktionsseite: [Die GraphQL-API](../funktionen/6.0/graphql.md)
