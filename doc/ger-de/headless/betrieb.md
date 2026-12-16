# Betrieb: Einschalten, Überwachung, Logs, Fehlersuche und Tuning

**Worum es geht.** Alles, was ein Betreiber braucht, um die Headless-Funktionen in der Produktion zu betreiben: das
Einschalten der API je Siteaccess, die Dateien, die sie anlegt, was zu überwachen ist, wo die Logs liegen, eine Tabelle
häufiger Fehler mit ihren Abhilfen und Performance-Tuning.

**Wann Sie es brauchen.** Wenn Sie eine Installation für API-Clients einrichten, sie beobachten, auf den Fehlerbericht
eines Clients antworten oder sie schneller machen.

**Kurzes Beispiel**: Ist die API eingeschaltet, und ist sie gesund?

```bash
./console exp:graphql:status --siteaccess=site
```

```text
siteaccess     site
enabled        yes
mutations      yes
end point      /api/graphql
library        webonyx/graphql-php 15.43.0
limits         depth 12, complexity 1000, list 100 (default 25)
rate limits    600 per user or key, 120 per anonymous address, in 60 s
persisted      enabled, 1 stored, automatic: signed-in, persisted only: disabled
cache          persisted queries, at most 86400 s
introspection  enabled
naming         identifier
schema         fd661f82e524, 92 classes, 894 fields
extensions     eztags/1 explayouts/2 migration/1 expwt/1 cjw_newsletter/1 cjw_newsletter/events/1
string only    cjwnewsletteredition cjwnewsletterlist cjwnewsletterlistvirtual
event kinds    newsletter.subscription.confirmed (cjw_newsletter/events/1) object; fields listId:int status:string
PASS the GraphQL API can run
```

## Inhalt

1. [Die API einschalten](#die-api-einschalten)
2. [Ein schreibgeschützter öffentlicher Siteaccess](#ein-schreibgeschützter-öffentlicher-siteaccess)
3. [Checkliste vor dem Go-live](#checkliste-vor-dem-go-live)
4. [Die Dateien, die die API anlegt](#die-dateien-die-die-api-anlegt)
5. [Überwachung](#überwachung)
6. [Logs und das Audit](#logs-und-das-audit)
7. [Eine Anfrage anhand ihrer ID finden](#eine-anfrage-anhand-ihrer-id-finden)
8. [Fehlersuche: häufige Fehler und Abhilfen](#fehlersuche-häufige-fehler-und-abhilfen)
9. [Performance-Tuning](#performance-tuning)
10. [Mehrere Server](#mehrere-server)
11. [Velocity](#velocity)
12. [Sicherungen und Notfallwiederherstellung](#sicherungen-und-notfallwiederherstellung)
13. [Konsolenbefehle](#konsolenbefehle)

## Die API einschalten

Die API ist **ausgeschaltet**, bis sie eingeschaltet wird (`graphql.ini [GraphQLSettings] Enabled=disabled`). Sie
braucht die Bibliothek `webonyx/graphql-php` 15 (`composer require webonyx/graphql-php:^15.32.3`, vorgeschlagen von der
`composer.json` des Kernels); ohne sie antwortet `/api/graphql` mit `503`, und alles andere von Exponential
funktioniert wie bisher.

```bash
./console exp:graphql:enable                                             # was sich ändern würde (ein Diff), nichts wird geschrieben
./console exp:graphql:enable --siteaccess=site --apply                   # eingeschaltet, nur im Siteaccess site
./console exp:graphql:enable --siteaccess=site --origin=https://shop.example.com --key-for=frontend --apply
./console exp:graphql:enable --draft-editing --layout-editor --apply     # die Opt-ins des Live-Editors (unten)
```

`exp:graphql:enable` schreibt `settings/override/graphql.ini.append.php` (`Enabled=enabled`, den Siteaccess in
`SiteAccessList[]`), mit `--origin` die CORS-Einstellungen von `rest.ini`, mit `--key-for` einen persönlichen
API-Schlüssel (einmal angezeigt; `--key-name`, `--key-limited`, `--key-public`, `--scope`, `--days`; für einen
öffentlichen Leseschlüssel mit eigenem, nur lesendem Besitzer verwenden Sie `exp:graphql:public-key`, siehe
[Authentifizierung](authentifizierung.md#öffentliche-leseschlüssel)), prüft, dass sich das Schema
bauen lässt, sichert jede Datei, die es ändert, leert die INI-Caches und gibt den Endpunkt, ein curl-Beispiel und den
Playground aus. Oder erledigen Sie es in **Setup > GraphQL** (Richtlinie `graphql/administrate`).

**Die REST-Content-API und die Funktionsbereiche folgen.** `rest.ini [ContentApiSettings] Enabled=graphql` (der
Standard) schaltet `/api/content/v1`, `/api/openapi.json` und `/api/graphql/schema.graphql` überall dort ein, wo die
GraphQL-API eingeschaltet ist. Die Funktionsbereiche bleiben aus, bis sie in `rest.ini [ApiOperationSettings]
EnabledSetList[]` genannt werden ([Funktionsbereiche](funktionsbereiche.md)).

**Zwei Opt-ins, standardmäßig aus.** `--draft-editing` setzt `DraftEditing=enabled` (die Mutationen `updateDraft` und
`discardDraft`); `--layout-editor` setzt `LayoutEditor=enabled` (`layoutDraft`, `layoutPreview`, die Layout-Mutationen
und das Ereignis `layout.publish`, mit aktivem explayouts). Schalten Sie `LayoutEditor` auch in dem Siteaccess ein, in
dem Layouts veröffentlicht werden, sonst wird das Ereignis nicht geschrieben. Siehe [Layouts](layouts.md).

Von Hand:

```ini
# settings/override/graphql.ini.append.php
[GraphQLSettings]
Enabled=enabled
SiteAccessList[]
SiteAccessList[]=site
```

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -d '{"query":"{ siteaccess { name } }"}'
```

Ein leeres `SiteAccessList[]` bedeutet jeden Siteaccess. Jeder Siteaccess kann jede Einstellung in
`settings/siteaccess/<name>/graphql.ini.append.php` überschreiben; `settings/override/` hat Vorrang vor beiden.

**Wieder ausschalten:** `./console exp:graphql:disable --apply` (jeder Siteaccess), oder `--siteaccess=<name>`, um einen
aus der Liste zu nehmen. `/api/graphql` antwortet dann mit `404` `DISABLED`; gespeicherte Abfragen, Schlüssel und der
Cache bleiben erhalten.

## Ein schreibgeschützter öffentlicher Siteaccess

```bash
./console exp:graphql:disable --siteaccess=site --mutations --apply      # dort MutationsEnabled=disabled
```

Für einen öffentlichen Siteaccess erwägen Sie außerdem:

```ini
# settings/siteaccess/site/graphql.ini.append.php
[GraphQLSettings]
MutationsEnabled=disabled
Introspection=signed-in
PersistedQueriesOnly=anonymous
AutomaticPersistedQueries=signed-in
Subscriptions=disabled
Debug=disabled
```

`PersistedQueriesOnly=anonymous` lässt Besucher nur die Abfragen ausführen, die Sie gespeichert haben; angemeldete
Programme (Ihr Build, Ihr SSR-Server mit einem Schlüssel) können weiterhin alles senden.

## Checkliste vor dem Go-live

1. Die Bibliothek ist installiert, und `exp:graphql:status --siteaccess=<public>` sagt `PASS`.
2. Die API ist nur in den Siteaccesses eingeschaltet, die sie brauchen (standardmäßig ist sie in jedem an: `SiteAccessList[]`,
   oder `exp:graphql:disable --siteaccess=<name> --apply`, wo sie nicht gewollt ist).
3. Die Rolle *Anonymous* liest nur, was die Öffentlichkeit sehen darf; prüfen Sie das mit einer anonymen Anfrage eines
   geschützten Knotens (`null` erwartet).
4. Mutationen sind auf öffentlichen Siteaccesses ausgeschaltet, sofern sie nicht gebraucht werden; schreibende Schlüssel
   gehören eigenen Benutzern mit engen Richtlinien.
5. Schlüssel sind auf Siteaccesses beschränkt und haben ein Ablaufdatum; ein Rotationstermin steht im Kalender.
6. `Debug=disabled`; `Introspection=signed-in`, wenn der öffentliche Vertrag (der Standard) nicht anonym lesbar sein soll.
7. CORS listet genau die Origins des Frontends auf, und `ExposedHeaders[]` das, was der Client liest.
8. Der Request Shield nimmt `/api/**` von der Browserprüfung aus und gibt der API ein Budget
   ([CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md#regeln-für-api-clients)).
9. Vertrauenswürdige Proxys sind konfiguriert, sodass Ratenlimits Besucher zählen, nicht den Proxy.
10. Gespeicherte Abfragen werden vom Deployment gespeichert (`exp:graphql:persist queries/ --apply`), und der
    Antwort-Cache beantwortet sie (`X-GraphQL-Cache: HIT` bei der zweiten Anfrage).
11. Webhooks: `exp:graphql:webhooks --test=<name> --apply` besteht; der Cron-Teil `graphqlwebhooks` läuft (die Gruppe
    `frequent`); `ClassList[]` ist für externe Empfänger gesetzt.
12. Subscriptions: Die Limits passen zum PHP-FPM-Pool; Proxys puffern `/api/graphql/subscribe` nicht.
13. Die Überwachung der unten aufgeführten Punkte ist eingerichtet.
14. `exp:graphql:bench` gegen den öffentlichen Endpunkt erreicht die Zielwerte.

## Die Dateien, die die API anlegt

`var/<site>` ist das var-Verzeichnis der Installation (standardmäßig `var/site`); `var/cache` ist das Cache-Verzeichnis.

| Pfad | Was | Gefahrlos löschbar? |
|---|---|---|
| `var/cache/graphql/responses/` | der Antwort-Cache und die Markierung `expired` | ja (`ezcache --clear-id=graphql`) |
| `var/cache/graphql/credentials/` | gemerkte Rechte von Schlüsseln und Tokens | ja |
| `var/cache/graphql/rate/` | Zähler der Ratenlimits | ja (die Limits beginnen neu) |
| `var/<site>/graphql/persisted/` | gespeicherte Abfragen (`<sha256>.graphql`, `names.json`) | **nein**: Clients rufen sie auf; sichern Sie es |
| `var/<site>/graphql/events/` | das Ereignisjournal (`events-<n>.jsonl`) | nicht, solange Empfänger im Rückstand sind; die Rotation entfernt alte Dateien |
| `var/<site>/graphql/webhooks/cursor.json` | wo die Webhooks als Nächstes lesen | nein (Löschen springt ans Ende) |
| `var/<site>/graphql/webhooks/outbox/` | wartende Zustellungen | nein |
| `var/<site>/graphql/webhooks/failed/` | Zustellungen, die aufgegeben wurden | nach Durchsicht |
| `var/<site>/graphql/webhooks/deliveries.jsonl` (`.1.jsonl`) | das Zustellungslog | nach Größe rotiert |
| `var/<site>/graphql/subscriptions/` | die offenen Subscriptions (für die Limits) | nur veraltete Dateien |

Dateien werden sowohl vom PHP-FPM-Benutzer als auch (mit Velocity) von root geschrieben; sie übernehmen Besitzer und
Gruppe ihres Verzeichnisses. Halten Sie die Verzeichnisse für den Benutzer des Webservers beschreibbar.

## Überwachung

| Was | Wie | Alarm, wenn |
|---|---|---|
| Die API antwortet | `curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -d '{"query":"{ siteaccess { name } }"}' https://www.example.com/api/graphql` | nicht `200` |
| Der Cache funktioniert | der Anteil von `X-GraphQL-Cache: HIT` im Access-Log (loggen Sie den Header) | fällt stark |
| Latenz | `exp:graphql:bench` täglich; Ihr APM | gecachte Zeilen über 33 ms |
| Fehler | `INTERNAL` in Antworten; Zeilen von `expGraphQL*` in `var/log/error.log` | jeder |
| Ratenlimits | `429` im Access-Log, nach Schlüssel und Adresse | steigend |
| Webhook-Rückstau | Dateien in `var/<site>/graphql/webhooks/outbox/` | über einige hundert, oder nicht abnehmend |
| Aufgegebene Webhooks | neue Dateien in `failed/`, `gave-up` in `deliveries.jsonl` | jeder |
| Journal-Rückstand | die Position in `cursor.json` der Webhooks im Vergleich zum Ende der neuesten Journaldatei | lange weit zurück |
| Subscriptions | Dateien in `var/<site>/graphql/subscriptions/`; belegte PHP-FPM-Worker | nahe `MaxSubscriptions` oder `pm.max_children` |
| Schlüssel | `exp:graphql:keys --list --format=json`: Schlüssel, die innerhalb von 14 Tagen ablaufen, nie verwendete | ablaufend, lange unbenutzt |
| Ablehnungen | das Audit: `access.apikey.use.failed` nach Grund | Häufungen von `secret`/`unknown` |
| Bibliothek | Exit-Code von `exp:graphql:status` | nicht `0` |

Ein kleines Prüfskript für Cron oder Ihren Überwachungsagenten:

```bash
#!/usr/bin/env bash
# exp-graphql-health: PASS/FAIL-Zeilen, Exit 1 bei jedem FAIL
R=/path/to/installation; SITE=site; URL=https://www.example.com/api/graphql; rc=0
code=$(curl -s -o /dev/null -w '%{http_code}' -m 10 -H 'Content-Type: application/json' -d '{"query":"{ siteaccess { name } }"}' "$URL")
[ "$code" = 200 ] && echo "PASS api $code" || { echo "FAIL api $code"; rc=1; }
out=$(ls "$R/var/$SITE/graphql/webhooks/outbox" 2>/dev/null | wc -l)
[ "$out" -lt 500 ] && echo "PASS outbox $out" || { echo "FAIL outbox $out"; rc=1; }
failed=$(find "$R/var/$SITE/graphql/webhooks/failed" -name '*.json' -mmin -60 2>/dev/null | wc -l)
[ "$failed" = 0 ] && echo "PASS failed/ last hour 0" || { echo "FAIL failed/ last hour $failed"; rc=1; }
exit $rc
```

## Logs und das Audit

| Log | Enthält |
|---|---|
| `var/log/error.log` (und `var/<site>/log/`) | PHP-Exceptions hinter `INTERNAL`-Fehlern (`expGraphQLServer::formatError` schreibt die Klasse, die Meldung, die Datei und die Zeile), Probleme der Bibliothek |
| das Access-Log des Webservers | jede Anfrage; fügen Sie `X-Request-Id`, `X-GraphQL-Cache` und den Status zu seinem Format hinzu |
| `var/<site>/graphql/webhooks/deliveries.jsonl` | jeden Webhook-Versuch: Zeit, Zustellung, Endpunkt, Ereignis, Status, ms, Ergebnis, Fehler |
| das Audit (Setup > Audit trail) | `content.graphql.mutation`, `content.graphql.mutation.failed` (mit dem Grund: `get`, `anonymous`, `scope`, `form_token`, eine Ablehnung durch eine Richtlinie, ein Fehler), `access.apikey.create`, `.revoke`, `.use` (erste Verwendung), `.use.failed` (mit dem Grund) |
| Setup > GraphQL | den Zustand, den Cache, gespeicherte Abfragen, Schlüssel, Webhooks und ihre letzten Zustellungen |
| Setup > Job queue | Jobs von `Delivery=queue`, den Dead Letter |
| Setup > Request shield | Anfragen, die der Shield abgelehnt oder geprüft hat |

`Debug=enabled` (nur in der Entwicklung) schreibt die Exception und den Trace in `extensions.debug` der Antwort.

## Eine Anfrage anhand ihrer ID finden

Jede Antwort hat eine Request-ID (`X-Request-Id`, `extensions.requestId`, 16 hexadezimale Zeichen). Bitten Sie Clients,
sie anzugeben. Dann:

```bash
grep -r 'a1b2c3d4e5f60718' /var/log/nginx/ /path/to/installation/var/log/ 2>/dev/null
```

Fehler des Codes werden mit dem Kontext der Anfrage protokolliert; mit der ID in Ihrem Access-Log-Format finden Sie die
genaue Anfrage, ihre Zeit, ihren Client und ihren Status.

## Fehlersuche: häufige Fehler und Abhilfen

| Symptom | Ursache | Abhilfe |
|---|---|---|
| `404` `{"errors":[{"message":"The GraphQL API is switched off in this siteaccess.","extensions":{"code":"DISABLED"}}]}` | `Enabled=disabled`, oder der Siteaccess steht nicht in `SiteAccessList[]`, oder die Anfrage ist in einem anderen Siteaccess gelandet | `exp:graphql:enable --siteaccess=<name> --apply`; den Host oder `X-Siteaccess` prüfen (ein unbekannter Name wird ignoriert) |
| `503` "The GraphQL library is not installed." | webonyx/graphql-php fehlt oder ist nicht Version 15 | `composer require webonyx/graphql-php:^15.32.3`; oder `graphql.ini LibraryPath`/`GRAPHQL_LIBRARY_PATH` |
| `404` für `/api/graphql` mit einer HTML-Seite | die Anfrage hat `index_rest.php` nicht erreicht | die Rewrite-Regeln des Webservers für `/api/` (wie für die REST-API) |
| `401` `{"error":"invalid_token"}` | Schlüssel falsch, widerrufen, auf einen anderen Siteaccess beschränkt, Besitzer deaktiviert; oder ein Schlüssel in der URL | den Schlüssel prüfen (`exp:graphql:keys --list`), den Siteaccess, den Header |
| `401` `expired_token` | Schlüssel oder OAuth-Token abgelaufen | ein neuer Schlüssel; das Token erneuern |
| `403` `insufficient_scope` | Schlüssel ohne `graphql:read`, oder der Besitzer hat `content/read` verloren | ein Schlüssel mit dem Scope; die Rolle zurückgeben |
| `429` `{"error":"rate_limited"}` | `rest.ini [ApiKeySettings] RateLimitPerMinute` (jeder Schlüssel außer öffentlichen Leseschlüsseln) | erhöhen |
| `429` `RATE_LIMITED` | das GraphQL-Ratenlimit | `Retry-After` beachten; das Limit erhöhen; vertrauenswürdige Proxys |
| `429` mit `Request-Shield-Challenge` | die Browserprüfung des Shield | `challenge-exempt /api/**` |
| ein Schlüssel scheint ignoriert zu werden, `signedInBy: anonymous` | der Webserver verwirft `Authorization` | den Header an PHP durchreichen |
| `INTROSPECTION_DISABLED` | anonyme Introspection, oder `contentClasses` anonym, wo `Introspection=signed-in` gilt | anmelden; `exp:graphql:schema` auf der Konsole verwenden |
| `VALIDATION` "Cannot query field ..." | ein Feld, das nicht im Schema ist: verborgen, eine Klasse ausgeschlossen, ein anderer Benennungsstil, ein anderer Siteaccess | `exp:graphql:schema --format=summary --siteaccess=<name>` |
| ein Knoten ist `null` | nicht vorhanden, oder der Benutzer darf ihn nicht lesen, oder seine Klasse ist nicht im Schema | mit `--as=<login>` auf der Konsole prüfen; `ClassList[]` prüfen |
| `COMPLEXITY_LIMIT` | verschachtelte Listen mit großen Limits | kleineres `limit`, getrennte Anfragen, oder `MaxComplexity` |
| `DEPTH_LIMIT` | sehr tiefe Verschachtelung | abflachen; `MaxDepth` |
| `PERSISTED_QUERY_NOT_FOUND` | die Abfrage wurde nicht in dieser Installation oder nicht auf diesem Server gespeichert | `exp:graphql:persist queries/ --apply` auf jedem Server (oder `var/<site>/graphql/persisted/` gemeinsam nutzen) |
| `PERSISTED_QUERY_REQUIRED` | `PersistedQueriesOnly` | die Abfrage speichern und ihre `id` senden |
| `X-GraphQL-Cache` nie `HIT` | Ad-hoc-Abfragen (immer `BYPASS`); Antworten mit Fehlern; `currentUser` in einer angemeldeten Abfrage; `Debug=enabled`; ständiges Veröffentlichen; die Reihenfolge im Query String variiert | gespeicherte Abfragen mit stabilen Variablen verwenden |
| alte Inhalte nach einer Veröffentlichung | Ihr eigener Cache oder Ihr CDN wurde nicht geleert | das Zustellungslog der Webhooks und Ihren Empfänger prüfen |
| `FORBIDDEN` "Sign in to change content." | Mutation ohne Zugangsdaten | ein Schlüssel mit `graphql:write` |
| `FORBIDDEN` "You may not do this to this content." | die Richtlinien des Besitzers | der Rolle die Richtlinie für diese Klasse/Sektion/diesen Teilbaum geben |
| `PENDING` nach einer Mutation | ein Workflow (Freigabe) hält sie fest | in der Administration freigeben |
| `BAD_USER_INPUT` "The value of the field ... could not be stored." | der Datentyp hat den String abgelehnt | siehe [Datentypen in GraphQL](datentypen.md#felder-schreiben) |
| Upload abgelehnt | `MaxUploadSize`, `upload_max_filesize`/`post_max_size` von PHP, eine Upload-Prüfung | die Limits einheitlich erhöhen |
| Webhooks werden nicht gesendet | der Cron-Teil läuft nicht | `runcronjobs.php -q frequent` im Cron |
| Subscription-Stream schließt sofort | Puffern im Proxy, `max_execution_time`, `StreamTimeout` von Velocity | `X-Accel-Buffering: no` wird durchgereicht; Timeouts über `SubscriptionMaxDuration` |
| `Internal server error` (`INTERNAL`) | ein Fehler im Code oder ein defekter Datentyp | das Fehlerlog mit der Request-ID; melden Sie es |

## Performance-Tuning

**Was eine Anfrage kostet.**

| Anfrage | Kosten |
|---|---|
| gecachte gespeicherte Abfrage, frühe Antwort | ein Dateilesevorgang; keine Einstellungen, keine Datenbank; Ziel unter 13 ms |
| `304` einer gecachten gespeicherten Abfrage | weniger |
| gespeicherte Abfrage, Cache-Miss | der Kernel startet, das Schema wird aus seinem Cache geladen, die Abfrage läuft |
| Ad-hoc-Abfrage | dasselbe, jedes Mal |
| Mutation | die Operationen des Kernels: Veröffentlichen, Workflows, Caches, das Journal |
| Subscription | ein Prozess für bis zu `SubscriptionMaxDuration` Sekunden, eine Datenbankverbindung je gesendetem Ereignis |

**Messen** Sie mit der Konsole:

```bash
./console exp:graphql:bench --url=https://www.example.com/api/graphql --id=articles
./console exp:graphql:bench --url=https://www.example.com/api/graphql --id=articles \
    --variables='{"limit":50}' --query-file=queries/articles.graphql --requests=200 --runs=3
GRAPHQL_BENCH_TOKEN=$KEY ./console exp:graphql:bench --url=... --id=articles --rows=get,post,kernel
```

Zeilen: `get` (gecachtes `GET`), `304`, `post` (gecachtes JSON-`POST`), `kernel` (ein Formular-`POST`, das den Kernel
startet), `uncached` (eine Ad-hoc-Abfrage). Gecachte Antworten müssen innerhalb von 33 ms kommen (harte Grenze), mit
Zielwerten von 20 ms und dann 13 ms für den Median und p95. Exit-Code 1, wenn eine gecachte Zeile über der Grenze liegt.

**Stellschrauben, die wirksamsten zuerst:**

1. **Gespeicherte Abfragen für jede öffentliche Seite.** Sie werden gecacht und beantwortet, bevor der Kernel startet.
2. **Stabile Anfrageformen.** Der Cache-Schlüssel enthält den Query String so, wie er gesendet wurde: Bauen Sie ihn
   immer auf dieselbe Weise (`id`, dann `variables`, dieselbe Reihenfolge der JSON-Schlüssel).
3. **Weniger, breitere Abfragen.** Aliase und Fragmente statt mehrerer Anfragen; der Batch-Loader holt eine ganze Ebene
   von Relationen, Besitzern und Elternknoten auf einmal, sodass eine Seite mit 50 Artikeln samt Autoren einige wenige
   Abfragen kostet.
4. **Kleine Seiten.** `limit`/`first` so klein, wie die Seite zeigt; verschachteln Sie Listen nie ohne Not.
5. **`ETag`/`304`** in Clients.
6. **Ihr eigener Cache** im Frontend, nach Tags geleert ([Cache-Tags und Invalidierung](caching-und-invalidierung.md)).
7. **Velocity** (persistente Worker) für nicht gecachte Anfragen: kein Bootstrap je Anfrage.
8. **Suche** mit Solr (ezfind) auf großen Installationen; die eigene Suchmaschine des Kernels fragt die Datenbank ab.
9. **Bildaliase** im Voraus erzeugt (nach dem Veröffentlichen, durch die Job-Warteschlange: `image.alias.generate`),
   damit eine erste Anfrage nicht auf einen warten muss.
10. **OPcache** mit genug Speicher für den Kernel und die Schema-Klassen.

**Einstellungen, die Sicherheit gegen Geschwindigkeit tauschen:**

| Einstellung | Wirkung |
|---|---|
| `CredentialCacheTtl` höher | mehr angemeldete Anfragen werden früh beantwortet; ein widerrufenes Token liest so lange gecachte Antworten (Schlüssel werden bei einer Änderung sofort vergessen) |
| `ResponseCacheTtl` | zählt nur ohne Veröffentlichungen; 0 behält Einträge bis zum nächsten Ablauf |
| `MaxComplexity`, `MaxListLimit` höher | größere Abfragen erlaubt; mehr Last je Anfrage |
| `SubscriptionPollInterval` niedriger | schnellere Ereignisse, mehr Dateilesevorgänge je offenem Stream |

## Mehrere Server

Auf mehreren Webservern hinter einem Load Balancer:

- **Gespeicherte Abfragen** müssen auf jedem Server vorhanden sein: Speichern Sie sie auf jedem (als Teil des
  Deployments), oder nutzen Sie `var/<site>/graphql/persisted/` gemeinsam (den gemeinsamen Speicher des DFS-Clusters
  oder einen gemeinsamen Mount).
- **Der Antwort-Cache, der Cache der Anmeldedaten und die Ratenzähler** gelten je Server, sofern `var/cache/graphql/`
  nicht gemeinsam genutzt wird. Ein Cache je Server ist in Ordnung; die Ratenlimits zählen dann je Server (das
  wirksame Limit wird mit der Anzahl der Server multipliziert).
- **Das Journal** muss eines sein: Nutzen Sie `var/<site>/graphql/events/` (und `webhooks/`, `subscriptions/`) gemeinsam
  zwischen den Servern, sonst ist eine Veröffentlichung auf Server A für Subscriptions auf Server B und für die auf B
  laufenden Webhooks unsichtbar. Führen Sie den Cron-Teil `graphqlwebhooks` nur auf **einem** Server aus (die Sperrdatei
  gilt je Verzeichnis: Auf einem gemeinsamen Verzeichnis sind auch zwei Server sicher).
- **Ablauf**: Eine Veröffentlichung auf A lässt den Antwort-Cache von A ablaufen; der von B läuft ab, wenn B seine
  eigenen View-Caches leert (Cluster-Handler geben das weiter), oder nach `ResponseCacheTtl`.
- **Schlüssel** liegen in der Datenbank: per Definition gemeinsam genutzt. Das Schlüssellimit von `rest.ini` (APCu) gilt
  je Server.

## Velocity

Unter Velocity (dem Server von Exponential mit persistenten Workern) verhält sich die API gleich, mit drei
Unterschieden:

- Nicht gecachte Anfragen sind schneller (kein Bootstrap). Eine geänderte Kernel-Klasse oder Einstellung erreicht die
  Worker erst nach `exp:velocity restart` (deployen Sie mit `exp:velocity deploy`).
- Subscriptions sind auch als WebSockets verfügbar (`graphql-transport-ws`); die Brücke von Velocity öffnet für jede
  davon den SSE-Stream. Jeder offene Stream hält einen Worker innerhalb von `StreamShare`; `SubscriptionMaxDuration`
  muss unter `StreamTimeout` von Velocity (300 s) bleiben.
- Dateien unter `var/` können von root (Velocity) und vom Site-Benutzer (PHP-FPM) geschrieben werden; die API sorgt
  dafür, dass sie Besitzer und Gruppe ihres Verzeichnisses übernehmen.

## Sicherungen und Notfallwiederherstellung

| Sichern | Warum |
|---|---|
| die Datenbank | Schlüssel (`expapikey`), Webhook-Endpunkte, die in Setup > GraphQL oder über die API angelegt wurden (`exp_webhook_endpoint`), Inhalte, das Audit |
| `var/<site>/graphql/persisted/` | Clients rufen diese Abfragen über ihren Namen auf |
| `settings/override/graphql.ini.append.php`, `rest.ini.append.php` | die Schalter, Webhooks, CORS |
| der Geheimnisspeicher (Setup > Secrets) und `EXP_SECRET_KEY` / `var/secrets/exp_secret.key` | Signaturgeheimnisse der Webhooks; Vorschau-Tokens hängen vom geheimen Schlüssel ab |
| die Regeln des Request Shield | Ihre API-Regeln |

Nicht nötig: der Antwort-Cache, die Ratenzähler, das Journal (nach einer Wiederherstellung sollten sich Empfänger durch
einen vollständigen Durchlauf neu synchronisieren), die Outbox (verlorene Zustellungen können aus dem Journal erneut
abgespielt werden, wenn es erhalten geblieben ist).

Nach der Wiederherstellung einer älteren Datenbank: Schlüssel, die nach der Sicherung angelegt wurden, existieren nicht
mehr (`401`), Schlüssel, die danach widerrufen wurden, sind wieder gültig: Widerrufen Sie sie erneut.

## Konsolenbefehle

| Befehl | Tut |
|---|---|
| `exp:graphql:enable` / `exp:graphql:disable` | die API oder die Mutationen je Siteaccess ein- und ausschalten, CORS-Origins, ein Schlüssel |
| `exp:graphql:status` | der Zustand, die Bibliothek, die Limits, der Schema-Hash, Klassen, reine String-Datentypen, Erweiterungen, Ereignisarten |
| `exp:graphql:schema` | das Schema: `sdl`, `json` oder `summary`, `--output` |
| `exp:graphql:query` | eine Abfrage als ein Benutzer (`--as`), eine Datei, eine gespeicherte Abfrage (`--id`) ausführen, `--format=table` |
| `exp:graphql:persist` | gespeicherte Abfragen prüfen, speichern, auflisten und entfernen |
| `exp:graphql:keys` | API-Schlüssel mit GraphQL-Scopes auflisten, anlegen und widerrufen |
| `exp:graphql:public-key` | ein öffentlicher Leseschlüssel mit seinem nur lesenden Besitzer (Rolle, versteckte Gruppe, Benutzer) in einem Schritt; auflisten, widerrufen |
| `exp:graphql:schema:export` | die SDL eines Siteaccess in eine Datei, mit ihrem Hash in `<file>.sha` |
| `exp:graphql:webhooks` | Webhooks auflisten, hinzufügen, entfernen, testen; zustellen; das Log; `--import` in die Tabelle `exp_webhook_endpoint`; `--rotate` mit `--grace`; `--replay` mit `--from`, `--to`, `--result` |
| `exp:api:contract`, `exp:api:contract:check` | die Versionen und Hashes des Vertrags (`--check=<hash>`); eine brechende Änderung gegenüber einem gesicherten OpenAPI-Dokument |
| `exp:api:openapi:export`, `exp:api:operations:export` | das OpenAPI-Dokument eines Siteaccess (`--core`: ohne Klassen); das Dokument jeder Operation der Funktionsbereiche |
| `exp:api:ezjscore:inventory` | die ezjscore-Serverfunktionen, die eine Site überbrücken könnte ([Die Dienste-Brücke](dienste-bruecke.md)) |
| `exp:graphql:starter` | ein Starter-Frontend schreiben (html, next, nuxt, astro, expo) |
| `exp:graphql:bench` | den Endpunkt messen |
| `php bin/php/ezcache.php --clear-id=graphql` | den Antwort-Cache ablaufen lassen |

Jeder Befehl, der etwas ändert, zeigt, was er tun würde, und schreibt nur mit `--apply`.

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [CORS, Ratenlimits und der Request Shield](cors-ratenlimits-und-request-shield.md) ·
  [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md) · [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md)
- Die Funktionsseite: [Die GraphQL-API](../funktionen/6.0/graphql.md)
