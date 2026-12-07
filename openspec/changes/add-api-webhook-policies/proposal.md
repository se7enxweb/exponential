# Proposal

Set 12 (webhooks): the webhooks get their own policy functions, `webhook/read` and `webhook/manage`, instead of
`graphql/administrate` alone. Meant for upstream.

## Why

Handing someone the webhooks (to watch deliveries, or to manage the end points of a front end) meant giving them
`graphql/administrate`, which also switches the API and its mutations, clears the response cache and shows every
user's keys.

## What Changes

- A kernel module `webhook` (`kernel/webhook/module.php`, no views, `module.ini ModuleList[]`) with the functions
  `read` (the end points, their state, the delivery log, the event kinds) and `manage` (add, change, remove, rotate,
  test, replay; includes `read`).
- `expGraphQLWebhooks::mayRead( $user )` and `mayManage( $user )`: the one decision for the page and the API.
  `graphql/administrate` keeps both: the upgrade path, nobody loses access.
- The set `webhooks`: the reads use `mayRead`, the test and the changes `mayManage` (descriptor `access`).
- Setup > GraphQL: the webhooks section is shown with `mayRead` (no data is handed to the template otherwise) and its
  actions run with `mayManage`; the rest of the page stays `graphql/administrate`.
- `rest.ini [ApiKeySettings] Scopes[webhooks]=webhook/manage,graphql/administrate`: a scope's policy may name
  alternatives, comma separated, one of them is enough (`expApiKey::policyHeld()`, used when a key is made and on
  every request).
- Upgrade notes `doc/eng-us/bc/6.0/webhook-policies.md` and `doc/ger-de/bc/6.0/webhook-richtlinien.md`.

## Impact

Roles with `graphql/playground` but not `graphql/administrate` no longer see the webhooks section (end point addresses
and the delivery log); they get it with `webhook/read`. The documents (OpenAPI, SDL) do not change: policies are not
part of them.
