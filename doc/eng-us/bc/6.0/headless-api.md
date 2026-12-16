# The headless API in 6.0.15: what an upgrade brings and what to do

Read this page if you upgrade an installation to Exponential 6.0.15 and want to know what the headless features (the
GraphQL API, the content REST API with its OpenAPI document, the feature sets, webhooks, API keys) change for it. The
features themselves are taught in [Headless Exponential: start here](../../headless/README.md).

## In short

| | |
|---|---|
| What changed | 6.0.15 is the first release with the headless features: the GraphQL API at `/api/graphql` (queries, mutations, persisted queries, subscriptions), the content REST API at `/api/content/v1` with an OpenAPI 3.1 document at `/api/openapi.json` and the SDL at `/api/graphql/schema.graphql`, the feature sets of the operation catalogue, the event journal with signed webhooks, personal API keys with scopes and public read keys, CORS for the REST layer. |
| Who is affected | Every installation: the GraphQL API, the content REST API and the contract documents are **on by default** in every siteaccess, and anonymous requests read the public contract (only the classes and fields the role *Anonymous* may read, never users, user groups or settings). An installation with its own routes under `/api/` should check for clashes. The feature sets, webhooks, mutations of the live editor and CORS stay off until switched on. |
| What stays | The REST API v1/v2 (`/api/ezp/v1`, `/api/ezp/v2`), ezjscore and expservices answer as before. Templates, the administration and the content model are untouched. Nothing on the server needs Node.js. |
| How to check | `./console exp:upgrade --plan` lists the database steps still to run; `./console exp:graphql:status --siteaccess=site` shows the API's state; `curl -s https://www.example.com/api/content/v1/version` answers once it is on. |
| How to fix | Run `./console exp:upgrade` (or the SQL update file of your engine), then `exp:velocity deploy` (or clear the INI caches, reload PHP-FPM and restart Velocity). Keep the API off where you do not want it: `./console exp:graphql:disable --siteaccess=site --apply` (or graphql.ini `Enabled=disabled` in `settings/override`); keep the contract to signed-in requests with `Introspection=signed-in`. |

## The database steps

The upgrade adds these tables and rows; `./console exp:upgrade` applies each step once, on every supported engine
(`update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql` for MySQL/MariaDB, PostgreSQL and SQLite):

| Step | What |
|---|---|
| `6.0.15-api-key-table` | the table `expapikey`: personal API keys (only a hash of the secret is stored) |
| `6.0.15-webhook-endpoint-table` | the table `exp_webhook_endpoint`: webhook end points made in Setup > GraphQL or through the API ([webhook-endpoint-table.md](webhook-endpoint-table.md)) |
| `6.0.15-oauth-authorize-policy` | the policy `oauth/authorize` for the roles that may authorize OAuth applications ([oauth-authorize-policy.md](oauth-authorize-policy.md)) |
| `6.0.15-oauth-pkce-columns` | PKCE for the OAuth server ([oauth-pkce.md](oauth-pkce.md)) |
| `6.0.15-user-notification-tables`, `6.0.15-mail-preference-tables`, `6.0.15-bookmark-*` | the kernel tables the feature sets `notifications`, `mailpreferences` and `bookmarks` read |

## Switching it on, step by step

1. **The GraphQL API** is on in every siteaccess (graphql.ini `Enabled=enabled`, `SiteAccessList[]` empty). Switch it
   off with `./console exp:graphql:disable --siteaccess=site --apply`; `exp:graphql:enable` writes CORS origins and keys
   (a dry run without `--apply`). It needs `webonyx/graphql-php` ^15 (it comes with every installation through `se7enxweb/exponential-php-floor` 1.1.18, 1.2.18, 1.3.19 and the metapackage `se7enxweb/exponential-graphql`; Platform Legacy and Nexus replace that metapackage and keep their own library); without it `/api/graphql` answers
   `503` and nothing else changes. See [Operations](../../headless/operations.md#switching-the-api-on).
2. **The content REST API** follows: `rest.ini [ContentApiSettings] Enabled=graphql` (the default) means it is on
   wherever GraphQL is on. Set `Enabled=disabled` to keep it off. The OpenAPI document and the SDL are readable by
   every request (`SchemaAccess=graphql`, which follows graphql.ini `Introspection=enabled`), each requester gets the
   classes and fields it may read; `Introspection=signed-in` keeps them to signed-in requests.
3. **Feature sets** are off one by one until named in `rest.ini [ApiOperationSettings] EnabledSetList[]`
   ([Feature sets](../../headless/feature-sets.md)). While none is on, the schema and its hashes are those of the
   content classes alone.
4. **Two opt-ins of the live editor**, off by default: `--draft-editing` (`DraftEditing=enabled`: `updateDraft`,
   `discardDraft`) and `--layout-editor` (`LayoutEditor=enabled`: the layout editor of Exponential Layouts, see
   [Layouts](../../headless/layouts.md)).
5. **Keys**: give the users that make keys the policy `apikey/create` (no role has it in a new installation); for a
   front end, `./console exp:graphql:public-key --siteaccess=site --apply` makes a public read key with its own
   read-only owner ([Authentication](../../headless/authentication.md)).
6. **CORS** for browser apps: `rest.ini [CorsSettings]` or `exp:graphql:enable --origin=` ([rest-cors.md](rest-cors.md)).
7. **The request shield** (if active) must let `/api/` through for your clients
   ([CORS, rate limits and the request shield](../../headless/cors-rate-limits-and-shield.md)).

## New policies

| Module/function | For |
|---|---|
| `graphql/playground`, `graphql/query`, `graphql/administrate` | Setup > GraphQL, the session end point, the API's administration |
| `webhook/read`, `webhook/manage` | the webhooks ([webhook-policies.md](webhook-policies.md)) |
| `apikey/create` | making personal API keys ([api-keys.md](api-keys.md)) |
| `oauth/authorize` | authorizing an OAuth application |

The feature sets check the kernel's existing policies (`content/read`, `setup/managecache`, `class/*`, `role/*` ...);
each set's page names them.

## Clients

Clients are generated from the contract the site serves, never written by hand: the OpenAPI document
(`/api/openapi.json`), the SDL (`/api/graphql/schema.graphql`) or `contentClasses`. The TypeScript SDK is available on
npm as `@exponentialcms/*` ([The TypeScript SDK](../../headless/typescript-sdk.md)); its typed client of the feature
sets, `@exponentialcms/api`, is generated from `./console exp:api:operations:export`. Save the contract before every
later upgrade (`exp:api:openapi:export`, `exp:graphql:schema:export`) and compare after it with
`exp:api:contract:check` ([Compatibility and upgrades](../../headless/compatibility-and-upgrades.md#upgrading-safely)).

## Deprecation

Nothing of the headless features is deprecated in 6.0.15. The rules for later releases are in
[Compatibility and upgrades](../../headless/compatibility-and-upgrades.md#deprecations).
