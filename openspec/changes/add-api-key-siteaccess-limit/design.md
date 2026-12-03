# Design

## Decisions

### D1 Storage
A column `siteaccess_list` (text, a comma-separated list, empty: all) and `is_public` (int) on the key table, added by
an upgrade script per engine (MySQL/MariaDB, PostgreSQL, SQLite, Oracle, MongoDB) and in the schema `.dba`.

### D2 Check
The REST key resolution checks the list against `expGraphQL::currentSiteAccess()` (the siteaccess the kernel chose
from `X-Siteaccess` or the host) after the key is found and before the user is switched; the early answer of the
GraphQL response cache keeps the credential's siteaccess in its remembered rights, so a cached answer is never served
to a key outside its list.

### D3 Public keys
`is_public` keys: scope list forced to `graphql:read`; `RateLimitPublicKey` (default 6000 per window) in
`graphql.ini`; never shown with a secret after creation, as every key.
