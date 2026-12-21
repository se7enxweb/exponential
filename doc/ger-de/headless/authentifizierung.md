# Authentifizierung: anonyme Anfragen, Schlüssel, Token und Sessions

**Was das ist.** Wie eine Anfrage an die GraphQL-API mitteilt, wer sie ist, was jede Art von Zugangsdaten darf, wie
Schlüssel angelegt, beschränkt, rotiert und widerrufen werden, welche Rollen und Richtlinien ein Benutzer braucht und
wie Sie das alles sicher halten.

**Wann Sie es verwenden.** Bevor Sie einem Client Zugriff geben; wenn Sie zwischen anonymem Zugriff, einem
öffentlichen Leseschlüssel, einem Server-Schlüssel und OAuth wählen; wenn eine Anfrage mit `401`, `403` oder
`FORBIDDEN` antwortet; wenn Sie die Rotation von Schlüsseln planen.

**Kurzes Beispiel**: dieselbe Query anonym und mit einem persönlichen API-Schlüssel.

```bash
EXP=https://www.example.com
# anonym: läuft als der anonyme Benutzer des Siteaccess
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' -d '{"query":"{ currentUser { name anonymous signedInBy } }"}'
# {"data":{"currentUser":{"name":"Anonymous User","anonymous":true,"signedInBy":"anonymous"}}, ...}

# ein Schlüssel: läuft als der Besitzer des Schlüssels
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' -H "Authorization: Bearer $EXPONENTIAL_API_KEY" \
  -d '{"query":"{ currentUser { login anonymous signedInBy } }"}'
# {"data":{"currentUser":{"login":"frontend","anonymous":false,"signedInBy":"apikey"}}, ...}
```

## Inhalt

1. [Das Modell: Jede Anfrage ist ein Benutzer](#das-modell-jede-anfrage-ist-ein-benutzer)
2. [Welche Zugangsdaten für welchen Client](#welche-zugangsdaten-für-welchen-client)
3. [Anonymer Zugriff](#anonymer-zugriff)
4. [Persönliche API-Schlüssel](#persönliche-api-schlüssel)
5. [Scopes](#scopes)
6. [Auf Siteaccesses beschränkte Schlüssel](#auf-siteaccesses-beschränkte-schlüssel)
7. [Auf Klassen und Sektionen beschränkte Schlüssel](#auf-klassen-und-sektionen-beschränkte-schlüssel)
8. [Öffentliche Leseschlüssel](#öffentliche-leseschlüssel)
9. [Schlüssel anlegen](#schlüssel-anlegen)
10. [Schlüssel rotieren](#schlüssel-rotieren)
11. [Schlüssel widerrufen und auf Vorfälle reagieren](#schlüssel-widerrufen-und-auf-vorfälle-reagieren)
12. [OAuth-Token](#oauth-token)
13. [Die Session der Administration](#die-session-der-administration)
14. [Benötigte Rollen und Richtlinien](#benötigte-rollen-und-richtlinien)
15. [Was geschieht, wenn Zugangsdaten abgewiesen werden](#was-geschieht-wenn-zugangsdaten-abgewiesen-werden)
16. [Sicherheitshinweise](#sicherheitshinweise)
17. [Einstellungen](#einstellungen)

## Das Modell: Jede Anfrage ist ein Benutzer

Die API hat kein eigenes Berechtigungssystem. Jede Anfrage läuft als ein Benutzer der Installation, und dessen Rollen,
Richtlinien und Einschränkungen entscheiden, was sie liest und ändert, genau wie in der Weboberfläche. Zugangsdaten
sagen nur, **welcher Benutzer** und, bei Schlüsseln, **welcher Teil der Rechte des Benutzers** (die Scopes).

| `currentUser { signedInBy }` | Wie sich die Anfrage angemeldet hat | Header |
|---|---|---|
| `anonymous` | gar nicht | keiner |
| `apikey` | mit einem persönlichen API-Schlüssel | `Authorization: Bearer expk_<12>_<40>` |
| `token` | mit einem OAuth-Access-Token der REST-Schicht | `Authorization: Bearer <token>` (oder `OAuth <token>`) |
| `session` | mit der Browser-Session der Administration | das Session-Cookie (Playground, `/graphql/query`) |
| `console` | `./console exp:graphql:query --as=<login>` | keiner |

API-Schlüssel werden **nur aus dem Header `Authorization`** gelesen. Ein Schlüssel, der als `api_key`, `access_token`
oder `oauth_token` im Query-String oder im Body gesendet wird, wird abgewiesen, ohne nachgeschlagen zu werden (er
würde in Zugriffslogs landen); die Abweisung wird mit dem Grund `transport` protokolliert. OAuth-Access-Token folgen
den eigenen Regeln der REST-Schicht: `rest.ini [OAuthSettings] AllowTokenInBody` (standardmäßig eingeschaltet)
akzeptiert `oauth_token` auch im Body eines POST, `AllowTokenInQuery` (standardmäßig ausgeschaltet) in der Adresse.
Senden Sie Token trotzdem im Header.

## Welche Zugangsdaten für welchen Client

| Client | Zugangsdaten | Scope | Warum |
|---|---|---|---|
| Öffentliche, im Browser gerenderte Seiten, wenige Anfragen | keine (anonym) | | die Rolle *Anonymous* entscheidet bereits, was Besucher lesen dürfen |
| Ein Browser-Frontend mit viel Verkehr, das ein eigenes Budget möchte | ein **öffentlicher Leseschlüssel** | `graphql:read`, beschränkt auf den Siteaccess des Frontends | eigenes Ratenlimit und eigene Audit-Spur; sicher auszuliefern, weil er nur lesen kann, was sein nur lesender Besitzer lesen darf |
| Ein serverseitiger Renderer, ein statischer Build, ein Suchindexer | ein persönlicher API-Schlüssel eines eigens dafür angelegten Benutzers | `graphql:read` | läuft auf Ihrem Server; kann unveröffentlichte Teile nur lesen, wenn sein Besitzer das darf |
| Ein Importer, ein Synchronisationsjob, ein Redaktionswerkzeug | ein persönlicher API-Schlüssel eines eigens dafür angelegten Benutzers | `graphql:read,graphql:write` | Mutationen brauchen `graphql:write`; geben Sie dem Besitzer nur die Richtlinien, die der Job braucht |
| Eine mobile oder Desktop-App, bei der sich jede Person anmeldet | ein OAuth-Token (Authorization Code mit PKCE) | die Rechte der Person | jede Person handelt als sie selbst; Token laufen ab und werden erneuert |
| Ein Werkzeug eines Redakteurs innerhalb der Administration | die Session | | der Playground und `/graphql/query` |
| Ein Webhook-Empfänger, der mehr Daten braucht | das Ereignis selbst oder `Payload=query` mit `QueryUser` | | der Server führt eine Persisted Query als dieser Benutzer aus und sendet die Antwort |

**Legen Sie niemals einen Schlüssel, der schreiben kann, oder einen Schlüssel, dessen Besitzer unveröffentlichte
Inhalte lesen darf, in Code ab, der in einem Browser oder in einem App-Paket läuft.** Dort kann ihn jeder lesen. Der
einzige Schlüssel, der zum Ausliefern gedacht ist, ist ein öffentlicher Leseschlüssel.

## Anonymer Zugriff

Eine Anfrage ohne `Authorization` läuft als der anonyme Benutzer (`site.ini [UserSettings] AnonymousUserID`), mit der
Rolle *Anonymous*, wie sie in diesem Siteaccess zugewiesen ist. Diese Rolle liest üblicherweise die öffentlichen
Sektionen der Website.

- Queries: alles, was *Anonymous* lesen darf; der Rest ist `null` oder fehlt.
- Introspection: standardmäßig erlaubt (`Introspection=enabled`): Anonyme Anfragen lesen den öffentlichen Vertrag, nur die
  Klassen und Felder, die *Anonymous* lesen darf, und nie die internen Klassen. Mit `Introspection=signed-in` abweisen.
- Mutationen: abgewiesen (`FORBIDDEN` "Sign in to change content."), es sei denn, `AnonymousMutations=enabled` ist
  gesetzt (ein Gästebuch; die Richtlinien von *Anonymous* entscheiden weiterhin), oder jedes Wurzelfeld der Mutation
  ist eines, das eine Schema-Erweiterung für anonyme Aufrufer öffnet
  (`expGraphQLMutationExtension::anonymousMutationFields()`).
- Subscriptions: abgewiesen, es sei denn, `AnonymousSubscriptions=enabled` ist gesetzt.
- Ratenlimit: `RateLimitAnonymous` (120 je 60 s) **je IP-Adresse**. Hinter einem Proxy oder einem CDN stellen Sie
  sicher, dass der Kernel die Adresse des Clients sieht ([vertrauenswürdige Proxys](../bc/6.0/vertrauenswuerdige-proxys.md)),
  sonst teilen sich alle Besucher ein Budget.
- Response-Cache: Anonyme Antworten von Persisted Queries werden von allen anonymen Besuchern geteilt und ausgeliefert,
  bevor der Kernel startet.
- `PersistedQueriesOnly=anonymous` beschränkt anonyme Clients auf die Queries, die Sie persistiert haben: Niemand kann
  eigene teure Queries senden.

## Persönliche API-Schlüssel

Ein persönlicher API-Schlüssel gehört einem Benutzer und handelt als dieser Benutzer, beschränkt auf seine Scopes:

```
expk_du8hrkekh7wy_Ab3dEf6hIj9kLm2nOp5qRs8tUv1wXy4zAb7cDe0f
└─┬┘ └────┬─────┘ └──────────────────┬───────────────────┘
prefix  12 lower-case                40 letters and digits:
        letters/digits:              the secret, never stored
        the key's id                 (only an HMAC-SHA-256 with a salt of its own)
```

- 58 Zeichen. Die Seite oder der Befehl, der ihn anlegt, zeigt ihn **einmal**; er wird nie in lesbarer Form
  gespeichert.
- Er hat einen Namen, Scopes, optionale Siteaccesses, ein Ablaufdatum (`rest.ini [ApiKeySettings] ExpiryChoices[]`:
  7, 30, 90, 365 Tage oder keines, wo `MaxExpiryDays=0` gilt) und hält fest, wann und von welcher Adresse er zuletzt
  verwendet wurde (höchstens einmal pro Minute, `LastUsedInterval`).
- Er wird bei jeder Anfrage geprüft: wohlgeformt, bekannt, das Geheimnis stimmt (in konstanter Zeit), nicht
  widerrufen, nicht abgelaufen, der Besitzer aktiviert und nicht durch fehlgeschlagene Anmeldungen gesperrt, der
  Siteaccess erlaubt, unter seinem Ratenlimit; dann der Scope der Route und dass der Besitzer die Richtlinie des Scopes
  **noch** besitzt.
- Er wird in der Tabelle `expapikey` gespeichert (`id`, `user_id`, `name`, `key_prefix`, `secret_hash`, `salt`,
  `scopes`, `created`, `created_by`, `expires`, `last_used`, `last_ip`, `revoked`, `revoked_by`).

Die vollständige Anleitung zu Schlüsseln, einschließlich der Benutzerseiten und der REST-Routen, ist
[Persönliche API-Schlüssel](../anleitungen/api-schluessel.md).

## Scopes

Ein Scope benennt eine Richtlinie, die der Besitzer braucht (`rest.ini [ApiKeySettings] Scopes[]`), geprüft beim
Anlegen des Schlüssels und erneut bei jeder Anfrage. Die Scopes der GraphQL-API:

| Scope | Braucht die Richtlinie | Erlaubt |
|---|---|---|
| `graphql:read` | `content/read` | Queries unter `/api/graphql`, Subscriptions unter `/api/graphql/subscribe`; die Content-REST-API (`/api/content/v1`), `/api/openapi.json`, `/api/graphql/schema.graphql` und die lesenden Operationen der Funktionsbereiche |
| `graphql:write` | `content/edit` | Mutationen (zusammen mit `graphql:read`, das die Route braucht), die schreibenden Operationen der Funktionsbereiche und ihre Uploads; jede Mutation prüft weiterhin die Richtlinien des Besitzers für die Inhalte, die sie ändert |

Die Route `/api/graphql` braucht `graphql:read` (`RouteScopes[expGraphQLRestController_query]`); ein Schlüssel ohne
diesen Scope antwortet mit `403` `insufficient_scope`, bevor GraphQL läuft. Eine Mutation mit einem Schlüssel ohne
`graphql:write` antwortet mit `FORBIDDEN` ("The API key has no scope graphql:write."). Andere Scopes (`read`,
`publish`, `edit`, `remove`, `help`, `migration:read`, `cache` mit `setup/managecache` für `cache.purge`, `webhooks`
mit `webhook/manage` oder `graphql/administrate` für die Änderungen des Bereichs `webhooks`) gehören zu anderen
REST-Routen und Operationen; geben Sie einem Schlüssel nur die Scopes, die sein Client braucht. Eine Route kann
mehrere Scopes zur Wahl annehmen: `RouteScopes[...]=read|graphql:read`.

## Auf Siteaccesses beschränkte Schlüssel

Ein Schlüssel kann auf Siteaccesses beschränkt werden: Er wird dann in jedem anderen Siteaccess abgewiesen
(`401 invalid_token`, Audit-Grund `siteaccess`), ob dieser über den Host oder über `X-Siteaccess` gewählt wird.
Verwenden Sie das, damit ein Frontend-Schlüssel niemals im Redaktions-Siteaccess lesen kann, in dem mehr Inhalte
sichtbar sein können.

```bash
./console exp:graphql:keys --create --for=frontend --scope=graphql:read --key-siteaccess=site,site_de --apply
```

Die Beschränkung wird als Einträge `siteaccess:<name>` in der Spalte `scopes` des Schlüssels gespeichert und beim
Anlegen des Schlüssels festgelegt: Um sie zu ändern, legen Sie einen neuen Schlüssel an und widerrufen den alten. Der
Response-Cache bewahrt die Beschränkung zusammen mit gemerkten Zugangsdaten auf, sodass eine frühe Antwort einem
beschränkten Schlüssel niemals eine Antwort ausliefert, die in einem anderen Siteaccess entstanden ist.

## Auf Klassen und Sektionen beschränkte Schlüssel

Ein Schlüssel kann auch auf Inhaltsklassen und Sektionen beschränkt werden. Er handelt dann als sein Besitzer,
eingeschränkt auf diese: Jede Prüfung des Moduls `content`, deren Richtlinien die Limitierungen Class und Section haben
(`read`, `versionread`, `create`, `edit`, `publish`, `remove`, `hide`, `manage_locations`, `translate`, `diff`,
`view_embed`, `versionremove`, `pdf`), behält nur, was innerhalb der Klassen und Sektionen des Schlüssels liegt. Die
eigenen Limitierungen des Besitzers (Teilbaum, Knoten, Besitzer, Zustände) bleiben; ein Schlüssel erreicht nie mehr als
sein Besitzer.

Die Regel gilt überall, wo der Schlüssel verwendet wird: in der Content-REST-API, in GraphQL und im Vertrag, den der
Schlüssel liest. Das OpenAPI-Dokument, die SDL und `contentClasses` eines solchen Schlüssels listen nur seine Klassen,
sodass ein damit generierter Client nur diese kennt.

```bash
./console exp:graphql:keys --create --for=newsroom --scope=graphql:read --key-class=article,image --key-section=1 --apply
```

Auf der Seite **API-Zugang** (`/apikey/list`) wählt der Besitzer Klassen und Sektionen im Formular, das den Schlüssel
anlegt; keine Auswahl bedeutet jede Klasse und Sektion, die der Besitzer lesen darf. Die Beschränkung wird als Einträge
`class:<identifier>` und `section:<id>` in der Spalte `scopes` des Schlüssels gespeichert und beim Anlegen festgelegt.
Gecachte Antworten bleiben getrennt: Die Rechte, nach denen ein Cache unterscheidet, enthalten die Beschränkung des
Schlüssels.

## Öffentliche Leseschlüssel

Ein öffentlicher Leseschlüssel ist die einzige Art von Schlüssel, die dafür entworfen ist, in einem Browser oder einer
App ausgeliefert zu werden. Der Kernel weigert sich, einen anzulegen, es sei denn:

- sein **einziger** Scope ist `graphql:read`: Er kann nur lesen (GraphQL-Queries und -Subscriptions, die
  Content-REST-API, das OpenAPI-Dokument und die SDL, die lesenden Operationen der Funktionsbereiche); er kann niemals
  eine Mutation senden oder schreiben;
- er ist auf **mindestens einen Siteaccess** beschränkt;
- sein **Besitzer liest nur**: kein `content/create`, `content/edit` oder `content/remove` irgendeiner Art. Legen Sie
  einen eigenen Benutzer an (zum Beispiel `frontend-reader`), dessen Rollen `content/read` für das gewähren, was die
  Öffentlichkeit sehen darf, und sonst nichts. Eine später zugewiesene Rolle wird nicht erneut geprüft: Halten Sie
  dieses Konto nur lesend.

Er hat ein eigenes Ratenlimit, `RateLimitPublicKey` (3000 je `RateLimitWindow`), das sich alle Besucher des Frontends
teilen, statt dass die Adresse jedes Besuchers unter `RateLimitAnonymous` zählt.

Am kürzesten ist ein einziger Befehl, der auch den Besitzer anlegt: `exp:graphql:public-key` legt die Rolle
"GraphQL public reader" an (`content/read`, wie der anonyme Benutzer der Siteaccesses liest, und `apikey/create` mit
dem Scope `graphql:read`; kein `user/login`), die versteckte Benutzergruppe "GraphQL public readers" mit dem Benutzer
`graphql-public` darin und dann den Schlüssel, der einmal angezeigt wird. Erneut ausgeführt, verwendet er sie wieder.

```bash
./console exp:graphql:public-key --siteaccess=site                     # was angelegt würde
./console exp:graphql:public-key --siteaccess=site,site_de --name='Shop front end' --apply
./console exp:graphql:public-key --list
./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply
# mit einem eigenen Besitzer:
./console exp:graphql:keys --create --for=frontend-reader --scope=graphql:read --key-siteaccess=site --public --apply
# oder beim Einschalten der API:
./console exp:graphql:enable --siteaccess=site --key-for=frontend-reader --key-public --apply
```

Ein öffentlicher Leseschlüssel wird vom eigenen Schlüssel-Limit der REST-Schicht (`rest.ini [ApiKeySettings]
RateLimitPerMinute`, das jeder andere Schlüssel hat) nicht gezählt: `RateLimitPublicKey` allein begrenzt ihn, bei frühen
Antworten des Response-Cache ebenso wie bei Anfragen, die den Kernel erreichen.

Ein öffentlicher Leseschlüssel ist in einem Sinn dennoch ein Geheimnis: Wer ihn kopiert, erhält das Budget Ihres
Frontends. Widerrufen und ersetzen Sie ihn, wenn er missbraucht wird; das Frontend braucht dann ein Deployment mit dem
neuen Schlüssel.

## Schlüssel anlegen

| Wo | Wer | Wie |
|---|---|---|
| Die Benutzerseite **API-Zugang** (`/apikey/list`, verlinkt unter **Mein Konto**) | der Benutzer, mit der Richtlinie `apikey/create` | Name, Scopes (nur jene, die die Rechte des Benutzers erlauben), Siteaccesses, Lebensdauer; einmal angezeigt |
| Die Konsole | ein Betreiber | `./console exp:graphql:keys --create --for=<login> --name='...' --scope=graphql:read[,graphql:write] [--key-siteaccess=a,b] [--key-class=a,b] [--key-section=1,2] [--public] [--days=90] --apply` |
| Beim Einschalten | ein Betreiber | `./console exp:graphql:enable --siteaccess=site --key-for=<login> [--key-name='...'] [--key-limited] [--key-public] [--scope=...] [--days=...] --apply` |
| Ein öffentlicher Leseschlüssel mit seinem Besitzer | ein Betreiber | `./console exp:graphql:public-key --siteaccess=site[,site_de] [--name='...'] [--new] [--days=...] --apply` |
| Setup > GraphQL | ein Administrator mit `graphql/administrate` | führt die API-Schlüssel jedes Benutzers auf |
| Setup > oAuth-Verwaltung > API-Schlüssel (`/oauthadmin/keys`) | `oauthadmin/*` | jeder Schlüssel jedes Benutzers: filtern, suchen, widerrufen |

Ohne `--apply` zeigt die Konsole nur, was sie tun würde. `--days` nimmt einen Wert aus `ExpiryChoices[]` (Standard
90). Ein Benutzer kann höchstens `MaxKeysPerUser` (10) aktive Schlüssel haben. Anlegen und Widerrufen werden im Audit
festgehalten (`access.apikey.create`, `access.apikey.revoke`).

```bash
./console exp:graphql:keys                                    # jeder Schlüssel mit einem GraphQL-Scope
./console exp:graphql:keys --list --format=json
./console exp:graphql:keys --create --for=indexer --name='Search indexer' --scope=graphql:read --days=365 --apply
./console exp:graphql:keys --create --for=importer --name='Product import' --scope=graphql:read,graphql:write --days=30 --apply
```

Bewahren Sie den Schlüssel dort auf, wo Ihre Plattform Geheimnisse aufbewahrt (eine Umgebungsvariable aus einem
Secret Manager, niemals eine Datei im Repository), und benennen Sie ihn nach seinem Zweck (`EXPONENTIAL_API_KEY`,
`EXPONENTIAL_WRITE_KEY`).

## Schlüssel rotieren

Rotieren Sie jeden Schlüssel nach einem Plan, der kürzer ist als seine Lebensdauer, und sofort, wenn er
möglicherweise abgeflossen ist. Rotation ohne Ausfallzeit:

1. Legen Sie einen zweiten Schlüssel mit demselben Besitzer, denselben Scopes und denselben Siteaccesses an
   (`--create ... --apply`).
2. Legen Sie den neuen Schlüssel im Secret Store des Programms ab und führen Sie ein Deployment durch.
3. Prüfen Sie, dass der neue Schlüssel verwendet wird: `./console exp:graphql:keys --list` zeigt seine Zeit der
   **letzten Verwendung**; die des alten Schlüssels bewegt sich nicht mehr.
4. Widerrufen Sie den alten Schlüssel: `./console exp:graphql:keys --revoke=expk_<old id> --apply`.

| Schlüssel | Empfohlene Lebensdauer | Rotation |
|---|---|---|
| öffentlicher Leseschlüssel | 365 Tage | jährlich, mit einem Deployment des Frontends |
| Server-Leseschlüssel (SSR, Builds) | 90 Tage | alle 60 bis 80 Tage |
| schreibender Schlüssel (Importe) | 30 Tage | alle 20 bis 25 Tage oder je Migrationsprojekt |
| das Werkzeug einer Person | 7 bis 30 Tage | wenn die Aufgabe erledigt ist |

Ein Schlüssel, der sich seinem Ende nähert, zeigt **Läuft bald ab** (sieben Tage vorher) auf der Seite API-Zugang und
in der Administration. Automatisieren Sie die Erinnerung: `exp:graphql:keys --list --format=json` liefert das
Ablaufdatum jedes Schlüssels.

Das Rotieren des geheimen Schlüssels der Installation (`EXP_SECRET_KEY` oder `var/secrets/exp_secret.key`) berührt
API-Schlüssel **nicht**; es beendet jedes Vorschau-Token und jedes im Geheimnisspeicher gespeicherte Geheimnis
(Signaturgeheimnisse von Webhooks eingeschlossen).

## Schlüssel widerrufen und auf Vorfälle reagieren

```bash
./console exp:graphql:keys --revoke=expk_du8hrkekh7wy --apply      # nach Präfix (oder nach ID)
```

Ein widerrufener Schlüssel wird ab der nächsten Anfrage abgewiesen, auf jedem Server: Die REST-Schicht liest die
Tabelle bei jeder Anfrage. Der Zugangsdaten-Cache des Response-Cache vergisst einen Schlüssel sofort, wenn sich ein
Schlüssel ändert, sodass ihn auch keine frühe Antwort mehr bedient. Ein widerrufener Schlüssel bleibt als
**Widerrufen** aufgeführt und kann nicht wieder gültig gemacht werden.

Wenn ein Schlüssel abgeflossen ist:

1. Widerrufen Sie ihn sofort.
2. Lesen Sie nach, was er getan hat: Das Audit (Setup > Audit-Trail) hält die erste Verwendung
   (`access.apikey.use`), Abweisungen (`access.apikey.use.failed` mit dem Grund) und jede Mutation
   (`content.graphql.mutation`) mit dem Schlüssel fest.
3. Legen Sie einen neuen Schlüssel an und führen Sie ein Deployment durch.
4. Wenn er schreiben konnte, prüfen Sie die Inhalte, die er geändert hat (das Audit nennt die Objekte), und stellen
   Sie bei Bedarf Versionen wieder her.

## OAuth-Token

Für Apps, bei denen sich Personen anmelden, stellt der OAuth-Server der REST-Schicht Token aus:

```text
GET  /oauth/authorize?client_id=...&redirect_uri=...&response_type=code&state=<random>
     &code_challenge=<BASE64URL(SHA256(verifier))>&code_challenge_method=S256
-> 302 <redirect_uri>?code=<code>&state=<random>

POST /api/auth/v1/oauth/token
     grant_type=authorization_code&client_id=...&code=<code>&redirect_uri=...&code_verifier=<verifier>
-> {"access_token": "...", "refresh_token": "...", "expires_in": 3600}
```

Senden Sie das Access-Token als `Authorization: Bearer <token>`. Es läuft nach `rest.ini [OAuthSettings] TokenTTL` ab
(standardmäßig eine Stunde); erneuern Sie es mit `grant_type=refresh_token`. Registrieren Sie die App unter
**Setup > oAuth-Verwaltung > Anwendungen**. PKCE und `state` sind in
[PKCE und state für den OAuth-Server](../bc/6.0/oauth-pkce-und-state.md) beschrieben. Eine Mobil-, Desktop- oder
Browser-App ist ein **öffentlicher Client** ohne Geheimnis, mit mehreren Redirect-URIs, Discovery unter
`/.well-known/oauth-authorization-server` und Rotation der Refresh-Token: [OAuth für Apps](oauth-fuer-apps.md).

Mit dem SDK:

```ts
import { bearerToken, createClient } from '@exponentialcms/client';

const client = createClient({
  url: 'https://www.example.com',
  auth: bearerToken(() => session.accessToken, async () => session.refresh()),   // nach einem 401 einmal erneuert
});
```

## Die Session der Administration

Der Playground unter **Setup > GraphQL** und der Session-Endpunkt `POST /graphql/query` laufen mit der Browser-Session
eines angemeldeten Redakteurs (Richtlinien `graphql/playground` und `graphql/query`). Queries brauchen nichts weiter;
Mutationen brauchen das Formular-Token der Session im Header `X-CSRF-Token` (oder im Formularfeld `ezxform_token`),
damit eine Seite einer anderen Website den Browser des Redakteurs keine Inhalte ändern lassen kann. Der
Session-Endpunkt akzeptiert immer Ad-hoc-Queries, auch dort, wo `PersistedQueriesOnly` gesetzt ist.

## Benötigte Rollen und Richtlinien

| Wer | Richtlinien |
|---|---|
| Der anonyme Benutzer | `content/read` für das, was die Öffentlichkeit sehen darf (die Rolle *Anonymous*) |
| Der Besitzer eines Leseschlüssels | `content/read` (beschränkt auf die Sektionen oder Teilbäume, die der Client sehen darf) und `apikey/create`, um auf der Benutzerseite Schlüssel anzulegen |
| Der Besitzer eines öffentlichen Leseschlüssels | das oben Genannte und **kein** `content/create`, `content/edit`, `content/remove` |
| Der Besitzer eines schreibenden Schlüssels | `content/read`, `content/edit`; `content/create` für die Klassen und Orte, an denen er anlegt; `content/publish`, wo der Workflow es verlangt; `content/remove` zum Löschen; `content/hide` zum Verbergen und Anzeigen; für ein Verschieben `content/edit` und `content/remove` am alten Ort und `content/create` am neuen; `section/assign`, `state/assign`, `content/restore` für diese Mutationen; `content/versionread`, um Entwürfe anderer zu lesen |
| Ein Redakteur, der den Playground verwendet | `graphql/playground`, `graphql/query` |
| Ein Administrator der API | `graphql/administrate` (Schalter, Cache, Persisted Queries, Schlüssel unter Setup > GraphQL; schließt die Webhooks ein) |
| Wer die Webhooks sieht oder verwaltet | `webhook/read`, `webhook/manage` ([webhook-richtlinien](../bc/6.0/webhook-richtlinien.md)) |
| Ein Bearbeiter von Entwürfen über die API (`DraftEditing=enabled`) | `content/edit` auf den Inhalt des Entwurfs; für `updateDraft` und `discardDraft` nichts weiter |
| Ein Bearbeiter von Layouts über die API (`LayoutEditor=enabled`) | `explayouts_ui_api/edit` (`layoutDraft`, die Layout-Mutationen, Layout-Vorschau-Token) |
| Ein Programm, das Caches leert (Bereich `cache`) | `setup/managecache` (Schlüssel-Scope `cache`) |
| Wer eine OAuth-App autorisieren darf | `oauth/authorize` ([oauth-autorisierungsrichtlinie](../bc/6.0/oauth-autorisierungsrichtlinie.md)) |
| Die Migrations-Queries | `migration/read` |
| Wer überhaupt Schlüssel anlegen darf | `apikey/create` (mit einer Einschränkung `Scope`, die die erlaubten Scopes aufführt); in einer neuen Installation hat keine Rolle diese Richtlinie |

Gewähren Sie die engste Einschränkung, die funktioniert: eine Teilbaum-Einschränkung für einen Schlüssel, der nur den
Blog liest, eine Klassen-Einschränkung für einen Schlüssel, der nur Produkte anlegt. Ein Schlüssel erhält niemals ein
Recht, das sein Besitzer nicht besitzt.

## Was geschieht, wenn Zugangsdaten abgewiesen werden

| Situation | Antwort | Audit (Grund in `access.apikey.use.failed`) |
|---|---|---|
| Schlüssel fehlerhaft aufgebaut | `401` `{"error":"invalid_token"}` | `malformed` |
| Schlüssel unbekannt | `401 invalid_token` | `unknown` |
| Geheimnis falsch | `401 invalid_token` | `secret` |
| Schlüssel widerrufen | `401 invalid_token` | `revoked` |
| Schlüssel abgelaufen | `401 expired_token` | `expired` |
| Besitzer deaktiviert, anonym oder nach fehlgeschlagenen Anmeldungen gesperrt | `401 invalid_token` | `owner` |
| Schlüssel auf andere Siteaccesses beschränkt | `401 invalid_token` | `siteaccess` |
| Schlüssel über `RateLimitPerMinute` (kein öffentlicher Leseschlüssel) | `429 rate_limited` (mit `Retry-After`) | `rate_limited` (einmal pro Minute) |
| Schlüssel im Query-String oder Body gesendet | `401 invalid_token` | `transport` |
| Schlüssel ohne `graphql:read` | `403 insufficient_scope` | `scope` |
| Besitzer hat `content/read` verloren | `403 insufficient_scope` | `policy` |
| Schlüssel abgeschaltet (`ApiKeys=disabled`) | `401 invalid_token` | |
| OAuth-Token abgelaufen | `401 expired_token` | |
| GraphQL-Ratenlimit | `429` `RATE_LIMITED` (GraphQL-Fehler-Body) | |
| Mutation ohne `graphql:write` | `200` `FORBIDDEN` | `content.graphql.mutation.failed`, Grund `scope` |

`bearerToken(..., refresh)` des SDK erneuert nach einem `401` einmal; ein `apiKey()`-Client meldet
`ExponentialHttpError` mit dem Status `401`: Korrigieren Sie den Schlüssel, wiederholen Sie die Anfrage nicht.

## Sicherheitshinweise

- **Ein Schlüssel je Client und Umgebung.** Teilen Sie niemals einen Schlüssel zwischen Staging und Produktion oder
  zwischen zwei Programmen.
- **Eigene Benutzer.** Schlüssel gehören Dienstbenutzern (`frontend-reader`, `indexer`, `importer`), nicht Personen.
  Wenn eine Person geht, dürfen ihre Schlüssel Ihre Website nicht betreiben.
- **Kleinster Scope, engste Richtlinie, kürzeste Lebensdauer.** `graphql:write` nur für Programme, die schreiben.
- **Beschränken Sie Frontend-Schlüssel auf den Frontend-Siteaccess.** Ein Redaktions-Siteaccess kann mehr Inhalte
  zeigen.
- **Niemals in URLs, Logs oder im Repository.** Der Kernel weist Schlüssel in Query-Strings ab; halten Sie sie aus
  Ihren eigenen Logs heraus (maskieren Sie `Authorization` beim Protokollieren von Anfragen, wie es die Middleware des
  SDK ermöglicht).
- **Nur HTTPS.** Einen Schlüssel oder ein Token über einfaches HTTP kann jeder auf dem Weg mitlesen.
- **Nur lesender öffentlicher Siteaccess.** Für einen Siteaccess, der nur Besucher bedient, `MutationsEnabled=disabled`
  (`./console exp:graphql:disable --siteaccess=<name> --mutations --apply`).
- **Beschränken Sie anonyme Clients auf Ihre Queries** mit `PersistedQueriesOnly=anonymous`.
- **Entscheiden Sie über die Introspection**: Der Standard `Introspection=enabled` zeigt anonymen Anfragen den
  öffentlichen Vertrag (die Klassen, die *Anonymous* lesen darf); `Introspection=signed-in` behält das Schema angemeldeten
  Anfragen vor.
- **Lassen Sie `Debug=disabled`** in der Produktion: Die Debug-Ausgabe enthält Pfade und Code.
- **Beobachten Sie das Audit.** Abweisungen mit dem Grund `secret` oder `unknown` von einer Adresse bedeuten, dass
  jemand rät.
- **Mutationen werden je Benutzer auditiert**: Ein Schlüssel je Programm sorgt dafür, dass das Audit sagt, welches
  Programm was geändert hat.

## Einstellungen

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `rest.ini [ApiKeySettings] ApiKeys` | `enabled` | ob Schlüssel überhaupt akzeptiert und angelegt werden |
| `ExpiryChoices[]` | 7, 30, 90, 365, 0 | angebotene Lebensdauern (0: nie; nur mit `MaxExpiryDays=0`) |
| `DefaultExpiryDays` / `MaxExpiryDays` | 90 / 365 | |
| `MaxKeysPerUser` | 10 | aktive Schlüssel je Benutzer; 0 keine Begrenzung |
| `LastUsedInterval` | 60 | Sekunden zwischen Schreibvorgängen der letzten Verwendung |
| `RateLimitPerMinute` | 120 | je Schlüssel außer öffentlichen Leseschlüsseln, in APCu; 0 keine Begrenzung |
| `Scopes[graphql:read]`, `Scopes[graphql:write]` | `content/read`, `content/edit` | die Richtlinie hinter jedem Scope |
| `RouteScopes[expGraphQLRestController_query]`, `[..._subscribe]` | `graphql:read` | der Scope, den die Routen brauchen |
| `RouteScopes[expContentApiRestController_*]` | `read\|graphql:read` | die Content-REST-API: ein Wert kann mehrere Scopes durch `\|` getrennt nennen, der Schlüssel braucht einen davon |
| `graphql.ini [GraphQLSettings] Introspection` | `signed-in` | wer das Schema lesen darf |
| `AnonymousMutations` / `AnonymousSubscriptions` | `disabled` | |
| `RateLimit` / `RateLimitAnonymous` / `RateLimitPublicKey` / `RateLimitWindow` | 600 / 120 / 3000 / 60 | |
| `CredentialCacheTtl` | 60 | Sekunden, die sich der Response-Cache die Rechte von Zugangsdaten merkt |
| `PreviewTokenTtl` / `MaxPreviewTokenTtl` | 3600 / 86400 | |

## Verwandte Seiten

- [Beginnen Sie hier und Glossar](README.md) · [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md) ·
  [Betrieb](betrieb.md) · [GraphQL-API-Referenz, „Mutationen“](graphql-referenz.md#mutationen)
- [Persönliche API-Schlüssel](../anleitungen/api-schluessel.md) · [Upgrade-Hinweise zu API-Schlüsseln](../bc/6.0/api-schluessel.md)
