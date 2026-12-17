# CORS, Ratenlimits und der Request Shield für API-Clients

**Worum es geht.** Die drei Dinge vor der GraphQL-API, die einen Client vor oder neben GraphQL selbst abweisen können:
die Cross-Origin-Regeln für Browser (CORS), die Ratenlimits der API und der persönlichen API-Schlüssel sowie der
Request Shield, die kleine Web Application Firewall, die über jede Anfrage vor dem Kernel entscheidet.

**Wann Sie es brauchen.** Wenn ein Browser auf einem anderen Host die API aufruft; wenn ein Client ein `403`, ein `429`
oder eine Browserprüfung bekommt, mit der er nicht rechnet; wenn Sie Limits für ein Frontend oder einen Build
bemessen, der Tausende von Anfragen sendet.

**Kurzes Beispiel**: Ein Frontend unter `https://shop.example.com` ruft die API von `https://www.example.com` auf.

```ini
# settings/siteaccess/site/rest.ini.append.php (oder settings/override/rest.ini.append.php für jeden Siteaccess)
[CorsSettings]
Cors=enabled
AllowedOrigins[]
AllowedOrigins[]=https://shop.example.com
AllowedOrigins[]=http://localhost:3000
ExposedHeaders[]
ExposedHeaders[]=X-Exponential-Cache-Tags
ExposedHeaders[]=X-GraphQL-Schema
ExposedHeaders[]=X-GraphQL-Cache
ExposedHeaders[]=X-Request-Id
ExposedHeaders[]=ETag
ExposedHeaders[]=X-RateLimit-Limit
ExposedHeaders[]=X-RateLimit-Remaining
ExposedHeaders[]=X-RateLimit-Reset
ExposedHeaders[]=Retry-After
```

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
curl -s -i -X OPTIONS https://www.example.com/api/graphql -H 'Origin: https://shop.example.com' \
  -H 'Access-Control-Request-Method: POST' -H 'Access-Control-Request-Headers: content-type,authorization' | head -12
# HTTP/1.1 204 No Content
# Access-Control-Allow-Origin: https://shop.example.com
# Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE
# Access-Control-Allow-Headers: Authorization, Content-Type, Accept, Accept-Language, X-Siteaccess, If-None-Match
# Access-Control-Max-Age: 600
# Vary: Origin
```

`./console exp:graphql:enable --siteaccess=site --origin=https://shop.example.com --apply` schreibt den Origin für Sie.

## Inhalt

1. [Die Reihenfolge der Prüfungen](#die-reihenfolge-der-prüfungen)
2. [CORS](#cors)
3. [Die Header freigeben, die ein Client braucht](#die-header-freigeben-die-ein-client-braucht)
4. [Zugangsdaten und Cookies](#zugangsdaten-und-cookies)
5. [Ratenlimits](#ratenlimits)
6. [Der Request Shield](#der-request-shield)
7. [Regeln für API-Clients](#regeln-für-api-clients)
8. [Hinter einem Proxy oder einem CDN](#hinter-einem-proxy-oder-einem-cdn)
9. [Fehlersuche](#fehlersuche)
10. [Einstellungen](#einstellungen)

## Die Reihenfolge der Prüfungen

```
request ─► request shield (methods, paths, budgets, browser check, origin of forms)        403 / 405 / 429
        ─► early answer of the response cache (persisted queries; counts the rate limit)    200 / 304 / 429
        ─► REST kernel: siteaccess, CORS (preflight answered here)                          204 / 403
        ─► credential (API key: its own per-minute limit)                                   401 / 403 / 429
        ─► GraphQL rate limit (key, user or address)                                        429 RATE_LIMITED
        ─► GraphQL limits (length, depth, complexity), policies                             200 with errors
```

Eine Ablehnung in einem beliebigen Schritt ist für diese Anfrage endgültig. Der Client erkennt an der Antwort, welcher
Schritt abgelehnt hat:

| Antwort | Abgelehnt durch |
|---|---|
| `429` mit dem Header `Request-Shield-Challenge` (JSON-Body) | die Browserprüfung des Request Shield |
| `403` / `405` mit `X-RS` (wenn `debug-header` eingeschaltet ist) oder einem HTML- bzw. Text-Body | den Request Shield |
| `204` / `403` auf ein `OPTIONS` mit `Origin` | CORS |
| `401` `{"error":"invalid_token"}`, `403` `insufficient_scope`, `429` `{"error":"rate_limited"}` | die Prüfung der Zugangsdaten |
| `429` mit einem GraphQL-Body, `extensions.code` `RATE_LIMITED` | das GraphQL-Ratenlimit |

## CORS

Ein Browser lässt eine Seite eines Origins die Antwort eines anderen nur dann lesen, wenn die Antwort es erlaubt. Die
REST-Schicht (jede `/api/...`-Route, `/api/graphql` eingeschlossen) beantwortet CORS gemäß `rest.ini [CorsSettings]`,
**standardmäßig ausgeschaltet**.

**Solange es ausgeschaltet ist**, wird nichts hinzugefügt: kein `Access-Control-*`-Header, und eine `OPTIONS`-Anfrage geht
wie bisher an den Router. Ein Browser auf einem anderen Origin kann dann keine Antwort lesen. Serverseitige Clients
(Node.js, PHP, curl) kümmert CORS überhaupt nicht.

**Solange es eingeschaltet ist:**

- Eine Antwort auf eine Anfrage, deren `Origin` in `AllowedOrigins[]` steht, trägt `Access-Control-Allow-Origin` mit
  diesem Origin (nie `*`, wenn Zugangsdaten erlaubt sind), `Access-Control-Allow-Credentials: true`, wenn
  `AllowCredentials` eingeschaltet ist, und `Access-Control-Expose-Headers`, wenn `ExposedHeaders[]` welche auflistet.
- Eine Anfrage von einem anderen Origin oder ohne `Origin` bekommt keinen `Access-Control-*`-Header.
- Jede Antwort trägt `Vary: Origin`, sodass ein gemeinsam genutzter Cache die Antwort eines Origins nie einem anderen
  ausliefert.
- Ein **Preflight** (`OPTIONS` mit `Origin` und `Access-Control-Request-Method`) wird von der REST-Schicht beantwortet
  und führt die Anfrage nie aus: `204` mit `Access-Control-Allow-Methods`, `Access-Control-Allow-Headers` und
  `Access-Control-Max-Age`, wenn der Origin, die Methode und **jeder** angefragte Header erlaubt sind; sonst `403` ohne
  jeden `Access-Control-*`-Header.

**Origins** werden genau so geschrieben, wie der Browser sie sendet: Schema, Host und der Port, wenn er nicht der
Standardport ist; kein Pfad, kein abschließender Schrägstrich. `https://shop.example.com` und
`https://www.shop.example.com` sind zwei Origins; ebenso `http://localhost:3000` und `http://localhost:5173`. `null` wird
nie akzeptiert. `*` (jeder Origin) wird nur akzeptiert, solange `AllowCredentials` ausgeschaltet ist, und ist selten
richtig: Es lässt jede Website lesen, was anonyme Anfragen lesen, was ohnehin öffentlich ist, lässt aber auch jede
Website das anonyme Ratenlimit Ihrer Besucher verbrauchen.

**Wann ein Browser einen Preflight sendet.** Bei jedem `POST` mit `Content-Type: application/json` und bei jeder
Anfrage mit einem `Authorization`-Header. Ein `GET` einer gespeicherten Abfrage ohne eigene Header sendet keinen: der
günstigste Cross-Origin-Aufruf, den es gibt.

**Header, nach denen ein Preflight fragen darf** (`AllowedHeaders[]`, ohne Beachtung der Groß- und Kleinschreibung
verglichen): standardmäßig `Authorization`, `Content-Type`, `Accept`, `Accept-Language`, `X-Siteaccess`. Ein Client, der
`If-None-Match`, `Last-Event-ID` oder `X-CSRF-Token` über Origins hinweg sendet, braucht sie zusätzlich:

```ini
AllowedHeaders[]=If-None-Match
AllowedHeaders[]=Last-Event-ID
```

Browser fügen `If-None-Match` ihren eigenen Cache-Revalidierungen ohne Preflight hinzu; nur ein Skript, das ihn selbst
setzt, braucht ihn in der Liste. Bibliotheken, die eigene Header hinzufügen (Tracing-Header wie `traceparent`,
`sentry-trace`), brauchen diese ebenfalls in der Liste, sonst wird der Preflight abgelehnt.

**Je Siteaccess.** CORS-Einstellungen folgen dem Siteaccess, in dem die Anfrage beantwortet wird, sodass ein
öffentlicher Siteaccess den Origin des Shops erlauben kann, während der Bearbeitungs-Siteaccess keinen erlaubt.

## Die Header freigeben, die ein Client braucht

Ohne `ExposedHeaders[]` liest ein Skript auf einem anderen Origin nur die CORS-sicheren Header (`Content-Type`,
`Cache-Control` ...): Es kann die Cache-Tags, den Schema-Hash, das Ratenlimit oder das `ETag` nicht lesen. Listen Sie
auf, was Ihr Client liest:

| Header | Wer ihn liest |
|---|---|
| `X-Exponential-Cache-Tags` | `cacheTags` des SDK, jeder tagbasierte Cache |
| `X-GraphQL-Schema` | `schemaHash` des SDK, Typprüfungen in Builds |
| `X-GraphQL-Cache` | `cacheState` des SDK, Überwachung |
| `X-Request-Id` | Fehlerberichte |
| `ETag` | Ihre eigene Behandlung von `If-None-Match` |
| `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`, `Retry-After` | `rateLimit` und die Wiederholungen des SDK |

## Zugangsdaten und Cookies

Lassen Sie `AllowCredentials=disabled` (der Standard) für Clients, die einen Schlüssel oder ein Token im
`Authorization`-Header senden: Das ist der übliche Fall, und er braucht keine Cookies. `AllowCredentials=enabled` lässt
Browser Cookies bei Cross-Origin-Anfragen senden und behalten, was die Sitzung eines angemeldeten Redakteurs bedeutet:
Dann müssen die Origins exakt sein (kein `*`), und Mutationen mit einer Sitzung brauchen weiterhin das Formular-Token
(`X-CSRF-Token`). Verwenden Sie es nur für ein Bearbeitungswerkzeug auf einem anderen Origin, das sich auf die Sitzung
des Redakteurs stützt.

## Ratenlimits

Zwei voneinander unabhängige Limits können für eine API-Anfrage gelten.

### Das GraphQL-Ratenlimit (`graphql.ini`)

Die Content-REST-API (`/api/content/v1`, `/api/openapi.json`) und die Operationen der Funktionsbereiche zählen gegen
dasselbe Budget wie GraphQL: ein Limit je Identität für alle zusammen.

Ein festes Zeitfenster je Identität, gezählt in kleinen Dateien unter `var/cache/graphql/rate/` mit einer exklusiven
Sperre, sodass jeder PHP-FPM- und Velocity-Worker eines Servers dieselben Anfragen zählt (keine Datenbank, kein
gemeinsamer Speicher).

| Identität | Limit | Standard je `RateLimitWindow` (60 s) |
|---|---|---|
| ein persönlicher API-Schlüssel (je Schlüssel) | `RateLimit` | 600 |
| ein öffentlicher Leseschlüssel (je Schlüssel, alle Besucher zusammen; nicht von `RateLimitPerMinute` gezählt) | `RateLimitPublicKey` | 3000 |
| ein angemeldeter Benutzer mit einem OAuth-Token oder einer Sitzung (je Benutzer) | `RateLimit` | 600 |
| anonym (je IP-Adresse) | `RateLimitAnonymous` | 120 |
| die Konsole | keines | |

`0` schaltet ein Limit aus. Frühe Antworten des Antwort-Cache werden ebenfalls gezählt. Jede Antwort trägt:

```
X-RateLimit-Limit: 120
X-RateLimit-Remaining: 117
X-RateLimit-Reset: 36
```

(`Reset`: Sekunden bis zum Ende des Fensters.) Über dem Limit: `429` mit `Retry-After` und

```json
{"errors":[{"message":"Too many requests: at most 120 in 60 seconds. Try again in 36 seconds.","extensions":{"code":"RATE_LIMITED"}}]}
```

Die Anfrage kostet nichts über das Zählen hinaus: Es wird kein Schema gebaut und keine Abfrage ausgeführt.

### Das Schlüssellimit der REST-Schicht (`rest.ini`)

`[ApiKeySettings] RateLimitPerMinute` (120) begrenzt jeden persönlichen API-Schlüssel je Minute, gezählt in APCu (je
PHP-FPM-Pool oder je Velocity-Server; ohne APCu wird es nicht durchgesetzt, und `oauthadmin/keys` weist darauf hin).
Darüber: `429` `{"error":"rate_limited"}` mit `Retry-After` bis zum Ende der Minute. Frühe Antworten des
GraphQL-Antwort-Cache erreichen diese Prüfung nie. Ein öffentlicher Leseschlüssel wird hier nicht gezählt:
`RateLimitPublicKey` begrenzt ihn.

### Bemessung

| Client | Typische Last | Empfohlen |
|---|---|---|
| SSR-Frontend mit gespeicherten Abfragen, ein Schlüssel | einige Anfragen je Seitenaufruf, meist `HIT` | `RateLimit` = erwartete Spitze je Minute × 2; erwägen Sie einen öffentlichen Leseschlüssel mit eigenem Budget |
| statischer Build, der 20 000 Einträge durchläuft, 100 je Anfrage | 200 Anfragen in wenigen Minuten | die Standardlimits genügen; das SDK beachtet `Retry-After` |
| Suchindexer auf Webhooks | eine Anfrage je Ereignis | Standard |
| Browser-SPA, anonym | einige Anfragen je Besucher und Minute | Standard-`RateLimitAnonymous`; stellen Sie sicher, dass die Adresse die des Besuchers ist, nicht die eines Proxys |
| Lasttest | Tausende je Minute | ein eigener Schlüssel mit `RateLimit=0`, nur auf einem Test-Siteaccess |

### Clients, die sich benehmen

- Beachten Sie `Retry-After` (das SDK tut es: `retry: { attempts: 3, baseDelayMs: 250, maxDelayMs: 10000 }`, bei
  Mutationen nie, außer mit `retryMutations: true`).
- Beobachten Sie `X-RateLimit-Remaining` und werden Sie vor `0` langsamer.
- Bündeln Sie: eine Abfrage mit Aliasen statt zehn Anfragen; Cursor-Seiten zu 100 statt zu 25.
- Cachen Sie: gespeicherte Abfragen, `ETag`s, den Cache Ihres Frameworks.

## Der Request Shield

Die Erweiterung `exp_request_shield` (request-shield, eine kleine Web Application Firewall) entscheidet über jede
Anfrage vor dem Kernel: erlaubte Methoden je Pfad, Pfadregeln, Budgets je Besucher, eine JavaScript-Browserprüfung für
verdächtigen Verkehr, der Origin von Formular-POSTs, bekannte Crawler und Adresslisten. Er ist nur aktiv, wenn sein Hook
in `config.php` steht; siehe [Der Request Shield](../funktionen/6.0/request-shield.md) und
[Den Request Shield einrichten](../anleitungen/request-shield.md). Seine vollständige Regelreferenz steht in der
Erweiterung: [exp_request_shield, doc/reference.md](https://github.com/se7enxweb/exp_request_shield/blob/main/doc/reference.md).

Was für API-Clients zählt:

| Mitgelieferte Regel (`exponential.rules`) | Wirkung auf `/api/**` |
|---|---|
| `[EXP-API] api-path **/ezjscore/** /api/**` | eine Browserprüfung kommt dort als JSON: `429` mit dem Header `Request-Shield-Challenge`, nie als HTML-Seite |
| `[EXP-POST] allow POST ... /api/**` | `POST` ist auf der API erlaubt (andere Pfade ohne Formular antworten mit `405`) |
| `[EXP-ORIGIN] post-origin same` | `POST`, `PUT`, `PATCH`, `DELETE` nur von den eigenen Seiten der Website: ein `Origin` (oder `Referer`) einer anderen Website ist `403`; keiner der beiden Header: die Browserprüfung |
| `[EXP-PACE] limit pages 300/min challenge-at 120 ...` | das Tempo eines Besuchers: ab 120 Anfragen pro Minute die Browserprüfung |

Ein Programm führt kein JavaScript aus und kann eine Browserprüfung nicht bestehen. Das SDK meldet sie als
`ExponentialShieldChallengeError` (ein `429` mit `Request-Shield-Challenge`).

## Regeln für API-Clients

Fügen Sie Regeln für die API der Regeldatei der Site hinzu (`settings/request-shield/request-shield.rules` oder die
Datei aus `EXP_REQUEST_SHIELD_RULES`). Die Regeln stammen aus dem Kochbuch der Erweiterung („The REST API“) und erhalten
den Schutz des Shield, während sie Programme durchlassen:

```
method      GET HEAD POST OPTIONS PUT PATCH DELETE
[SITE-REST-METHODS] allow PUT PATCH DELETE /api/**                 # the REST API changes content with PUT, PATCH and DELETE
[SITE-REST-NOCHECK] challenge-exempt /api/**                        # API clients run no JavaScript: never the check, only the pause
[SITE-REST-BUDGET]  limit api 300/min at /api/**                   # the API: 300 requests a minute per client, then 429
[SITE-API-ORIGIN]   post-origin except /api/**                      # browsers of allowed origins and programs post to the API
expect POST /api/graphql header Origin:https://shop.example.com   answered
expect GET /api/graphql?id=articles  times 300   answered
expect GET /api/graphql?id=articles  times 301   429
```

- `challenge-exempt /api/**`: dort nie die Browserprüfung; ein Client, der sein Budget überschreitet, bekommt
  stattdessen `429` mit `Retry-After`, was das SDK beachtet.
- `limit api 300/min at /api/**`: ein eigenes Budget für die API, je Client-Adresse. Halten Sie es für die Clients, die
  Sie erwarten, über den eigenen Ratenlimits der API, sonst lehnt es zuerst ab.
- `post-origin except /api/**`: Cross-Origin-`POST`s an die API werden dann von CORS und den Zugangsdaten entschieden,
  nicht von der Formular-Origin-Regel. Lassen Sie sie weg, wenn nur Seiten desselben Origins und serverseitige
  Programme die API aufrufen: Programme senden kein `Origin`, und der Standard `missing check` des Shield schickt ihnen
  dann die Browserprüfung (setzen Sie `post-origin same missing allow` oder nehmen Sie die API wie gezeigt aus).
- Der Server eines Partners mit fester Adresse kann von den Budgets ausgenommen werden: `exempt 203.0.113.10`.
- `expect`-Zeilen sind Tests, die der Shield beim Laden der Regeln prüft: Behalten Sie sie, sie dokumentieren die
  Absicht.

Prüfen Sie die Regeln, bevor Sie sich auf sie verlassen, mit der Kommandozeile des Shield
(`extension/exp_request_shield/bin/request-shield`, siehe dessen `doc/cli.md`), und beobachten Sie Setup > Request
shield auf Ablehnungen unter `/api/`.

## Hinter einem Proxy oder einem CDN

- **Die Adresse des Clients.** Das anonyme Ratenlimit, das Subscription-Limit je Adresse und die Budgets des Shield
  zählen nach IP-Adresse. Hinter einem Reverse Proxy oder einem CDN konfigurieren Sie die vertrauenswürdigen Proxys
  ([vertrauenswürdige Proxys](../bc/6.0/vertrauenswuerdige-proxys.md)), damit der Kernel die Adresse des Clients nur dann
  aus `X-Forwarded-For` liest, wenn sie von Ihrem Proxy kommt; sonst teilt sich jeder Besucher die Adresse des Proxys
  und dessen Budget.
- **`Authorization`** muss PHP erreichen. Manche Setups (Apache mit FastCGI, Container-Images) verwerfen den Header,
  sofern sie nicht so konfiguriert sind, dass sie ihn weitergeben; ein Schlüssel, der „nichts tut“
  (`currentUser { signedInBy }` antwortet `anonymous`), ist das Symptom.
- **Streams.** Subscriptions brauchen ungepufferte Proxys mit langen Lese-Timeouts (siehe
  [Ereignisse, Webhooks und Subscriptions, „Subscriptions“](ereignisse-und-webhooks.md#subscriptions)).
- **Caching** von API-Antworten an einem CDN: siehe
  [Cache-Tags und Invalidierung, „Ein CDN leeren“](caching-und-invalidierung.md#ein-cdn-leeren).

## Fehlersuche

| Symptom | Ursache | Abhilfe |
|---|---|---|
| Browser: "No 'Access-Control-Allow-Origin' header" | CORS aus, oder der Origin ist nicht exakt aufgeführt | `Cors=enabled`, der exakte Origin; den INI-Cache leeren |
| Preflight `403` | ein angefragter Header oder eine Methode nicht erlaubt | zu `AllowedHeaders[]`/`AllowedMethods[]` hinzufügen (siehe `Access-Control-Request-Headers` des Browsers) |
| funktioniert mit curl, nicht im Browser | CORS (curl ignoriert es) | wie oben |
| `cacheTags` des SDK im Browser leer | Header nicht freigegeben | `ExposedHeaders[]=X-Exponential-Cache-Tags` |
| `429` mit `Request-Shield-Challenge` | die Browserprüfung des Shield auf `/api/` | `challenge-exempt /api/**` |
| `403` bei Cross-Origin-`POST` | `post-origin same` des Shield | `post-origin except /api/**` |
| `429` `RATE_LIMITED` für alle Besucher zugleich | das anonyme Limit zählt die Adresse des Proxys | vertrauenswürdige Proxys |
| `429` `{"error":"rate_limited"}` mit einem Schlüssel | `rest.ini RateLimitPerMinute` (nicht für öffentliche Leseschlüssel) | erhöhen oder auf 0 setzen |
| ein Schlüssel wird ignoriert (anonym) | `Authorization` wird nicht an PHP weitergegeben | den Header durch den Webserver durchreichen |

## Einstellungen

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `rest.ini [CorsSettings] Cors` | `disabled` | |
| `AllowedOrigins[]` | keine | exakte Origins; `*` nur ohne Zugangsdaten |
| `AllowedMethods[]` | `GET POST PUT PATCH DELETE` | Methoden, nach denen ein Preflight fragen darf |
| `AllowedHeaders[]` | `Authorization Content-Type Accept Accept-Language X-Siteaccess` | Header, nach denen ein Preflight fragen darf |
| `ExposedHeaders[]` | keine | Header, die ein Skript lesen darf |
| `MaxAge` | `600` | Sekunden, die ein Browser einen Preflight behält; 0 keine |
| `AllowCredentials` | `disabled` | Cookies bei Cross-Origin-Anfragen |
| `graphql.ini [GraphQLSettings] RateLimit` / `RateLimitAnonymous` / `RateLimitPublicKey` / `RateLimitWindow` | 600 / 120 / 3000 / 60 | |
| `rest.ini [ApiKeySettings] RateLimitPerMinute` | `120` | je Schlüssel außer öffentlichen Leseschlüsseln, APCu |
| Regeln des Request Shield | `exponential.rules` + die Datei der Site | siehe die Referenz der Erweiterung |

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Authentifizierung](authentifizierung.md) · [Betrieb](betrieb.md)
- [CORS für die REST-API](../bc/6.0/cors-fuer-die-rest-api.md) · [Der Request Shield](../funktionen/6.0/request-shield.md) ·
  [Upgrade auf 6.0.15: der Request Shield](../bc/6.0/request-shield.md)
