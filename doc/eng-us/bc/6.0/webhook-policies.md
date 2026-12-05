# Webhooks get their own policy functions: webhook/read and webhook/manage

Read this page if you upgrade an installation that uses webhooks (graphql.ini `[GraphQLWebhooks]`), gives roles
`graphql/administrate`, or makes API keys with the scope `webhooks`. The webhooks themselves are taught in
[Events and webhooks](../../headless/events-and-webhooks.md) and [The webhooks API](../../headless/webhooks-api.md).

## In short

| | |
|---|---|
| What changed | A new kernel module `webhook` (no views) with the policy functions `webhook/read` (see the end points, their state, the delivery log, the event kinds) and `webhook/manage` (add, change, remove, a new signing secret, test, send deliveries again; includes `webhook/read`). They are checked by Setup > GraphQL (section Webhooks) and by the feature set `webhooks` of the API, instead of `graphql/administrate` alone. `rest.ini [ApiKeySettings] Scopes[webhooks]` is `webhook/manage,graphql/administrate`: a scope's policy may now name alternatives, comma separated, one of them is enough. |
| Who is affected | Roles with `graphql/playground` but without `graphql/administrate`: they no longer see the webhooks section of Setup > GraphQL (it shows end point addresses and the delivery log); give them `webhook/read`. Overrides of `design:graphql/playground.tpl` (new variables `can_read_webhooks`, `can_manage_webhooks`). Settings overrides that set `Scopes[webhooks]`. |
| What stays | **Nobody with `graphql/administrate` loses anything**: it keeps both new functions (`expGraphQLWebhooks::mayRead()`, `mayManage()`), on the page, in the API and for the scope `webhooks`. `exp:graphql:webhooks` runs on the console as before. |
| How to check | Roles and policies lists the module `webhook` with `read` and `manage`; with the set on, `/api/operations` of a user with only `webhook/read` lists `webhooks.list`, `get`, `deliveries`, `eventKinds` and no change. |
| How to fix | Nothing for most installations. To hand the webhooks to someone without the rest of `graphql/administrate`, give `webhook/read` or `webhook/manage` (and `graphql/playground` to open the page). Clear the INI and template caches, reload PHP-FPM and restart Velocity (`exp:velocity deploy`). |

## Who may do what

| | `webhook/read` | `webhook/manage` | `graphql/administrate` |
|---|---|---|---|
| See the webhooks section of Setup > GraphQL | yes | yes | yes |
| Add, change, test, remove there | no | yes | yes |
| `webhooks.list`, `get`, `deliveries`, `eventKinds` | yes | yes | yes |
| `webhooks.test`, `create`, `update`, `delete`, `secret.rotate`, `replay` | no | yes | yes |
| Make a key with the scope `webhooks` | no | yes | yes |
| The rest of Setup > GraphQL (switch the API, keys of every user, the cache) | no | no | yes |

The page itself still opens with `graphql/playground`. A role that should manage only the webhooks gets
`graphql/playground` and `webhook/manage`.

## A setting override of Scopes[webhooks]

A `settings/override/rest.ini.append.php` that sets `Scopes[webhooks]=graphql/administrate` keeps working: the old
holders keep the scope, but a role with only `webhook/manage` cannot make such a key. Remove the line, or write
`Scopes[webhooks]=webhook/manage,graphql/administrate`.

## Deprecation

`graphql/administrate` as the policy of the webhooks is kept for compatibility. A later major version may drop it
from `mayRead()`, `mayManage()` and `Scopes[webhooks]`; that will be announced in the changelog and on this page first.
