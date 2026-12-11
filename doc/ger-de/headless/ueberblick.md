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
9. [Was die API nicht tut](#was-die-api-nicht-tut)
10. [Grenzwerte auf einen Blick](#grenzwerte-auf-einen-blick)
11. [Langfristig planen](#langfristig-planen)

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
