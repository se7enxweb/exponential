# The webhooks API

**What this is.** The feature set `webhooks` ([Feature sets](feature-sets.md)) manages the webhooks of the
installation ([Events, webhooks and subscriptions](events-and-webhooks.md)) through the API contract instead of the
console alone: the end points with their state, the delivery log, a signed test ping, every event kind an end point
can ask for, and adding, changing and removing end points with their signing secrets.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `webhooks.list` | `GET /api/content/v1/webhooks/endpoints` | `webhooksList` | every end point: address, events, filters, payload, delivery, enabled, `secretSet`, `problem`, warnings, waiting and failed deliveries, last result, `source` (`ini` or `table`), `readOnly` (an end point of `graphql.ini`) |
| `webhooks.get` | `GET /api/content/v1/webhooks/endpoints/{name}` | `webhooksGet` | one end point |
| `webhooks.deliveries` | `GET /api/content/v1/webhooks/deliveries[?endpoint=&result=&limit=]` | `webhooksDeliveries` | the delivery log (`deliveries.jsonl`), newest first; `result` sent, retry or gave-up; `limit` 1 to 500 (default 50), from the last 5000 lines of the log |
| `webhooks.test` | `POST /api/content/v1/webhooks/endpoints/{name}/test` | `webhooksTest` (mutation) | sends a signed `ping` now; answers `sent`, the receiver's status, time and error |
| `webhooks.eventKinds` | `GET /api/content/v1/webhooks/event-kinds` | `webhooksEventKinds` | content kinds, `clear`, `ping`, and the kinds of installed packages with their descriptions |
| `webhooks.create` | `POST /api/content/v1/webhooks/endpoints` | `webhooksCreate` (mutation) | a new end point (`name`, `url`, and `events`, `siteAccesses`, `classes`, `subtrees`, `delivery`, `enabled`); answers it with its **signing secret, shown this once** |
| `webhooks.update` | `PATCH /api/content/v1/webhooks/endpoints/{name}` | `webhooksUpdate` (mutation) | changes what is named, the rest stays; the signing secret stays (`secret` is null) |
| `webhooks.delete` | `DELETE /api/content/v1/webhooks/endpoints/{name}` | `webhooksDelete` (mutation) | removes the end point and its own signing secret; deliveries still waiting for it are given up at the next run |
| `webhooks.secret.rotate` | `POST /api/content/v1/webhooks/endpoints/{name}/secret` `{"graceSeconds":86400}` | `webhooksSecretRotate` (mutation) | a new signing secret, shown this once; every delivery from now on, waiting ones included, is signed with it, and with `graceSeconds` also with the old one until `graceUntil` |
| `webhooks.replay` | `POST /api/content/v1/webhooks/deliveries/replay` `{"delivery":"..."}` or `{"endpoint":"front","from":"...","to":"..."}` | `webhooksReplay` (mutation) | sends a delivery again with its own delivery id, or the deliveries of an end point in a time range; answers each with `queued` or the `reason` it was not |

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
  "warnings":[],"waiting":0,"failed":0,"lastResult":"sent","lastTime":"2026-12-04T16:21:55+00:00",
  "source":"table","readOnly":false}]}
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

The changes run the code of Setup > GraphQL (`expGraphQLWebhooks::save()`, `removeEndpoint()`, `rotate()`): a new end
point is a row of the table `exp_webhook_endpoint` (next section), its signing secret goes to the secret store (Setup >
Secrets) as `graphql.webhook.<name>`. End points of `graphql.ini` are read-only here: `webhooks.update` and
`webhooks.delete` answer 409 `ini_endpoint`; `webhooks.test` and `webhooks.secret.rotate` work on both kinds, since the
secret is in the secret store either way.

## End points in the database

End points live in two places, and `webhooks.list` shows both with `source` (`ini` or `table`) and `readOnly`:

- **`graphql.ini`**: `[GraphQLWebhooks] EndpointList[]` and a `[GraphQLWebhook_<name>]` block each, as before. The
  console's `--add` still writes them to `settings/override`. Read-only for the API.
- **The table `exp_webhook_endpoint`**: one row per end point with the same fields: the address, the filters as JSON
  (events, siteaccesses, classes, subtrees, payload, delivery), the *name* of the signing secret and whether it is on.
  The secret itself is never in the row: it stays in the secret store, encrypted. `webhooks.create` and Setup >
  GraphQL create end points here.

When both have an end point of the same name, the `graphql.ini` one is used; the console lists the row as shadowed.
Without the table (an installation before the upgrade step `6.0.15-webhook-endpoint-table`), `webhooks.create` and
Setup > GraphQL write `settings/override` as before.

Moving the end points of `settings/override` into the table (a dry run unless `--apply`):

```bash
./console exp:graphql:webhooks --import            # DRY RUN would move front into the table ...
./console exp:graphql:webhooks --import --apply    # every end point of graphql.ini
./console exp:graphql:webhooks --import=front --apply
# PASS front is a row of exp_webhook_endpoint now; its signing secret, cursor and waiting deliveries stay
```

An imported end point keeps its name, its settings and the name of its signing secret, so the secret, a rotation in its
grace period, the cursor and the waiting deliveries stay as they are; its block leaves `settings/override`. An end
point set in another settings file (a siteaccess, an extension) is imported, and the console warns that the settings
block still wins until it is taken out there. A name the table already has is skipped. Upgrade notes:
[webhook end points in the database](../bc/6.0/webhook-endpoint-table.md).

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
  answers it again. Keep it in the receiver at once. Without `graceSeconds` a rotation replaces it at once; with it the
  old secret keeps signing beside the new one for that long (below).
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

The reads (`webhooks.list`, `get`, `deliveries`, `eventKinds`) need `webhook/read`; the test and the changes need
`webhook/manage`, which includes `webhook/read`. **`graphql/administrate` keeps both** (the upgrade path: it was the
policy before these functions; [upgrade notes](../bc/6.0/webhook-policies.md)). Setup > GraphQL decides the same way
(`expGraphQLWebhooks::mayRead()`, `mayManage()`). None is ever shown to a public request.
`webhooks.test` is a mutation: an API key needs the scope `edit` (or `graphql:write`). `webhooks.create`, `update`,
`delete`, `secret.rotate` and `replay` need a key of the scope `webhooks` (`rest.ini [ApiKeySettings]
Scopes[webhooks]=webhook/manage,graphql/administrate`: its owner needs one of them).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | reads without `webhook/read`, `webhook/manage` or `graphql/administrate`; `test` and changes without `webhook/manage` or `graphql/administrate`; `test` with a read-only key |
| 404 | `not_found` | no such end point; a delivery in neither the outbox, `failed/` nor the log (`webhooks.replay`); a replay range for an end point that does not exist; or the set is off |
| 409 | `exists` | `webhooks.create` with the name of an end point that exists (change it with `webhooks.update`) |
| 409 | `ini_endpoint` | `webhooks.update` or `webhooks.delete` of an end point of `graphql.ini` (change it in the settings, or `--import` it) |
| 422 | `invalid` | an address, event, siteaccess or name that would not work; rotating a secret read from the environment; a replay naming both a delivery and a range, a range over 7 days, a `to` before `from`, or a time that is not ISO 8601 |
| 422 | `recipient_only` | an event kind meant for one recipient |
| 500 | `not_written` | the row of `exp_webhook_endpoint` could not be written, or (without the table) the settings file (permissions of `settings/override`) |
| 500 | `secret_not_stored` | the secret store could not keep the secret (Setup > Secrets); the end point is saved, `webhooks.secret.rotate` makes one |

## Rotating with a grace period

`webhooks.secret.rotate` with `graceSeconds` (0 to 604800, 7 days; default 0: the old secret is gone at once) keeps the old secret in the secret store as
`<secret name>.previous` until `graceUntil`. Until then every request carries two signatures, the new secret's first:

```text
X-Exponential-Signature: sha256=<hex with the new secret>, sha256=<hex with the old secret>
```

A receiver is valid when one of them matches its secret (the examples of
[Verifying the signature](events-and-webhooks.md#verifying-the-signature) and `verifyWebhook()` do), so it can switch
at any moment in the period. Once the period ends the old secret is removed and one signature is sent again. A second
rotation, with or without a period, ends a period still running; deleting the end point removes both secrets. The two
values use the signature scheme the installation has always used (`sha256=`); there is no second scheme.

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' -d '{"graceSeconds":86400}' \
  https://www.example.com/api/content/v1/webhooks/endpoints/front/secret
# {"name":"front","secret":"4b1e...64 hexadecimal digits","graceUntil":"2026-12-06T12:00:00Z"}
```

The console does the same through the same code (`expGraphQLWebhooks::rotate()`, refused for the same reasons by
`rotateRefusal()`); without `--apply` it only says what it would do:

```bash
./console exp:graphql:webhooks --rotate=front --grace=86400 --apply
# PASS the new signing secret of front, shown this once: ...
# PASS until 2026-12-06T12:00:00Z every delivery carries both signatures ...
```

## Sending deliveries again

`webhooks.replay` sends a delivery again **with its own delivery id**, so a receiver that de-duplicates by
`X-Exponential-Delivery` sees the same delivery (the attempt counts from 1 again; the timestamp and signature are new):

- a delivery given up (in `failed/`) goes back to the outbox;
- a delivery that was sent is rebuilt from the event journal while the journal still keeps its event
  (`JournalMaxBytes` and the number of files kept); afterwards `event_gone`;
- `{"endpoint", "from", "to", "result"}` replays the deliveries of one end point logged in that time (at most 7 days, at
  most 100 deliveries; `more` says there were more), by the result of their last attempt: `gave-up` (default), `sent`
  or `any`.

Replays always go through the outbox (also for `Delivery=queue`: the job queue keys a job by the delivery id and would
answer the job it ran already) and are sent by the next run of the cron part. Each delivery is answered with `queued`,
or with a `reason`: `pending` (still waiting), `endpoint_gone`, `event_gone` (also a test ping), `not_wanted` (the end
point no longer asks for the event), `recipient_only` (an event for one recipient: never to a webhook), `not_found` (no such delivery), `not_written`.

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
  -d '{"endpoint":"front","from":"2026-12-05T08:00:00Z","to":"2026-12-05T10:00:00Z"}' \
  https://www.example.com/api/content/v1/webhooks/deliveries/replay
# {"items":[{"delivery":"1796474501633366-f2f3bf8a","endpoint":"front","queued":true,"reason":null}],"more":false}
```

On the console, `--replay` takes a delivery id, or an end point with `--from`, `--to` and `--result`; it calls
`replay()` and `replayRange()` and checks the range with `replayRangeProblem()`, as the operation does. Without
`--apply` it is a dry run that makes every check and writes nothing; with it, the exit code is 1 when a delivery was
not queued (its reason is printed), 2 for a delivery that is not there or a range over 7 days.

```bash
./console exp:graphql:webhooks --replay=1796474501633366-f2f3bf8a --apply
./console exp:graphql:webhooks --replay=front --from=2026-12-05T08:00:00Z --to=2026-12-05T10:00:00Z --apply
# 1796474501633366-f2f3bf8a  front            queued in the outbox
# PASS 1 deliveries queued again, 0 not; the cronjob part graphqlwebhooks (or --deliver --apply) sends them
```

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`: descriptors, `webhook/read` and `webhook/manage` (or `graphql/administrate`) and never
public, no secret, password or token in an end point, the log newest first and filtered, the event kinds, the changes
with the scope `webhooks`, settings merged over the current ones, Setup > GraphQL calling the same functions.
`tests/tests/kernel/classes/graphql/expGraphQLWebhookEndpointTableTest.php`: a row's settings round trip without a
secret, `source`, 409 `ini_endpoint`, nothing read without the table, the table in every engine's schema and update
file, the upgrade step.

## Related pages

- [Events, webhooks and subscriptions](events-and-webhooks.md)
- [Feature sets: operations on the contract](feature-sets.md)
