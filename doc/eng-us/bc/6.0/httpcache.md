# The role-aware HTTP cache

Read this page if you want to serve whole pages from a cache to signed-in visitors as well as anonymous ones, or if
you see an `X-Exp-Cache` header and want to know what it means. The role-aware HTTP cache keeps whole rendered pages
per permission context and serves them before the kernel starts. It is off by default (`settings/httpcache.ini`,
`Enabled=disabled`); nothing changes until you switch it on.

## In short

| | |
|---|---|
| What changed | New cache `httpcache.ini`; early exit `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php`; Velocity serves the same entries from its server process. |
| Who is affected | Nobody until `Enabled=enabled`. Then: sites with session storage other than files, and templates that print personal data. |
| How to check | `curl -sI https://your-host/ \| grep -i x-exp-cache` shows `HIT`, `STALE`, `MISS (reason)` or `BYPASS (reason)` once it is on. |
| How to switch on | Follow the three steps of "Switching it on". |
| Pages that show the member's own data | `Scope=anonymous` caches anonymous visitors only; see "Anonymous visitors only". |

## What it does

A content view (`content/view`, every URL alias) is stored after it is
rendered, keyed by scheme, host, siteaccess, path and the visitor's
**permission context**:

- **anonymous** — one context for everyone who is not signed in;
- **role context** — shared by every user with the same roles and the same role
  assignment limitations, so a thousand members share one copy of each page;
- **private context** — one user alone, when a `content/read` policy depends on
  who they are (`Owner`, `ParentOwner`, `Group`, `ParentGroup`, `User_Section`,
  `User_Subtree`).

The next request for the same page in the same context is answered from the
store:

- under Apache or php-fpm by `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php`,
  included from `config.php`, before the autoloader, INI files or database;
- under Exponential Velocity by the server process itself (`Q.web.appCache`,
  written by `exp:velocity`), before a worker is woken.

Both use the same class, `ezpHttpCacheContract`, so they compute the same keys
and serve the same bytes. The visitor's form token is taken out of the stored
page and the visitor's own put back in on every hit.

## Measured on a reference installation (2026-09-26, one content page, 8 concurrent)

| | Hit | Full render |
|---|---|---|
| Apache, anonymous | 508 req/s, p50 14 ms | 28 req/s, p50 220 ms |
| Apache, signed in | 484 req/s, p50 15 ms | 4.3 req/s, p50 1.86 s |
| Velocity, anonymous | 1392 req/s, p50 4 ms | — |
| Velocity, signed in | 1156 req/s, p50 5 ms | 4.3 req/s, p50 1.84 s |

## Switching it on

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
```

Then:

1. **Include the early exit from `config.php`** (Apache, php-fpm, FrankenPHP):

   ```php
   if ( is_file( __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheearlyexit.php' ) )
       require __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheearlyexit.php';
   ```

2. **Keep sessions in files that every server can read.** The early exit finds
   the visitor from the session file named by the session cookie; it cannot
   ask Redis or a database. Every server that serves a cached siteaccess must
   use the same directory — Apache's pool and Velocity (`[PHPSettings]
   IniOptions[]=session.save_path=0;0660;<dir>` in `velocity.ini`). A server
   whose session storage differs from the one the cache recorded stores
   nothing for signed-in visitors, and says so in `X-Exp-Cache`. That holds for
   a redis target as well as a files path (from 2026-12-10): before, a contract
   written for redis sessions, whose path is empty, was rewritten by any server
   with files sessions, and signed-in visitors were taken for anonymous ones.
   To change the storage on purpose, move `contract.php` aside; the next request
   writes a new one.

3. **Restart Velocity** (`exp:velocity restart`) so it loads the kernel classes
   and asks the cache.

The first request on a cached siteaccess writes the configuration the early
exit reads (`var/<site>/cache/exphttpcache/contract.php`, with a generated key).

## Settings

File `settings/httpcache.ini`, block `[HttpCacheSettings]`, scope: installation. Override in
`settings/override/httpcache.ini.append.php`.

| Setting | Default | |
|---|---|---|
| `Enabled` | `disabled` | Nothing is stored or served while disabled. Switching off takes effect on the next request that reaches the kernel. |
| `Scope` | `all` | `all`: every visitor, in their permission context. `anonymous`: visitors who are not signed in only; see "Anonymous visitors only" below. |
| `CachedSiteAccesses[]` | `site` | Siteaccesses matched by host (map), by URI (`element`, `map`) or by `host_uri`; see "Which siteaccess" below. |
| `MaxAge` | `3600` | Longest life of a page even if nothing purges it. A template's `cache_ttl` shortens it; `cache_ttl=0` keeps the page out, as it does the view cache. |
| `StaleWhileRevalidate` | `60` | An expired (not purged) page is served as `STALE` while one request renders it again. |
| `ClientStaleWhileRevalidate` | `0` | Seconds sent as `stale-while-revalidate=<n>` in the public `Cache-Control` of an answer to an anonymous visitor: a browser or a cache in front (a CDN) may answer with its expired copy at once while it fetches the new one. Never sent with a private answer, never past a page's own expiry (`{cache_until()}`). `0` sends nothing. |
| `ClientStaleIfError` | `0` | The same as `stale-if-error=<n>`: the expired copy may be used while this server fails. |
| `ContentChangePurges` | `all` | `all`: any content change purges every page. `tags`: only pages showing the changed objects, nodes, parents, and pages with query blocks. |
| `QueryStringParameters[]` | none | Pages requested with any other query parameter are not cached. |
| `TagHeader` | `disabled` | The purge tags of each page in one header, for a purging proxy in front or while debugging: `xkey` (Varnish xkey vmod), `Surrogate-Key` (Fastly), `Cache-Tag` (Cloudflare). Off by default: the tags name internal ids. `ProxyHeaders=enabled`, the setting before it, still means `xkey`. |
| `APCu` | `enabled` | Hot entries in APCu in front of the files. |
| `MaxBodySize` | 2 MB | Larger pages are not stored. |
| `SharedStateDir` | empty | Several web servers: where every purge is shared so it reaches the pages of all of them; empty = the shared disk of the DFS cluster handler, or nothing on one server; `disabled` = never. See "Several web servers" below. |
| `SharedStateCacheTime` | `2` | Seconds each server keeps the shared state in APCu before it reads the file again; `0` reads it on every lookup. Needs `APCu=enabled` and APCu in PHP. |

## Anonymous visitors only (`Scope=anonymous`)

A role context is shared by every member with the same roles. That is right for pages that show the same thing to
all of them, and wrong for pages that show the member's own data: a header with their name and their notifications,
the vote buttons of a news site built on `diggClone`. With the default scope,
members of one role would be answered with the page another member's render stored. Such a site can still serve
its anonymous visitors from the cache (from 6.0.15, 2026-12-12):

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
Scope=anonymous
```

- **Who is answered.** Only a request without a signed-in session: no `is_logged_in` cookie (the cookie the kernel
  sets for every signed-in visitor for HTTP caches, the one Velocity's response cache and the read replica skip),
  and either no session cookie or a session of nobody signed in (a basket, a preference). A session the early exit
  cannot read (another session handler than files or the PHP redis handler) is a miss, as before.
- **Signed-in visitors always bypass.** The early exit and Velocity never answer them (`MISS (signed in,
  Scope=anonymous)` in the statistics) and the kernel never stores a page it rendered for them, or for a request
  with `is_logged_in`, whatever the page's `cache_ttl` says: `X-Exp-Cache: BYPASS (signed in, Scope=anonymous)` with
  `Cache-Control: private, no-store`, so no proxy or browser cache in front keeps it either. No user records are
  written, and module views that keep pages for one session (`noteModuleView()`) store nothing.
- **Unchanged.** Keys, purges, expiry (`MaxAge`, `cache_ttl`, `{cache_until()}`), `StaleWhileRevalidate`, the
  `public, max-age` and `ETag` of an answer to an anonymous visitor and its `Vary: Accept-Encoding, Cookie`, so
  nginx and Velocity in front keep apart what they keep by cookie as before.
- **Switching** between `all` and `anonymous` rewrites `contract.php` on the next request of a cached siteaccess; the
  pages kept for role contexts are no longer answered and go with the next purge or garbage collection.
- **Several servers with other session storage** (an FPM pool with redis sessions beside one with files): the server
  that keeps the contract another one wrote still writes the scope into it, and nothing else, so the early exit and
  Velocity of every server follow the scope of the settings.
- **Setup > System information** shows the scope in the settings of the HTTP cache box.

To check it: an anonymous reload says `X-Exp-Cache: HIT`; signed in, every page says `BYPASS (signed in,
Scope=anonymous)` and never `HIT`.

## Which siteaccess, scheme and host

The early exit and Velocity answer before the kernel runs, so they work out
the siteaccess, scheme and host themselves, from values the kernel writes into
`contract.php`:

- **Siteaccess** (`ezpHttpCacheContract::resolveSiteAccess()`): the rules of
  `eZSiteAccess::match()` on the `site.ini` settings without siteaccess
  overrides -- `StaticMatch`, then `MatchOrder` with `uri` (`URIMatchType`
  `element` or `map`), `host` (`HostMatchType=map`) and `host_uri`
  (`HostUriMatchMapItems`, every host match method), then `DefaultAccess`. A
  request that reaches a rule it cannot follow (`port`, `servervar`, `index`,
  the `text` and `regexp` types, a name the kernel would normalise) is not
  served early. `/bold_ger/kontakt` on a `MatchOrder=uri;host` site is
  `bold_ger`, as the kernel has it.
- **Scheme and host** (`ezpHttpCacheContract::requestOrigin()`): as
  `eZSys::hostname()` and `eZSys::isSSLNow()` -- `X-Forwarded-Host`, then
  `Host`; `HTTPS`, the port against `SSLPort`, `X-Forwarded-Proto`,
  `X-Forwarded-Port`, `X-Forwarded-Server`. Behind a load balancer that ends
  TLS and forwards to `exp:8080`, a page is kept for
  `https://www.example.org/...`, the address the visitor asked for, and found
  under it again. The early exit reads `$_SERVER`; Velocity's server process
  needs an engine that hands over the request headers (Exponential Velocity
  v0.0.4.35 or later) and otherwise misses behind a load balancer.
- **`RemoveSiteAccessIfDefaultAccess` and `PathPrefix`** need nothing of their
  own. A page is kept under the full request URI, as the visitor sent it, so
  `/kontakt` (the default siteaccess, its name left out of links) and
  `/bold_ger/kontakt` are two entries, each found again by the URI that made
  it; `PathPrefix` changes which node a URI shows, not which siteaccess or
  URI the page is kept under.

The kernel stores a page only when these give the siteaccess, scheme and host
it rendered the page with (`X-Exp-Cache: BYPASS (siteaccess not known before
the kernel)` or `BYPASS (scheme or host not known before the kernel)`
otherwise). A rule followed differently here costs a render, never a page of
another siteaccess, scheme or host.

## When pages are purged

- **An edit, publish, move, hide or delete** — the view cache clear the kernel
  already does fires `content/cache`; with `ContentChangePurges=all` every page
  goes, with `tags` the pages tagged with what changed: the tags Ibexa's HTTP
  cache purges, `l`, `pl` and `rl` of every node, `c` and `r` of every object.
  Exponential's own pages carry no `r` or `rl` tag; those two purge pages an
  extension tagged with them (`ezpHttpCacheListener::addTags()`) the Ibexa
  way. The purge is this cache's own: nothing is sent to a proxy in front
  (`TagHeader` only shows the tags). More than 10000 tags purged within
  `MaxAge` purge every page instead, so the state every lookup reads stays
  small. Scripts and cronjobs purge too (`eZScript` attaches the listeners).
- **Layout editor** — any successful write request to an `explayouts*` module
  purges every page. Layout blocks tag the page with every item they show and,
  for query blocks, `dq`, which every content change purges.
- **Roles, policies, assignments** — every context changes (a new generation).
- **A user's own data** — that user's context record is forgotten.
- **Setup > Caches, `bin/php/ezcache.php`** — "HTTP cache (role-aware pages)",
  `--clear-id=exphttpcache`, and with `--clear-tag=content` or `template`.

What else a page shows is tagged while it renders, pagelayout included:
`fetch( 'content', 'list' )` and `list_count` of a parent's children tag
`pl<parent>` (any change to one of them purges it), deeper `tree` fetches tag
`dq`, and `fetch( 'content', 'node' )` tags `l<node>`. Listings inside a content
view that comes from the view cache are not fetched again, and follow the view
cache: the page is purged when that view cache is. Operators that read content
some other way are not tagged, which is why `ContentChangePurges=all` stays the
default; `tags` is for installations that know their templates.

### Several web servers (a cluster)

Each web server keeps its own cached pages (`var/<site>/cache/exphttpcache/`).
In a cluster a change can be made on any of them, and a purge has to reach the
pages of all of them. So every purge (tags, or every page) is also written to
a state file all servers see, and every lookup reads that file as well as its
own: a page purged on one server is stale on every server from the next
request on. Only the purge times are shared; each server keeps its own
generation, so the context keys of its pages do not change.

`httpcache.ini [HttpCacheSettings] SharedStateDir` says where:

```ini
# empty (the default): with the DFS cluster file handler
# (file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler) the folder
# exphttpcache on its shared disk ([eZDFSClusteringSettings] MountPointPath);
# on one server nothing changes
SharedStateDir=
# a folder every server mounts (absolute, or relative to the installation)
SharedStateDir=/mnt/shared/mysite/exphttpcache
# never: each server's purges stay its own
SharedStateDir=disabled
```

The cost is one more small file read per lookup on the shared disk. Exponential
Velocity's own response cache takes the shared file as its generation marker
then, so a purge on another server reaches it too.

**Keeping the shared state in APCu** (from 24 November 2026). A shared disk over
the network costs every lookup a round trip, and a slow or stalled disk would
hold up every page. `SharedStateCacheTime` (default `2`) keeps the state each
server read in APCu for that many seconds: one request per server reads the
file when it is due, the others answer with the state read last. A purge made on
another server therefore reaches this one within those seconds; a purge made on
this server applies here at once. `0` reads the file on every lookup, as before.
It needs `APCu=enabled` in `httpcache.ini` and the APCu extension in PHP;
without APCu every lookup reads the file.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
SharedStateCacheTime=5
```

## Seeing what it does

- Every response says `X-Exp-Cache: HIT`, `STALE`, `MISS (reason)` or
  `BYPASS (reason)`. Under Velocity, a page answered by the server's own
  response cache (anonymous visitors) also says `X-Cache: HIT`; its
  `X-Exp-Cache` is the one stored with it, often `MISS` from the render that
  filled both caches.
- A page answered from the cache goes out with `Cache-Control: public, max-age=300` (less when the page expires
  sooner) and an `ETag`; a request with that `ETag` in `If-None-Match` is answered `304 Not Modified`. Signed-in
  visitors get `private, no-cache, must-revalidate`. From 6.0.15 (2026-12-10) the render that stores a page for
  anonymous visitors without a session (`X-Exp-Cache: MISS`) sends the same `Cache-Control`, `ETag` and `Vary`
  instead of the kernel's `no-cache` and its `Expires` in the past, so a proxy or browser in front that keeps that
  first copy keeps it as cacheable, and revalidates it against the cache. A render that is not stored, or stored for a
  signed-in user or a session, keeps the kernel's headers.
- **Setup > System information** has an "HTTP cache (role-aware)" box: hit rate
  across all servers, why requests missed, entries, disk use, user contexts,
  the last purge, the settings, and buttons to purge everything, remove dead
  entries and reset the counters.
- The `cache_cleanup` cronjob part removes expired, purged and orphaned files
  (`cronjobs/httpcache_cleanup.php`). An expired page stays on disk until the same address is asked for again, so run
  the part daily on every web server that keeps this cache, once per var directory:
  `php runcronjobs.php -s <siteaccess> cache_cleanup`. Without it the directory grows with every address ever visited.
  From 6.0.15 (2026-12-30) the cleanup looks at the file date first, so old entries are removed without being opened,
  and `[HttpCacheCleanupSettings]` in `httpcache.ini` limits a run: `MaxFilesPerRun`, `MaxRunTime` (1800 seconds) and
  `MaxLoad`. A run that reaches a limit stops between two entries and the next one continues there. Pages that are
  still valid, and pages written while it runs, stay.

## What is never cached

POST and other writes; under `Scope=anonymous`, anything for a signed-in visitor; responses other than 200; responses that set a cookie
of their own; pages with a disallowed query string; pages whose template sets
`cache_ttl=0`; siteaccesses not in `CachedSiteAccesses`, or found by a rule
that cannot be known before the kernel; anything not a content view; a request
[request-shield](#with-request-shield-in-front) in front
marked as not for a cache (`REQUEST_SHIELD=allow-uncached`: a made-up path or
parameter); a page that carries the debug report of its request (the Exp Debug
bar or the classic report, `X-Exp-Cache: BYPASS (debug report)`): its timings,
queries, messages and the viewer's own panel height belong to that request, and a
report shown by IP would otherwise reach everyone sharing the anonymous context. A visitor the bar is shown to
by address gets the page from the cache all the same, with the bar of its render (next section).

## Visitors the debug bar is shown to

A visitor the Exp Debug bar is shown to by address ([DebugSettings] `DebugByIP=enabled`, `DebugIPList[]`, with
`DebugOutput=enabled`) is answered from this cache as well, with the bar of the render that stored the page:

- The kernel stores the page such a visitor sees **without** the bar, under a context of that visitor's own (their
  role context plus their user ID), and the bar beside it in a file only the owner may read (0600: it holds SQL,
  settings and messages). The bar goes with the entry: the same tags purge it, and garbage collection removes it.
- On the next request the early exit (Apache) or the worker of Velocity puts the page and that bar together. The
  bar's first chip says **Cached**, its title when the page was stored and how long its render took, and a
  **Render now** link asks for a full render. The page time chip gives the time of this answer; every tab begins
  with "From the render at 12:03:15 (41 ms)", and the Timing tab with the time of this request. Every other figure
  of every tab is the render's, unchanged. The data block (`#exp-debug-data`) says the same: `served.by` is `cache`,
  `served.render_time` and `served.stored_at` describe the render, `summary.time` is this answer's.
- A page the kernel rendered says **Rendered** and why in the chip's title: no page in the cache yet, the page
  was purged, or a full render was asked for. Such a page is stored again, with its bar.
- A stale page is never served to such a visitor: within the stale-while-revalidate window they get a fresh render.

**The full-render switch** is the view parameter `(exp_render)/full`, added to any address:
`/fitness/(exp_render)/full`, `/(exp_render)/full` for the front page, `/content/view/full/89/(exp_render)/full`.
The kernel takes it out of the address before anything reads it, so it never reaches a URL alias, the view
parameters, the content view cache, a cache-block key, a template or a link of the page, and the HTTP cache key
never holds it. It means something only for a visitor the bar is shown to; for anybody else the address is the page
without it. A page rendered with the switch has a **Back to the cached view** link.

The server process of Velocity, which asks this cache before a worker, does not know the visitor's address: for a
user who has pages with the bar it leaves the request to a worker, which asks again with the address
("debug viewer, address not known here"). Visitors shown the bar by user ID only (`DebugByUser`) are rendered as
before.

## With request-shield in front

[request-shield](https://github.com/cjw-network/request-shield) runs before
the kernel. Since 6.0.15 it is part of the default installation: the
extension `exp_request_shield` bundles it, and its hook in `config.php`
(in `config.php-RECOMMENDED`, **above** the early exit; an upgraded
installation adds the line itself) runs it before the early exit under
PHP-FPM, so cached pages are protected too
([Request shield](../../features/6.0/request-shield.md),
[Request shield (BC)](request-shield.md)). Its own HTTP cache stays off on
Exponential 6 — this one is the page cache — and the two work together:

- **Never kept:** a request request-shield marks `allow-uncached` (a path or
  query parameter outside its cacheable definition) is answered and never
  stored: random addresses cannot fill the cache (`X-Exp-Cache: BYPASS
  (request-shield: not for a cache)`).
- **Fewer keys:** with `cache-ignore utm_* gclid …` request-shield takes
  tracking parameters out of `REQUEST_URI` before the early exit runs, so a
  campaign link is the same entry as the page.
- **Answered from the page without a made-up parameter:** with `set
  cache-unknown-query hit-only` request-shield names, in
  `REQUEST_SHIELD_CACHE_LOOKUP`, the address a request with a parameter no key
  holds may be answered from. The early exit takes it only when it names the
  request's own path and exactly the request's own parameters that
  `QueryStringParameters[]` lists, in any order (`X-Exp-Cache: HIT
  (request-shield lookup)`); a shield whose `cache-query` leaves one of them
  out gets a miss, never another page of a list. Nothing is stored for the
  request's own address, the answer says `Cache-Control: private` so a proxy
  in front keeps none either, and an expired page is served `STALE` without
  the lookup taking its refresh.
- **Its statistics** read `X-Exp-Cache` (HIT, STALE, MISS, BYPASS, each
  possibly followed by a reason in brackets): the response times by hit and
  miss in its dashboard.

**Under Velocity** the server process answers from this cache before a
worker, and so before request-shield, which runs inside the worker from the file
the hook names in `EXP_REQUEST_PREPEND_FILE`, at the start of
`index.php`: it sees the address as the visitor sent it, with
no `cache-ignore` and no `REQUEST_SHIELD_CACHE_LOOKUP`, so neither of those
two saves a render there. The early exit does not run in a worker at all.
What does apply is **Never kept**: the listener that stores the page runs in
the worker after request-shield, so an `allow-uncached` page is not stored
under Velocity either. Velocity keeps `$_SERVER` entries whose name starts
with `REQUEST_` from one request to the next in a persistent worker; switch
request-shield off with `set mode off` (it still sets `REQUEST_SHIELD` on
every request), not by removing the hook, or a worker keeps the last
request's `allow-uncached` and stores nothing until it is restarted.

## Headers an extension adds to a page

A page answered from this cache is assembled without the kernel, from the headers stored with it: the content type
and the security headers. A header an extension adds for one page (a content license as `Link` and
`X-Content-License`, for example) would be missing on every hit. From 2026-10-11 the listener passes the headers it
is about to store through the filter event `httpcache/store/headers`; a listener returns them with its own added:

```ini
# extension/myext/settings/site.ini.append.php
[Event]
Listeners[]=httpcache/store/headers@myExtHttpCacheHeaders::filter
```

```php
class myExtHttpCacheHeaders
{
    public static function filter( array $headers )
    {
        $headers['X-My-Header'] = 'value for this page';
        return $headers;
    }
}
```

A listener that returns something other than an array is ignored. The headers are stored with the entry, so a hit
carries them like the rendered page; keep them free of anything personal, because every visitor of the same
permission context gets the same copy. Filter events are listed in
[RAD extension points](rad-extension-points.md).

## Security

- Keys and contexts are HMACs with a generated key (`secret`, 0600), never sent.
- A visitor with a session cookie the cache cannot resolve is a miss, never
  the anonymous page; an unknown session cookie name is a miss.
- A signed-in visitor gets pages of their own permission context only; a role
  change moves every user to a new context at once.
- Form tokens are per visitor and put back on every hit; no other personal
  data may be in a cached page — pages that show the visitor's name belong in a
  private context or out of the cache (`cache_ttl=0`).
- Files written by root (a CLI clear) are handed to the owner of the cache
  directory, so the web server can still update them.

## Files

| | |
|---|---|
| `kernel/private/classes/httpcache/ezphttpcachecontract.php` | Keys, contexts, entries, state, sessions, placeholders, serving; pure PHP |
| `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php` | The early exit included from `config.php` |
| `kernel/private/classes/httpcache/ezphttpcachelistener.php` | Store after render, purges, sign-in record |
| `settings/httpcache.ini` | Settings |
| `cronjobs/httpcache_cleanup.php` | Removes dead entries |
| `tests/tests/kernel/classes/httpcache/ezpHttpCacheContractTest.php` | Unit tests (HC-01 … HC-16) |

## Related pages

- [Behaviour changes, 16 to 30 September 2026: HTTP cache](behaviour-changes-2026-09b.md#http-cache-httpcacheini)
  (compression once, headers on cached pages, siteaccess matching)
- [Security defaults](../../specifications/6.0/security-defaults-2026-09.md)
- [Velocity](../../features/6.0/velocity-persistent-worker-server.md)
- [HTTP caching for anonymous visitors](http-caching.md) and [Cache control from the console](cache-console.md)
- [Chronicle, 16 to 30 September 2026](../../history/2026/2026-09b.md)
- [Changelog 6.0.15](../../../changelogs/6.0/6.0.15.md)
- [Cache clears that move directories aside](../../features/6.0/cache-clear-rename-aside.md)
- [Velocity response cache](../../features/6.0/velocity-response-cache.md)
