# Die Headless-API in 6.0.15: was ein Upgrade bringt und was zu tun ist

Lesen Sie diese Seite, wenn Sie eine Installation auf Exponential 6.0.15 aktualisieren und wissen wollen, was die
Headless-Funktionen (die GraphQL-API, die Content-REST-API mit ihrem OpenAPI-Dokument, die Funktionsbereiche, Webhooks,
API-Schlüssel) für sie ändern. Die Funktionen selbst erklärt [Headless Exponential: Beginnen Sie hier](../../headless/README.md).

## Kurz

| | |
|---|---|
| Was sich ändert | 6.0.15 ist das erste Release mit den Headless-Funktionen: die GraphQL-API unter `/api/graphql` (Abfragen, Mutationen, gespeicherte Abfragen, Subscriptions), die Content-REST-API unter `/api/content/v1` mit einem OpenAPI-3.1-Dokument unter `/api/openapi.json` und der SDL unter `/api/graphql/schema.graphql`, die Funktionsbereiche des Operationskatalogs, das Ereignisjournal mit signierten Webhooks, persönliche API-Schlüssel mit Scopes und öffentliche Leseschlüssel, CORS für die REST-Schicht. |
| Wen es betrifft | Jede Installation: Die GraphQL-API, die Content-REST-API und die Vertragsdokumente sind **standardmäßig an**, in jedem Siteaccess, und anonyme Anfragen lesen den öffentlichen Vertrag (nur die Klassen und Felder, die die Rolle *Anonymous* lesen darf, nie Benutzer, Benutzergruppen oder Einstellungen). Eine Installation mit eigenen Routen unter `/api/` sollte auf Überschneidungen prüfen. Die Funktionsbereiche, Webhooks, die Mutationen des Live-Editors und CORS bleiben aus, bis sie eingeschaltet werden. |
| Was bleibt | Die REST-API v1/v2 (`/api/ezp/v1`, `/api/ezp/v2`), ezjscore und expservices antworten wie bisher. Templates, die Administration und das Inhaltsmodell bleiben unberührt. Nichts auf dem Server braucht Node.js. |
| Wie prüfen | `./console exp:upgrade --plan` listet die noch auszuführenden Datenbankschritte; `./console exp:graphql:status --siteaccess=site` zeigt den Zustand der API; `curl -s https://www.example.com/api/content/v1/version` antwortet, sobald sie an ist. |
| Was tun | `./console exp:upgrade` ausführen (oder die SQL-Update-Datei Ihrer Datenbank), dann `exp:velocity deploy` (oder die INI-Caches leeren, PHP-FPM neu laden und Velocity neu starten). Schalten Sie die API dort aus, wo Sie sie nicht wollen: `./console exp:graphql:disable --siteaccess=site --apply` (oder graphql.ini `Enabled=disabled` in `settings/override`); mit `Introspection=signed-in` bleibt der Vertrag angemeldeten Anfragen vorbehalten. |

## Die Datenbankschritte

Das Upgrade fügt diese Tabellen und Zeilen hinzu; `./console exp:upgrade` führt jeden Schritt einmal aus, auf jeder
unterstützten Datenbank (`update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql` für MySQL/MariaDB, PostgreSQL und
SQLite):

| Schritt | Was |
|---|---|
| `6.0.15-api-key-table` | die Tabelle `expapikey`: persönliche API-Schlüssel (gespeichert wird nur ein Hash des Geheimnisses) |
| `6.0.15-webhook-endpoint-table` | die Tabelle `exp_webhook_endpoint`: Webhook-Endpunkte, die in Setup > GraphQL oder über die API angelegt werden ([webhook-endpunkt-tabelle.md](webhook-endpunkt-tabelle.md)) |
| `6.0.15-oauth-authorize-policy` | die Richtlinie `oauth/authorize` für die Rollen, die OAuth-Anwendungen autorisieren dürfen ([oauth-autorisierungsrichtlinie.md](oauth-autorisierungsrichtlinie.md)) |
| `6.0.15-oauth-pkce-columns` | PKCE für den OAuth-Server ([oauth-pkce-und-state.md](oauth-pkce-und-state.md)) |
| `6.0.15-user-notification-tables`, `6.0.15-mail-preference-tables`, `6.0.15-bookmark-*` | die Kernel-Tabellen, die die Funktionsbereiche `notifications`, `mailpreferences` und `bookmarks` lesen |

## Schritt für Schritt einschalten

1. **Die GraphQL-API** ist in jedem Siteaccess an (graphql.ini `Enabled=enabled`, `SiteAccessList[]` leer). Aus schaltet
   sie `./console exp:graphql:disable --siteaccess=site --apply`; `exp:graphql:enable` schreibt CORS-Origins und
   Schlüssel (ein Probelauf ohne `--apply`). Sie braucht `webonyx/graphql-php` ^15 (es kommt mit jeder Installation über `se7enxweb/exponential-php-floor` 1.1.18, 1.2.18, 1.3.19 und das Metapaket `se7enxweb/exponential-graphql`; Platform Legacy und Nexus ersetzen dieses Metapaket und behalten ihre eigene Bibliothek); ohne es antwortet
   `/api/graphql` mit `503`, und sonst ändert sich nichts. Siehe [Betrieb](../../headless/betrieb.md#die-api-einschalten).
2. **Die Content-REST-API** folgt: `rest.ini [ContentApiSettings] Enabled=graphql` (der Standard) bedeutet, dass sie
   überall an ist, wo GraphQL an ist. Setzen Sie `Enabled=disabled`, um sie aus zu lassen. Das OpenAPI-Dokument und die
   SDL sind für jede Anfrage lesbar (`SchemaAccess=graphql`, das der graphql.ini-Einstellung `Introspection=enabled`
   folgt); jede Anfrage bekommt die Klassen und Felder, die sie lesen darf. `Introspection=signed-in` beschränkt sie auf
   angemeldete Anfragen.
3. **Funktionsbereiche** sind einzeln aus, bis sie in `rest.ini [ApiOperationSettings] EnabledSetList[]` genannt werden
   ([Funktionsbereiche](../../headless/funktionsbereiche.md)). Solange keiner an ist, sind das Schema und seine Hashes
   die der Inhaltsklassen allein.
4. **Zwei Opt-ins des Live-Editors**, standardmäßig aus: `--draft-editing` (`DraftEditing=enabled`: `updateDraft`,
   `discardDraft`) und `--layout-editor` (`LayoutEditor=enabled`: der Layout-Editor von Exponential Layouts, siehe
   [Layouts](../../headless/layouts.md)).
5. **Schlüssel**: Geben Sie den Benutzern, die Schlüssel anlegen, die Richtlinie `apikey/create` (in einer neuen
   Installation hat keine Rolle sie); für ein Frontend legt `./console exp:graphql:public-key --siteaccess=site --apply`
   einen öffentlichen Leseschlüssel mit eigenem, nur lesendem Besitzer an
   ([Authentifizierung](../../headless/authentifizierung.md)).
6. **CORS** für Browser-Apps: `rest.ini [CorsSettings]` oder `exp:graphql:enable --origin=`
   ([cors-fuer-die-rest-api.md](cors-fuer-die-rest-api.md)).
7. **Der Request Shield** (falls aktiv) muss `/api/` für Ihre Clients durchlassen
   ([CORS, Ratenlimits und der Request Shield](../../headless/cors-ratenlimits-und-request-shield.md)).

## Neue Richtlinien

| Modul/Funktion | Für |
|---|---|
| `graphql/playground`, `graphql/query`, `graphql/administrate` | Setup > GraphQL, den Session-Endpunkt, die Verwaltung der API |
| `webhook/read`, `webhook/manage` | die Webhooks ([webhook-richtlinien.md](webhook-richtlinien.md)) |
| `apikey/create` | das Anlegen persönlicher API-Schlüssel ([api-schluessel.md](api-schluessel.md)) |
| `oauth/authorize` | das Autorisieren einer OAuth-Anwendung |

Die Funktionsbereiche prüfen die bestehenden Richtlinien des Kernels (`content/read`, `setup/managecache`, `class/*`,
`role/*` ...); die Seite jedes Bereichs nennt sie.

## Clients

Clients werden aus dem Vertrag generiert, den die Website ausliefert, nie von Hand geschrieben: aus dem OpenAPI-Dokument
(`/api/openapi.json`), der SDL (`/api/graphql/schema.graphql`) oder `contentClasses`. Das TypeScript SDK ist auf npm
als `@exponentialcms/*` verfügbar ([Das TypeScript SDK](../../headless/typescript-sdk.md)); sein typisierter Client der
Funktionsbereiche, `@exponentialcms/api`, wird aus `./console exp:api:operations:export` generiert. Sichern Sie den
Vertrag vor jedem späteren Upgrade (`exp:api:openapi:export`, `exp:graphql:schema:export`) und vergleichen Sie danach
mit `exp:api:contract:check` ([Kompatibilität und Upgrades](../../headless/kompatibilitaet-und-upgrades.md#sicher-aktualisieren)).

## Abkündigung

Nichts von den Headless-Funktionen ist in 6.0.15 abgekündigt. Die Regeln für spätere Releases stehen in
[Kompatibilität und Upgrades](../../headless/kompatibilitaet-und-upgrades.md#abkündigungen).
