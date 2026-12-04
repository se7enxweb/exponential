# Zustand und Status

**Was das ist.** Der Funktionsbereich `health` ([Funktionsbereiche](funktionsbereiche.md)) teilt Monitoren,
Load-Balancern und Betriebs-Dashboards über den API-Vertrag mit, wie es einer Installation geht: jeweils eine
REST-Route, ein GraphQL-Feld und eine typisierte Antwort.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `health.live` | `GET /api/content/v1/health/live` | `healthLive` | alle | die PHP-Seite antwortet (ohne Datenbank, ohne Cache) |
| `health.ready` | `GET /api/content/v1/health/ready` | `healthReady` | alle | Datenbank, var, Cache und Storage; 503, wenn eins davon ausfällt; die Prüfungen mit Namen nur für `setup/system_info` |
| `health.status` | `GET /api/content/v1/health/status` | `healthStatus` | `setup/system_info`, nie eine öffentliche Anfrage | Versionen, Vertrags-Hashes, Erweiterungen mit Versionen, Job-Queue, Webhooks, Suchmaschine, die Prüfungen |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

Die Content-API muss ebenfalls eingeschaltet sein (`rest.ini [ContentApiSettings] Enabled`).

## Für einen Monitor

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/api/content/v1/health/ready
```

`200` mit `{"status":"ok","checks":[]}`, solange die Website ausliefern kann; `503` mit einem Problemdokument (`code`
`unavailable`), wenn die Datenbank nicht erreichbar oder ein Verzeichnis nicht beschreibbar ist. `live` für eine
Liveness-Probe (ein Prozess antwortet), `ready` für eine Readiness-Probe (ein Knoten soll Verkehr bekommen).

Anonyme Antworten von `live` und `ready` darf ein gemeinsamer Cache `[ContentApiSettings] AnonymousMaxAge` Sekunden
halten; einen Monitor am Cache vorbeiführen oder die Einstellung senken, wenn jede Probe PHP erreichen soll.

## Für ein Dashboard

```bash
curl -s -H 'Authorization: Bearer expk_...' https://www.example.com/api/content/v1/health/status
```

```json
{"status":"ok","kernel":"6.0.15","php":"8.5.13","siteaccess":"site",
 "api":{"version":1,"contentApi":true,"graphql":true,"sets":["health","operations"]},
 "hashes":{"openapi":"5b0e2c1d9a77","graphql":"c9c3e2203698","operations":"4ab0443e9071"},
 "extensions":[{"name":"ezjscore","version":"6.0.15"},{"name":"eztags","version":"2.4.34"}],
 "queue":{"available":true,"installed":true,"workers":2},
 "webhooks":[{"endpoint":"front","waiting":0,"failed":0,"lastResult":"sent","lastTime":1796376240}],
 "search":{"engine":"ezsearch"},
 "checks":[{"name":"database","ok":true,"ms":0.4},{"name":"var","ok":true,"ms":0},
           {"name":"cache","ok":true,"ms":0},{"name":"storage","ok":true,"ms":0}]}
```

```graphql
{ healthStatus { status kernel hashes { openapi graphql operations } queue { workers } webhooks { endpoint failed } } }
```

Mit `hashes` prüft ein Deployment, ob der Vertrag, aus dem ein Frontend generiert wurde, noch aktuell ist (mit dem
Hash im generierten Client vergleichen oder `./console exp:api:contract --check=<hash>` ausführen). Die Antwort
enthält nie einen Pfad, einen Einstellungswert oder ein Geheimnis.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage (anonym, öffentlicher Leseschlüssel) |
|---|---|---|
| `health.live` | öffentlich | ja |
| `health.ready` | öffentlich | ja, ohne die Namen der Prüfungen |
| `health.status` | `setup/system_info` | nie (intern) |

Ein API-Schlüssel braucht den Scope `read` (oder `graphql:read`).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 503 | `unavailable` | `ready`: eine Prüfung ist fehlgeschlagen; `checks` im Problemdokument für `setup/system_info` |
| 401 / 403 | `unauthorized` / `forbidden` | `status` ohne `setup/system_info` |
| 404 | `not_found` | der Bereich ist aus |

## Verwandte Befehle

`./console exp:systeminfo --json` (der vollständige Systembericht, auf dem Server), `./console exp:graphql:status`,
`./console exp:api:contract`.

## Tests

`tests/tests/kernel/classes/api/expApiHealthOperationsTest.php`: gültige Beschreibungen, wer welche Operation sieht,
die Antworten von `live` und `status` passend zu ihren Schemas, `ready` mit seinen Prüfungen nur für
`setup/system_info`.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Betrieb](betrieb.md): Überwachung der Headless-APIs
