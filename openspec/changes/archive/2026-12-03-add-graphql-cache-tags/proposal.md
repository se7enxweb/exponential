# Proposal

Part of the kernel work for the TypeScript SDK of Exponential (`@exponentialcms/*`): a front end that caches the
answers of the GraphQL API (Next.js data cache, a CDN, an edge store) needs to know which answers to drop when content
changes. Meant for upstream (se7enxweb/exponential).

## Why

The kernel's HTTP cache tags every page with the ids it shows (`c`, `ct`, `l`, `pl`, `p`, `s`, `ez-all`, `dq`) and
purges by those tags when content changes; with `httpcache.ini TagHeader` it also hands them to a purging proxy. The
GraphQL API names nothing: its own response cache is expired as a whole on every publish, and a client or a CDN in
front cannot tell which of its cached answers a change concerns. Next.js revalidates by tag; without tags every
change has to drop every page.

## What Changes

- Every answer of a query carries `X-Exponential-Cache-Tags` with the purge tags of what it shows, in the kernel's
  names: each content (`c`, `ct`, `s`), the location it was reached by, its parent and path (`l`, `pl`, `p`), lists
  (`pl` of the parent, `p` for deeper lists), searches and tag listings (`dq`), and `ez-all`.
- The header named by `httpcache.ini [HttpCacheSettings] TagHeader` (xkey, Surrogate-Key, Cache-Tag) gets the same
  value, so a proxy purges API answers with the pages.
- A cached answer keeps its tags; the early answer of `index_rest.php` sends them.
- `graphql.ini [GraphQLSettings] CacheTags=enabled` (default); `disabled` sends none. A mutation sends none.

## Capabilities

### New Capabilities
- `graphql/cache-tags`: purge tags on the answers of the GraphQL API.

## Impact

- Kernel: `kernel/classes/graphql/` (context, content, location, types, schema builder, server, response cache, the
  tags extension), `settings/graphql.ini`, the GraphQL pages (EN, DE) and their generated settings pages, the 6.0.15
  changelog, tests in `kernel-classes`. No table.

## Out of scope

- Purging a CDN from the kernel (the webhooks tell a front end what changed; the front end purges its own cache).
- Tags on REST v2 answers (the SDK's transport is GraphQL first); a later change can use the same context methods.
