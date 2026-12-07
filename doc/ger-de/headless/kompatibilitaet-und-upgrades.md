# Kompatibilitäts- und Upgrade-Richtlinie

**Worum es geht.** Worauf sich ein Client der Headless-Funktionen über Releases von Exponential hinweg verlassen kann,
was sich ändern darf, wie Änderungen angekündigt und auslaufen gelassen werden, welche PHP- und Exponential-Versionen
unterstützt werden und wie Sie eine Installation (und ihre Clients) sicher aktualisieren.

**Wann Sie es brauchen.** Bevor Sie auf einem Feld, einem Header oder einem Ereignisfeld aufbauen, auf das Sie sich über
Jahre verlassen wollen; vor jedem Upgrade des Kernels, der Bibliothek oder des SDK; wenn Sie den Kernel pflegen und im
Begriff sind, etwas zu ändern, das Clients sehen.

**Kurzes Beispiel**: die Prüfungen vor und nach einem Upgrade.

```bash
./console exp:graphql:status --siteaccess=site            # Bibliothek, Limits, Schema-Hash
./console exp:graphql:schema --siteaccess=site --output=var/tmp/schema-before.graphql
# ... Upgrade ...
./console exp:graphql:schema --siteaccess=site --output=var/tmp/schema-after.graphql
diff var/tmp/schema-before.graphql var/tmp/schema-after.graphql
./console exp:graphql:persist queries/                    # jede gespeicherte Abfrage passt noch zum Schema (speichert nichts)
```

## Inhalt

1. [Der Vertrag](#der-vertrag)
2. [Was sich ändern darf](#was-sich-ändern-darf)
3. [Versionierung](#versionierung)
4. [Abkündigungen](#abkündigungen)
5. [Unterstützte Versionen](#unterstützte-versionen)
6. [Das Schema Ihrer Installation gehört Ihnen](#das-schema-ihrer-installation-gehört-ihnen)
7. [Sicher aktualisieren](#sicher-aktualisieren)
8. [Clients und das SDK aktualisieren](#clients-und-das-sdk-aktualisieren)
9. [Die Geschichte der Headless-Funktionen](#die-geschichte-der-headless-funktionen)

## Der Vertrag

Diese Dinge sind stabil: Sie behalten in jedem späteren Release ihren Namen, ihren Typ und ihre Bedeutung und werden
nur je erweitert.

| Bereich | Stabil |
|---|---|
| Endpunkte | `/api/graphql`, `/api/graphql/subscribe`, `/api/graphql/schema.graphql`, `/graphql/query`; die Content-REST-API `/api/content/v1/*` und `/api/openapi.json` unter ihrer eigenen Versionierungsrichtlinie ([Die Content-REST-API](rest-und-openapi.md#versionierungsrichtlinie)), die Operationen der Funktionsbereiche unter [ihrer](funktionsbereiche.md); GET und POST; die Anfrageformate (JSON, `application/graphql`, Formular, Multipart) |
| Fehlercodes | jeder `extensions.code`, sobald er veröffentlicht ist (`PARSE`, `VALIDATION`, `BAD_USER_INPUT`, `CONFLICT`, `DEPTH_LIMIT`, `COMPLEXITY_LIMIT`, `INTROSPECTION_DISABLED`, `RATE_LIMITED`, `DISABLED`, `INTERNAL`, `FORBIDDEN`, `NOT_FOUND`, `PERSISTED_QUERY_NOT_FOUND`, `PERSISTED_QUERY_NOT_SUPPORTED`, `PERSISTED_QUERY_REQUIRED`, `SUBSCRIPTION_LIMIT`); die Regel steht bei den Konstanten in `expGraphQLError`: Ein einmal veröffentlichter Code bleibt |
| Kernel-Typen und -Felder | die Root-Abfragen, `Content`, `Location`, `ContentConnection`, `PageInfo`, die Werttypen der Datentypen, `ContentPayload`, `MutationStatus`, `ContentEvent` sowie ihre Felder und Argumente |
| Header | `X-Request-Id`, `X-GraphQL-Schema`, `X-GraphQL-Cache`, `X-Exponential-Cache-Tags`, `X-RateLimit-*`, `Retry-After`, `ETag` |
| Vokabular der Cache-Tags | `ez-all`, `c`, `ct`, `s`, `l`, `pl`, `p`, `dq` (gemeinsam mit dem HTTP-Cache des Kernels); `lay<id>` für Layouts von Exponential Layouts |
| Webhooks | die Form des Bodys (`data.contentEvent`, `extensions` mit `schema: "exp-graphql-webhook/1"`), die Header, die Signatur (`sha256=`-HMAC von `timestamp.body`), die Toleranz von 300 s |
| Ereignisarten und -felder | `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `mutation`, `clear`, `ping`; die Arten, die Pakete registrieren (`layout.publish`, `newsletter.subscription.confirmed`), die das GraphQL-Enum `ContentEventKind` mit `_` statt `.` aufführt (`layout_publish`); die Felder des Ereignisdatensatzes; das Zeilenformat des Journals `"v": 1` |
| Schlüssel | das Format `expk_<12>_<40>`, der Header `Authorization: Bearer`, die Scopes `graphql:read` und `graphql:write` |
| Vorschau-Token | das Präfix `exp1.` (ein neues Format bekommt ein neues Präfix; alte Token laufen einfach ab) |
| SSE | graphql-sse „distinct connections“, `event: next`/`complete`, Positionen als `id:` |
| Konsolenbefehle | die Namen `exp:graphql:*` und `exp:api:*` und ihre dokumentierten Optionen; `--apply` als einziger Weg zu schreiben |
| Einstellungen | die Namen in `graphql.ini`, die Abschnitte `[ApiKeySettings]`, `[CorsSettings]`, `[ContentApiSettings]` und `[ApiOperationSettings]` von `rest.ini` (und die `[<Set>ApiSettings]` jedes Funktionsbereichs) und ihre Bedeutungen |

**Meldungen gehören nicht zum Vertrag.** Fehlermeldungen werden übersetzt und können umformuliert werden; entscheiden
Sie anhand von `extensions.code`.

## Was sich ändern darf

| Änderung | Erlaubt in | Clients müssen |
|---|---|---|
| eine neue Root-Abfrage, ein neues Feld, ein neues Argument mit Standardwert, ein neuer Typ, Enum-Wert, Header, ein neues Ereignisfeld, ein neuer Fehlercode | jedem Release | ignorieren, was sie nicht kennen (unbekannte Enum-Werte und Ereignisarten eingeschlossen) |
| eine neue Ereignisart des Kernels | jedem Release, nur an Empfänger zugestellt, die sie **nennen** (so wie `clear`) | nichts |
| ein Standardwert einer Einstellung, ein Limit | einem Release, mit einem Hinweis im Changelog | nicht von Standardwerten abhängen; setzen, worauf sie sich verlassen |
| neue Zuordnungen von Datentypen (ein Datentyp, der ein `String` war, bekommt einen eigenen Typ) | einem Release, angekündigt | Typen neu erzeugen; der Schema-Hash ändert sich |
| ein abgekündigtes Feld oder Argument entfernt | erst nach seiner Abkündigungsfrist (unten) | davon wegmigrieren, solange es abgekündigt ist |
| eine Änderung der Bedeutung oder des Typs eines stabilen Felds | nie; stattdessen wird ein neues Feld hinzugefügt | |
| Sicherheitskorrekturen, die ablehnen, was fälschlich erlaubt war | jedem Release, nach Bedarf | die dokumentierte Ablehnung behandeln |

Clients, die diese Regeln befolgen (Unbekanntes ignorieren, nach Codes entscheiden, Typen bei einem neuen Schema-Hash
neu erzeugen), überstehen jedes Release.

## Versionierung

- **Exponential**-Releases sind auf der aktuellen Linie als `6.0.<n>` nummeriert; die Headless-Funktionen kamen mit
  **6.0.15**. Releases sind Tags im Kernel-Repository und Versionen auf Packagist; eine veröffentlichte Version wird nie
  geändert: Ein Fehler wird durch die nächste Version behoben.
- **Das Schema einer Installation** hat keine Versionsnummer; seine Identität ist der **Schema-Hash** (12 hexadezimale
  Zeichen, `X-GraphQL-Schema`, `extensions.schemaHash`, `siteaccess { schemaHash }`). Er ändert sich, wenn sich eine
  Inhaltsklasse oder ein Attribut, die Benennung, eine Schema-Einstellung oder eine Schema-Erweiterung ändert, sowie mit
  Kernel-Releases, die das Schema erweitern.
- **Übertragungsformate** tragen eigene Versionen: der Webhook-Body `exp-graphql-webhook/1`, die Journalzeile
  `"v": 1`, Vorschau-Token `exp1.`, der Webhook-`User-Agent` `Exponential-GraphQL-Webhooks/1`. Eine Version wird nur
  bei einer inkompatiblen Änderung erhöht, und die alte bleibt mindestens eine Release-Linie lang lesbar.
- **Schema-Erweiterungen** melden eine Version in `exp:graphql:status` (`eztags/1`, `explayouts/2`); eine Erhöhung
  bedeutet, dass sich ihr Teil des Schemas geändert hat.
- **Das SDK** (`@exponentialcms/*`) folgt der semantischen Versionierung: eine Hauptversion für inkompatible Änderungen
  seiner API; jedes Paket gibt die Kernel-Funktionen an, die es braucht.

## Abkündigungen

Dies ist die Regel für Maintainer des Kernels (siehe den [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md#die-release-checkliste));
Stand 6.0.15 ist kein Feld, kein Argument und keine Einstellung der Headless-Funktionen abgekündigt.

Dieselbe Regel gilt für **Ihre** Felder: `graphql.ini [GraphQLSettings] DeprecatedFieldList[article/short_title]=Use
title.` markiert ein Feld in der SDL mit `@deprecated(reason:)` und im OpenAPI-Dokument mit `deprecated: true`, und
`./console exp:api:contract:check --against=<baseline>` weist das Entfernen eines Feldes ab, das in der Baseline nicht
abgekündigt war ([Klassenänderungen sind Vertragsänderungen](rest-und-openapi.md#klassenänderungen-sind-vertragsänderungen)).

- Ein Feld oder Argument, das entfernt werden soll, wird zuerst im Schema mit `@deprecated(reason: "...")` markiert
  (die Introspection zeigt es; Codegeneratoren warnen), im Changelog des Release genannt und **mindestens zwei Releases
  und zwölf Monate** lang behalten, je nachdem, was länger ist.
- Eine Einstellung, die entfernt werden soll, wird für denselben Zeitraum weiterhin gelesen, und der Changelog sagt es.
- Ein Ereignisfeld wird nie aus den Formaten der Version 1 entfernt; ein Ersatz wird daneben hinzugefügt.
- Ein Fehlercode wird nie entfernt.

Ihr Codegenerator (`@exponentialcms/codegen`, graphql-codegen) zeigt abgekündigte Felder, die Ihre Abfragen verwenden.

## Unterstützte Versionen

| Komponente | Unterstützt |
|---|---|
| Exponential | 6.0.15 und später auf der Linie 6.0 (vor 6.0.15 gibt es die Headless-Funktionen nicht) |
| PHP | die `composer.json` des Kernels akzeptiert PHP 7.4 und jedes 8.x; die Continuous Integration führt die Testsuiten auf PHP 8.1 bis 8.5 aus und prüft die Syntax jeder Datei mit PHP 8.0 und 7.4. Empfohlen für die Produktion: PHP 8.3 oder später |
| GraphQL-Bibliothek | `webonyx/graphql-php` 15 (`^15.32.3`); Version 14 und älter werden abgelehnt (`exp:graphql:status` sagt es) |
| Datenbanken | jede Datenbank, die der Kernel unterstützt (MySQL/MariaDB, PostgreSQL, SQLite, Oracle, MongoDB); die eigenen Tabellen der API sind die Schlüssel (`expapikey`) und die Webhook-Endpunkte (`exp_webhook_endpoint`); mehrere Funktionsbereiche nutzen Kernel-Tabellen, die ebenfalls mit 6.0.15 kamen (Benachrichtigungen, Mail-Einstellungen, Lesezeichenordner) |
| Webserver | Apache oder nginx mit PHP-FPM, LiteSpeed, Velocity; WebSocket-Subscriptions brauchen Velocity |
| Suche | die Suchmaschine des Kernels; Solr über ezfind (Facetten) |
| Browser (SDK) | solche mit `fetch`, `ReadableStream` und Web Crypto |
| Node.js (SDK) | 20 und später; außerdem Deno, Bun, Cloudflare Workers und andere Edge-Laufzeitumgebungen |

Die neueste PHP-Version wird nie fallen gelassen: Ein Release unterstützt die neueste PHP-Version, die zum Zeitpunkt
seiner Erstellung verfügbar ist.

## Das Schema Ihrer Installation gehört Ihnen

Der Kernel-Teil des Schemas folgt dem obigen Vertrag. **Die Klassentypen werden aus Ihren Inhaltsklassen erzeugt**,
also ändern Ihre Redakteure und Entwickler sie:

| Ihre Änderung | Auswirkung auf Clients |
|---|---|
| eine neue Klasse oder ein neues Attribut | dem Schema hinzugefügt; nichts bricht |
| ein Attribut entfernt oder umbenannt | sein Feld verschwindet: Abfragen, die danach fragen, schlagen mit `VALIDATION` fehl |
| ein Klassenbezeichner umbenannt | sein Typ wird umbenannt: Inline-Fragmente auf den alten Namen schlagen fehl |
| ein Datentyp geändert | der Typ des Felds ändert sich |
| `NamingStyle` geändert | jeder Klassentyp und jedes Feld wird umbenannt |
| eine Klasse zu `ExcludedClassList[]`, ein Feld zu `HiddenFieldList[]` hinzugefügt | aus dem Schema entfernt |

Behandeln Sie Ihr Inhaltsmodell wie eine öffentliche API: Fügen Sie hinzu, statt umzubenennen; wenn Sie umbenennen
müssen, fügen Sie das neue Attribut hinzu, migrieren Sie die Daten, halten Sie das alte eine Weile verborgen
(`HiddenFieldList[]` verbirgt es sofort vor der API; löschen Sie es später) und informieren Sie die Client-Teams.
Prüfen Sie jede gespeicherte Abfrage, bevor Sie eine Klassenänderung veröffentlichen:
`./console exp:graphql:persist queries/` (ohne `--apply`) endet mit `1`, wenn eine nicht mehr passt.

## Sicher aktualisieren

**Davor.**

1. Lesen Sie die Changelogs zwischen Ihrer Version und der Zielversion (`doc/changelogs/6.0/`) und die Upgrade-Hinweise
   der Headless-Funktionen (`doc/eng-us/bc/6.0/`: zuerst [headless-api](../bc/6.0/headless-api.md), dann [api-keys](../bc/6.0/api-schluessel.md), [rest-cors](../bc/6.0/cors-fuer-die-rest-api.md),
   [request-shield](../bc/6.0/request-shield.md), [webhook-policies](../bc/6.0/webhook-richtlinien.md),
   [webhook-endpoint-table](../bc/6.0/webhook-endpunkt-tabelle.md)).
2. Sichern Sie den aktuellen Zustand: `exp:graphql:status --format=json`, das Schema jedes Siteaccess (`exp:graphql:schema
   --output=...`), `exp:graphql:persist --list --format=json`, `exp:graphql:keys --list --format=json`,
   `exp:graphql:webhooks --format=json`, den Vertrag (`exp:graphql:schema:export --output=...` schreibt die SDL und
   ihre `.sha`; `exp:api:openapi:export --output=...` das OpenAPI-Dokument als Baseline für `exp:api:contract:check`).
3. Sichern Sie die Datenbank (mit `expapikey` und `exp_webhook_endpoint`) und `var/<site>/graphql/persisted/`, die Einstellungs-Overrides und den Geheimnisspeicher.
4. Lassen Sie die Webhook-Outbox leerlaufen (`exp:graphql:webhooks --deliver --apply`, bis nichts mehr wartet), oder
   nehmen Sie in Kauf, dass sie nach dem Upgrade gesendet wird.

**Währenddessen.**

5. Aktualisieren Sie zuerst eine Staging-Kopie. Führen Sie die Upgrade-Schritte des Kernels aus (die Upgrade-Anleitung,
   `exp:upgrade:*`, die Datenbank-Updates: `./console exp:upgrade --plan`, dann `./console exp:upgrade`; die Tabellen
   `expapikey` und `exp_webhook_endpoint` und die Richtlinie `oauth/authorize` kommen mit 6.0.15).
6. Halten Sie `webonyx/graphql-php` innerhalb von `^15` (Composer tut das anhand der `composer.json` des Kernels).
7. Erzeugen Sie die Autoloads neu, leeren Sie die INI-, Template- und Inhalts-Caches, laden Sie PHP-FPM neu, starten
   Sie Velocity neu (`exp:velocity deploy` erledigt all das).

**Danach.**

8. `exp:graphql:status` muss `PASS` melden; vergleichen Sie das Schema mit dem gesicherten (`diff`): Hinzufügungen sind
   in Ordnung; ein entferntes Feld ist ein Bruch, den Sie behandeln müssen, bevor Clients ihn sehen.
   `exp:api:contract:check --siteaccess=site --against=<das gesicherte OpenAPI-Dokument>` macht dieselbe Prüfung für
   die Content-REST-API (Exit-Code 1 bei einer brechenden Änderung).
9. `exp:graphql:persist queries/` (ohne `--apply`) gegen das neue Schema; speichern Sie die Abfragen erneut, wenn das
   Deployment es tut (`--apply`).
10. Führen Sie die Vertragstests des Clients gegen Staging aus (das SDK: `EXPONENTIAL_CONTRACT_URL=https://staging... npm run
    test:contract`).
11. `exp:graphql:webhooks --test=<name> --apply` für jeden Endpunkt.
12. Beobachten Sie einen Tag lang das Fehlerlog und die Rate von `INTERNAL`.

**Zurückrollen.** Die API hält keinen Zustand, den ein Zurückrollen zerstört: Die Journal- und Outbox-Dateien bleiben
lesbar (Formatversion 1), Schlüssel liegen in der Datenbank, die Sie wiederherstellen. Clients sehen wieder den alten
Schema-Hash; für den neuen erzeugte Typen müssen eventuell durch die alten ersetzt werden.

## Clients und das SDK aktualisieren

- Pinnen Sie das SDK mit einem Caret (`^1.0.0`) und lesen Sie seinen Changelog vor einer neuen Hauptversion.
- Erzeugen Sie Typen (`@exponentialcms/codegen`) neu, wann immer sich `X-GraphQL-Schema` ändert; lassen Sie Ihren Build
  fehlschlagen, wenn der Hash von dem abweicht, für den die Typen erzeugt wurden.
- Halten Sie Abfragen in `.graphql`-Dateien und speichern Sie sie bei jedem Deployment des Frontends
  (`exp:graphql:persist --apply` als Deployment-Schritt), damit der Server sie gegen sein Schema prüft, bevor Traffic
  ankommt.
- Testen Sie Empfänger nach jeder Änderung auf einer der beiden Seiten mit einem `ping` (`--test`).

## Die Geschichte der Headless-Funktionen

| Release | Hinzugefügt |
|---|---|
| 6.0.15 | die GraphQL-API (`/api/graphql`, Schema aus Inhaltsklassen, gespeicherte Abfragen, Antwort-Cache mit früher Antwort, Cache-Tags, Ratenlimits), Mutationen (Anlegen, Aktualisieren, Übersetzen, Entwürfe veröffentlichen, Löschen, Verschieben, Verbergen, Einblenden, Locations, Sektionen, Objektzustände, Wiederherstellen, Uploads, Vorschau-Token), das Ereignisjournal, signierte Webhooks mit Wiederholungen und Zustellung über die Job-Warteschlange, Subscriptions über SSE und WebSocket, Ereignisarten von Paketen, persönliche API-Schlüssel mit Scopes, auf Siteaccesses beschränkte Schlüssel, öffentliche Leseschlüssel (`exp:graphql:public-key`), CORS für die REST-Schicht, der Request Shield; `Content.currentVersion` und `publishDraft(expectedVersion:)` (`CONFLICT`); die Opt-ins `DraftEditing` (`updateDraft`, `discardDraft`) und `LayoutEditor` (Layout-Entwürfe, Blöcke, Veröffentlichen, Vorschauen); `RichText.links`; die Schema-Erweiterungen von eZ Tags, Exponential Layouts und den Migrationen; die Content-REST-API `/api/content/v1` mit ihrem OpenAPI-3.1-Dokument und der SDL, die Vertragsbefehle `exp:api:*`; die Funktionsbereiche des Operationskatalogs; Webhook-Endpunkte in der Tabelle `exp_webhook_endpoint` (`--import`), Rotation des Geheimnisses mit Übergangszeit (`--rotate`), erneutes Senden (`--replay`), die Richtlinien `webhook/read` und `webhook/manage`; die Richtlinie `oauth/authorize` und PKCE |

Spätere Releases führen ihre Hinzufügungen in ihren Changelogs auf; diese Tabelle wird mit jedem erweitert.

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Betrieb](betrieb.md) · [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md)
- [Aktualisieren](../anleitungen/aktualisieren.md) · Die Funktionsseite: [Die GraphQL-API](../funktionen/6.0/graphql.md)
