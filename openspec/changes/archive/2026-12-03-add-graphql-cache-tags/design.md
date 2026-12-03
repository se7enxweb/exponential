# Design

## Context

Read on 2026-12-03: `ezpHttpCacheListener::tags()` names a page `ez-all`, `c<object>`, `ct<class>`, `l<node>`,
`pl<parent>`, `s<section>` and `p<node>` per path step; `purgeNodes()` purges `l`, `pl`, `rl` per node of a change,
`c`, `r` per object and `dq`; `ezpHttpCacheContract::tagHeaders()` sends them in the header `TagHeader` names
(`tagHeaderName()`). `expGraphQLResponseCache::headers()` builds the headers of a kept answer for the kernel and the
early answer; `write()` keeps any meta as JSON.

## Decisions

### D1 Collect where every content passes: the type resolution of `Content`
Each content of an answer passes `resolveType` of the interface `Content` once (whatever query, field or extension
returned it). It hands the content to `expGraphQLContext::noteContent()`, which asks `expGraphQLContent::cacheTags()`
(and `expGraphQLLocation::cacheTags()`); a content that cannot name its tags (a draft without a location, a test
double) makes the answer name `ez-all` only, never an error. Lists note `pl<parent>` (and `p<parent>` deeper than 1)
where they are made; `search` and the content of a tag note `dq`. The tags live in the context: one per request, so a
persistent worker (Velocity) never carries tags from one request to the next.

### D2 Header names
`X-Exponential-Cache-Tags` is always the client header: CDNs strip some proxy headers (Cloudflare removes `Cache-Tag`
before the visitor) and a client must still read them. The `TagHeader` of `httpcache.ini` (default none) is added for
a proxy, with the kernel's own validation of the name (`tagHeaderName()`). Values are space-separated, as the HTTP
cache sends them.

### D3 Kept answers
`expGraphQLServer::respond()` stores the computed headers as `tagHeaders` in the entry's meta;
`expGraphQLResponseCache::headers()` sends them for a HIT, re-checking name and value so a damaged file cannot inject
a header, and never replacing a header of the answer itself.

### D4 Bound
More than 500 distinct tags → `ez-all` only (a header stays below proxy limits).

## Risks

- Tags name internal ids; the answers already do. `CacheTags=disabled` sends none.
