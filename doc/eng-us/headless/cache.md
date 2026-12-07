# Cache: state and purge

**What this is.** The feature set `cache` ([Feature sets](feature-sets.md)) shows the state of Exponential's own HTTP
caches and purges them by the cache tags the pages and the API send (`X-Exponential-Cache-Tags`: `c<object>`,
`l<node>`, `pl<parent>`, `p<path node>`, `dq`, `ez-all`, see [Cache tags and invalidation](caching.md)).

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `cache.status` | `GET /api/content/v1/cache/status` | `cacheStatus` | the role-aware HTTP cache (`enabled`, hits, misses, stores, servers, since) and the API's response cache (entries, bytes, last expiry) |
| `cache.purge` | `POST /api/content/v1/cache/purge` | `cachePurge` | `{tags: [...], all: false, dryRun: false}`: purges by tags, or everything (`all`, or the tag `ez-all`); answers what it purged |

```bash
curl -s -X POST https://www.example.com/api/content/v1/cache/purge -H "Authorization: Bearer $KEY" \
  -H 'Content-Type: application/json' -d '{"tags":["c329","l331"]}'
# {"dryRun":false,"http":"tags","responses":"expired","tags":["c329","l331"],"all":false}
```

**Errors.** `422 invalid` when the request names neither `tags` nor `all` ("Name the tags to purge, or all: true."),
or a tag that does not match `^[a-z][a-z0-9_:-]{0,63}$`; at most 500 tags in one request.

**What is purged.** The role-aware HTTP cache (`httpcache.ini`) purges exactly the entries of those tags (`http: tags`;
`off` while it is switched off). The API's response cache of persisted GraphQL queries keeps no tags: any purge expires
it as a whole (`responses: expired`). A CDN in front of the site purges on the events of the journal (webhooks, the
set `events`) as before; this set purges what Exponential keeps itself. A purge is audited like every cache clear
(`system.cache.clear`, how `purge` or `all`).

**Who.** `setup/managecache`, never a public request. Purging with an API key needs the key's scope `cache` (new in
`rest.ini [ApiKeySettings] Scopes[]`); an `edit` key answers 403 `insufficient_scope`.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=cache
```

Tests: `tests/tests/kernel/classes/api/expApiCacheOperationsTest.php` (no database).
