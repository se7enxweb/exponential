# The webhooks API

**What this is.** The feature set `webhooks` ([Feature sets](feature-sets.md)) manages the webhooks of the
installation ([Events, webhooks and subscriptions](events-and-webhooks.md)) through the API contract instead of the
console alone: the end points with their state, the delivery log, a signed test ping, and every event kind an end point
can ask for.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `webhooks.list` | `GET /api/content/v1/webhooks/endpoints` | `webhooksList` | every end point: address, events, filters, payload, delivery, enabled, `secretSet`, `problem`, warnings, waiting and failed deliveries, last result |
| `webhooks.get` | `GET /api/content/v1/webhooks/endpoints/{name}` | `webhooksGet` | one end point |
| `webhooks.deliveries` | `GET /api/content/v1/webhooks/deliveries[?endpoint=&result=&limit=]` | `webhooksDeliveries` | the delivery log (`deliveries.jsonl`), newest first; `result` sent, retry or gave-up |
| `webhooks.test` | `POST /api/content/v1/webhooks/endpoints/{name}/test` | `webhooksTest` (mutation) | sends a signed `ping` now; answers `sent`, the receiver's status, time and error |
| `webhooks.eventKinds` | `GET /api/content/v1/webhooks/event-kinds` | `webhooksEventKinds` | content kinds, `clear`, `ping`, and the kinds of installed packages with their descriptions |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=webhooks
```

## Examples

```bash
curl -s -H 'Authorization: Bearer expk_...' https://www.example.com/api/content/v1/webhooks/endpoints
```

```json
{"items":[{"name":"front","url":"https://front.example.com/hooks/in","events":["publish","trash"],"siteAccesses":[],
  "classes":[],"subtrees":[],"payload":"event","delivery":"outbox","enabled":true,"secretSet":true,"problem":null,
  "warnings":[],"waiting":0,"failed":0,"lastResult":"sent","lastTime":"2026-12-04T16:21:55+00:00"}]}
```

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' https://www.example.com/api/content/v1/webhooks/endpoints/front/test
# {"endpoint":"front","sent":true,"status":204,"ms":118,"error":null}
```

```graphql
mutation { webhooksTest(name: "front") { sent status error } }
{ webhooksDeliveries(endpoint: "front", result: "gave-up", limit: 20) { items { time event status error } } }
```

## No secrets in answers

- `url` is scheme, host, port and path: **a user part, a query or a fragment is never shown** (a receiver token in
  `?token=` stays on the server).
- The signing secret is never answered, nor its name in the secret store: only `secretSet`.
- The query and the query user of a `payload: query` end point are not answered.
- A test answers the receiver's status and error, not its body.

## Permissions

All five need `graphql/administrate` (as `exp:graphql:webhooks` does) and are never shown to a public request.
`webhooks.test` is a mutation: an API key needs the scope `edit` (or `graphql:write`).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | without `graphql/administrate`; `test` with a read-only key |
| 404 | `not_found` | no such end point; or the set is off |

## Next in this set

End points in a table besides the INI ones (create, update, delete through the API), secret rotation with a grace
period (two `v1=` signatures), replaying a delivery or a time range, and the policy functions `webhook/read` and
`webhook/manage`.

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`: descriptors, `graphql/administrate` only and never
public, no secret, password or token in an end point, the log newest first and filtered, the event kinds.

## Related pages

- [Events, webhooks and subscriptions](events-and-webhooks.md)
- [Feature sets: operations on the contract](feature-sets.md)
