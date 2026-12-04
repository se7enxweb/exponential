# Design

Read again on 2026-12-03 against the code: `expApiKey` (`kernel/classes/apikey/expapikey.php`) keeps the scopes of a
key as a space separated string in its column `scopes`; `normaliseScopes()` keeps only ids of the scope catalogue;
`ezpApiKeyAuthFilter::run()` (`kernel/private/rest/classes/auth/apikey_auth_filter.php`) checks the key, its status,
its owner and its rate limit, and records refusals as `access.apikey.use.failed`; the early answer of the GraphQL
response cache remembers the rights of a credential (`expGraphQLResponseCache::writeCredential()`) and answers from
entries keyed by the raw request and those rights.

## Decisions

### D1 Storage: no new column
The siteaccesses of a key are entries `siteaccess:<name>` in the same `scopes` string (`graphql:read
siteaccess:site`). No table changes on any engine (MySQL/MariaDB, PostgreSQL, SQLite, Oracle, MongoDB), no upgrade
script; an old key has no such entry and works everywhere, as before. `normaliseScopes()` keeps a `siteaccess:` entry
that names a known siteaccess (`expIniEditor::knownSiteAccesses()`); `scopeList()` leaves them out, and a new
`siteAccessList()` returns them.

### D2 Check: in the key filter, before the user is switched
`ezpApiKeyAuthFilter::run()` refuses a key whose list does not name the siteaccess the REST kernel chose
(`eZSiteAccess::current()`, from `X-Siteaccess` or the host) with the reason `siteaccess`, recorded like every other
refusal (401 `invalid_key` for the client).

### D3 The early answer of the GraphQL response cache
`writeCredential()` stores the key's siteaccesses with its rights; `write()` stores the siteaccess of each kept answer;
`serveEarly()` does not answer from an entry of a siteaccess the credential does not name (the request goes on to the
kernel, which refuses it). Without this, a key limited to `site` could read an answer kept for `admin` by another
credential with the same roles.

### D4 Forms and console
The key forms of admin and admin4 (`apikey/create`, the user's API access page) get a list of the siteaccesses (check
boxes, none: all); `exp:graphql:keys --add ... --siteaccess=site,eng` and `exp:graphql:enable --key-for=... --siteaccess`
write them. The key lists show them.

### D5 Public read keys
A key marked public (`is_public` as the entry `public` in the same string): only `graphql:read`, at least one
siteaccess, a rate limit of its own (`graphql.ini RateLimitPublicKey`). The forms offer it only with exactly these.
