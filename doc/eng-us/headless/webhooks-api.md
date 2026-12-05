# The webhooks API

**What this is.** The feature set `webhooks` ([Feature sets](feature-sets.md)) manages the webhooks of the
installation ([Events, webhooks and subscriptions](events-and-webhooks.md)) through the API contract instead of the
console alone: the end points with their state, the delivery log, a signed test ping, every event kind an end point
can ask for, and adding, changing and removing end points with their signing secrets.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `webhooks.list` | `GET /api/content/v1/webhooks/endpoints` | `webhooksList` | every end point: address, events, filters, payload, delivery, enabled, `secretSet`, `problem`, warnings, waiting and failed deliveries, last result |
| `webhooks.get` | `GET /api/content/v1/webhooks/endpoints/{name}` | `webhooksGet` | one end point |
| `webhooks.deliveries` | `GET /api/content/v1/webhooks/deliveries[?endpoint=&result=&limit=]` | `webhooksDeliveries` | the delivery log (`deliveries.jsonl`), newest first; `result` sent, retry or gave-up |
| `webhooks.test` | `POST /api/content/v1/webhooks/endpoints/{name}/test` | `webhooksTest` (mutation) | sends a signed `ping` now; answers `sent`, the receiver's status, time and error |
| `webhooks.eventKinds` | `GET /api/content/v1/webhooks/event-kinds` | `webhooksEventKinds` | content kinds, `clear`, `ping`, and the kinds of installed packages with their descriptions |
| `webhooks.create` | `POST /api/content/v1/webhooks/endpoints` | `webhooksCreate` (mutation) | a new end point (`name`, `url`, and `events`, `siteAccesses`, `classes`, `subtrees`, `delivery`, `enabled`); answers it with its **signing secret, shown this once** |
| `webhooks.update` | `PATCH /api/content/v1/webhooks/endpoints/{name}` | `webhooksUpdate` (mutation) | changes what is named, the rest stays; the signing secret stays (`secret` is null) |
| `webhooks.delete` | `DELETE /api/content/v1/webhooks/endpoints/{name}` | `webhooksDelete` (mutation) | removes the end point and its own signing secret; deliveries still waiting for it are given up at the next run |
| `webhooks.secret.rotate` | `POST /api/content/v1/webhooks/endpoints/{name}/secret` | `webhooksSecretRotate` (mutation) | a new signing secret, shown this once; every delivery from now on, waiting ones included, is signed with it |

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

## Adding and changing end points

The changes run the code of Setup > GraphQL (`expGraphQLWebhooks::save()`, `removeEndpoint()`, `rotateSecret()`): an end
point is written to `settings/override/graphql.ini.append.php` (`[GraphQLWebhooks] EndpointList[]` and its
`[GraphQLWebhook_<name>]` block), its signing secret to the secret store (Setup > Secrets) as
`graphql.webhook.<name>`. End points set in other settings files can be changed too: the override wins.

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
  -d '{"name":"front","url":"https://front.example.com/hooks/in","events":["publish","trash"],"classes":["article"]}' \
  https://www.example.com/api/content/v1/webhooks/endpoints
# {"endpoint":{"name":"front",...,"secretSet":true},"secret":"9f2c...64 hexadecimal digits"}
```

```graphql
mutation { webhooksUpdate(name: "front", enabled: false) { endpoint { enabled } secret } }
mutation { webhooksSecretRotate(name: "front") { secret } }
```

- **The secret is answered once**, by the call that made it (`webhooks.create`, `webhooks.secret.rotate`); no read
  answers it again. Keep it in the receiver at once. Rotation replaces it at once: there is no period with two
  signatures, so update the receiver right after the call (or accept both secrets there for a moment).
- What the API never sets: the secret's name (`env:VARIABLE` end points keep reading the environment, and rotation
  answers 422 for them), `payload: query` with its persisted query and the user it runs as. Those stay where the
  console or the settings put them; `webhooks.update` keeps them.
- **Events meant for one recipient never go to a webhook**: an end point that names such a kind (a package kind
  declared with `recipient`, such as `notification.created`) is refused with 422 `recipient_only`. A namespace
  (`notification.*`) is accepted; its recipient kinds are left out when events are sent.
- The address is checked as on the console: `http://` or `https://` with a host, no user or password in it.

## No secrets in answers

- `url` is scheme, host, port and path: **a user part, a query or a fragment is never shown** (a receiver token in
  `?token=` stays on the server).
- The signing secret is never answered, nor its name in the secret store: only `secretSet`; a new secret only once,
  by the call that made it.
- The query and the query user of a `payload: query` end point are not answered.
- A test answers the receiver's status and error, not its body.

## Permissions

All need `graphql/administrate` (as `exp:graphql:webhooks` does) and are never shown to a public request.
`webhooks.test` is a mutation: an API key needs the scope `edit` (or `graphql:write`). `webhooks.create`, `update`,
`delete` and `secret.rotate` need a key of the scope `webhooks` (`rest.ini [ApiKeySettings] Scopes[webhooks]`, owner
with `graphql/administrate`).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | without `graphql/administrate`; `test` with a read-only key |
| 404 | `not_found` | no such end point; or the set is off |
| 409 | `exists` | `webhooks.create` with the name of an end point that exists (change it with `webhooks.update`) |
| 422 | `invalid` | an address, event, siteaccess or name that would not work; rotating a secret read from the environment |
| 422 | `recipient_only` | an event kind meant for one recipient |
| 500 | `not_written` | the settings file could not be written (permissions of `settings/override`) |
| 500 | `secret_not_stored` | the secret store could not keep the secret (Setup > Secrets); the end point is saved, `webhooks.secret.rotate` makes one |

## Next in this set

Secret rotation with a grace period (two `v1=` signatures), replaying a delivery or a time range, and the policy
functions `webhook/read` and `webhook/manage`.

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`: descriptors, `graphql/administrate` only and never
public, no secret, password or token in an end point, the log newest first and filtered, the event kinds, the changes
with the scope `webhooks`, settings merged over the current ones, Setup > GraphQL calling the same functions.

## Related pages

- [Events, webhooks and subscriptions](events-and-webhooks.md)
- [Feature sets: operations on the contract](feature-sets.md)
