# Health and status

**What this is.** The feature set `health` ([Feature sets](feature-sets.md)) tells monitors, load balancers and
operations dashboards how an installation is doing, through the API contract: a REST route, a GraphQL field and a
typed answer each.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `health.live` | `GET /api/content/v1/health/live` | `healthLive` | everybody | the PHP side answers (no database, no cache) |
| `health.ready` | `GET /api/content/v1/health/ready` | `healthReady` | everybody | database, var, cache and storage; 503 when one fails; the checks by name only for `setup/system_info` |
| `health.status` | `GET /api/content/v1/health/status` | `healthStatus` | `setup/system_info`, never a public request | versions, contract hashes, extensions with versions, job queue, webhooks, search engine, the checks |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

The content API must be on as well (`rest.ini [ContentApiSettings] Enabled`).

## For a monitor

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/api/content/v1/health/ready
```

`200` with `{"status":"ok","checks":[]}` while the site can serve; `503` with a problem document (`code`
`unavailable`) when the database cannot be reached or a directory is not writable. Use `live` for a liveness probe
(a process that answers) and `ready` for a readiness probe (a node that should get traffic).

Anonymous answers of `live` and `ready` are cacheable for `[ContentApiSettings] AnonymousMaxAge` seconds by a shared
cache; point a monitor past the cache, or lower that setting, if you need every probe to reach PHP.

## For a dashboard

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

`hashes` lets a deployment check that the contract a front end was generated from is still current (compare with the
hash in the generated client, or run `./console exp:api:contract --check=<hash>`). The answer never contains a path,
a setting value or a secret.

## Permissions

| Operation | Policy | Public request (anonymous, public read key) |
|---|---|---|
| `health.live` | public | yes |
| `health.ready` | public | yes, without the names of the checks |
| `health.status` | `setup/system_info` | never (internal) |

An API key needs the scope `read` (or `graphql:read`).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 503 | `unavailable` | `ready`: a check failed; `checks` in the problem document for `setup/system_info` |
| 401 / 403 | `unauthorized` / `forbidden` | `status` without `setup/system_info` |
| 404 | `not_found` | the set is off |

## Related commands

`./console exp:systeminfo --json` (the full system report, on the server), `./console exp:graphql:status`,
`./console exp:api:contract`.

## Tests

`tests/tests/kernel/classes/api/expApiHealthOperationsTest.php`: valid descriptors, who sees which operation, the
answers of `live` and `status` fitting their schemas, `ready` with its checks only for `setup/system_info`.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Operations](operations.md): monitoring the headless APIs
