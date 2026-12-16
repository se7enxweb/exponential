## 2026-12-15: The headless APIs are on by default and anonymous requests read the public contract (#16906)

### Updated

- Updated: graphql.ini `[GraphQLSettings] Enabled=enabled` is the default: the GraphQL API, the content REST API
  (`/api/content/v1`, which follows it) and the contract documents answer in every siteaccess of `SiteAccessList[]`
  (empty: every siteaccess). `Enabled=disabled` or `./console exp:graphql:disable --siteaccess=<name> --apply` switches
  them off. The feature sets, webhooks, CORS and the opt-ins of the live editor stay off until switched on.
- Updated: graphql.ini `Introspection=enabled` is the default: anonymous requests read the OpenAPI document, the SDL
  and `contentClasses`, each with only the classes and fields the requester may read and, for a public request, never
  the users, user groups or settings classes. `Introspection=signed-in` keeps the contract to signed-in requests.
- Updated: the upgrade note `doc/eng-us/bc/6.0/headless-api.md` (and its German page) and the headless guides describe
  the new defaults.
