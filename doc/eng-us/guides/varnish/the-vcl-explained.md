---
title: The reference VCL explained
audience: admin, hosting, developer
summary: share/varnish/default.vcl read subroutine by subroutine - backend and health probe, the purgers and debuggers ACLs, the purge token, PURGE with xkey-purge and xkey-softpurge, URL purges of the http and https copies, BAN by tags and by prefix, the anonymous and signed-in rules, static files, hashing, grace, uncacheable answers, and what visitors never see.
keywords: VCL, default.vcl, vcl 4.1, import xkey, import std, backend, probe, acl purgers, acl debuggers, exp_purge_allowed, exp_purge, std.fileread, purge.token, X-Purge-Token, xkey-purge, xkey-softpurge, xkey.purge, xkey.softpurge, return (purge), vcl_purge, restart, BAN, std.ban, std.ban_error, X-Ban-Tags, X-Ban-Header, X-Ban-Url, X-Ban-Host, lurker, vcl_recv, vcl_hash, X-Forwarded-Proto, std.querysort, req.grace, std.healthy, vcl_backend_response, beresp.grace, beresp.keep, uncacheable, hit-for-miss, do_gzip, vcl_deliver, X-Cache, ESI
type: guide
---
# The reference VCL explained

[Varnish guide](README.md) · Previous: [Setting up Varnish](setup-step-by-step.md) · Next: [httpcache.ini for Varnish](httpcache-ini-settings.md)

This page walks through [`share/varnish/default.vcl`](../../../../share/varnish/default.vcl) in the order of the file.
Keep the file open beside it. Names of settings are given exactly as in the code.

## Contents

1. [Header and imports](#header-and-imports)
2. [Backend and probe](#backend-and-probe)
3. [The ACLs](#the-acls)
4. [exp_purge_allowed: who may purge](#exp_purge_allowed-who-may-purge)
5. [exp_purge: PURGE and BAN](#exp_purge-purge-and-ban)
6. [vcl_recv](#vcl_recv)
7. [vcl_hash](#vcl_hash)
8. [vcl_backend_response](#vcl_backend_response)
9. [vcl_deliver](#vcl_deliver)
10. [vcl_purge and vcl_synth](#vcl_purge-and-vcl_synth)
11. [ESI](#esi)
12. [Testing changes](#testing-changes)

## Header and imports

`vcl 4.1;` is the VCL syntax of Varnish 6 and 7. `import std;` gives `std.fileread`, `std.ban`, `std.healthy` and
`std.querysort`; `import xkey;` loads the tag index from varnish-modules. If `import xkey` fails to compile, the
varnish-modules build does not match the running Varnish.

## Backend and probe

```vcl
backend exponential {
    .host = "127.0.0.1";
    .port = "8080";
    .first_byte_timeout = 60s;
    ...
    .probe = { .request = "HEAD / HTTP/1.1" "Host: www.example.com" ... .expected_response = 200; }
}
```

- `first_byte_timeout = 60s`: a cold page of a large site can take seconds; a publish that empties the cache must not
  turn into a wave of `503`.
- The probe asks for the front page **with the site's host**, so it checks PHP, the database and the siteaccess, not
  only that a port is open. Every ten seconds; three good answers out of five make the backend healthy.
- A site whose `/` redirects to a language segment answers `301`: probe the target address, or set
  `.expected_response = 301`.

## The ACLs

`purgers` are the addresses that may send `PURGE` and `BAN`: every web server and cron host that runs Exponential
(publishing happens in web requests and in scripts). `debuggers` are the addresses that see `X-Cache`, `xkey` and
`X-Exp-Cache` in answers. Both ship with loopback only. Never put a public range in either.

## exp_purge_allowed: who may purge

```vcl
set req.http.X-Exp-Purge-Token = regsub(std.fileread("/etc/varnish/purge.token"), "\s+$", "");
if (req.http.X-Exp-Purge-Token != "" && req.http.X-Purge-Token != req.http.X-Exp-Purge-Token) {
    return (synth(403, "Forbidden"));
}
```

- The address must be in `purgers`; otherwise `403`.
- When `/etc/varnish/purge.token` exists and is not empty, the request must carry the same value in `X-Purge-Token`
  (`exp_proxy_purge`: `AuthHeaderName=X-Purge-Token`, `AuthHeaderValueFile` a 0600 file with the value). A missing or
  empty file means the ACL alone decides; the shipped test proves both cases.
- `std.fileread` reads the file once per loaded VCL. After changing the token, run `varnishreload`.
- The token header is removed before anything else happens, so it never reaches the backend or a log line of it.
- A restart (`req.restarts > 0`) is the second half of a URL purge and is not checked again.

## exp_purge: PURGE and BAN

| Request | Header | Action | Answer |
|---|---|---|---|
| `PURGE /` | `xkey-purge: c57 l2` | `xkey.purge()`: every object with one of the tags is removed | `200 Purged <n> objects` |
| `PURGE /` | `xkey-softpurge: c57 l2` | `xkey.softpurge()`: the objects expire and stay usable for grace | `200 Soft-purged <n> objects` |
| `PURGE /news` | none of the two, `Host: www.example.com` | that URL on that host, the https copy, then the http copy | `200 Purged` |
| `BAN /` | `X-Ban-Tags: (^\|[ ,])(l2\|c57)([ ,]\|$)`, `X-Ban-Header: xkey` | `std.ban()` on `obj.http.xkey` | `200 Banned tags` |
| `BAN /` | `X-Ban-Url: ^/news`, `X-Ban-Host: www.example.com` | `std.ban()` on the stored URL and host | `200 Banned URLs` |

Details that matter:

- `xkey-purge` is the header `exp_proxy_purge` sends with `TagMode=xkey` (`TagRequestHeader=xkey-purge`, up to
  `TagsPerRequest=50` tags per request).
- **URL purges** go through `return (purge)`, which removes every variant of one hash (gzip and plain). The hash also
  holds `X-Forwarded-Proto`, so the VCL purges the `https` copy, and `vcl_purge` restarts the request once to purge the
  `http` copy.
- **Bans by tags** (`TagMode=ban`) need no vmod. `exp_proxy_purge` sends a regular expression with `[ ,]` in it. A ban
  argument ends at the first space, so the VCL rewrites each `[ ,]` to `[[:space:],]`, which matches the same, and
  refuses any other space. `X-Ban-Header` may only be `xkey`, `Surrogate-Key` or `Cache-Tag`: a purger must not be able
  to ban on any header it likes.
- **Bans by URL** test `obj.http.x-url` and `obj.http.x-host`, headers `vcl_backend_response` writes on every object.
  Bans that only test `obj.*` are handled by the ban lurker in the background and do not pile up.
- `std.ban()` returns false on a bad expression, and the answer is `400` with `std.ban_error()` as the reason.

## vcl_recv

In this order:

1. `X-Forwarded-Proto` is set to `http` when the TLS terminator did not set it.
2. Purges ([above](#exp_purge-purge-and-ban)).
3. Anything but `GET` and `HEAD` is passed (`POST`, `PUT`, `PATCH`, `DELETE`, `OPTIONS`), or refused with `405` for an
   unknown method.
4. WebSocket upgrades are piped.
5. **Static files** below `/design/`, `/extension/<name>/design/`, `/share/icons/`, `/var/<site>/cache/public/` and
   `/var/<site>/storage/images/` with a static file extension: the cookie is removed and the file is cached for
   everybody.
6. The **administration host** (`^(admin|edit)\.` as shipped) is passed.
7. **Module views** that belong to one visitor or change state are passed, with or without a siteaccess segment in
   front: `user`, `shop`, `content/edit`, `content/action`, `content/versionview`, `content/download`,
   `content/collectedinfo`, `content/tipafriend`, `notification`, `ezjscore/call`, `exp_proxy_purge`, `layout/set`,
   `ezmultiupload`, `collaboration`, `search`, `content/search`, `ezinfo`.
8. **Signed-in visitors and sessions** are passed: a cookie named `eZSESSID...` (`site.ini [Session]
   SessionNamePrefix` with `SessionNameHandler=custom`), `PHPSESSID` (`SessionNameHandler=default`), or a non-empty
   `is_logged_in`.
9. Everybody else is **anonymous**: the `Cookie` header is removed, tracking parameters (`utm_*`, `gclid`, `fbclid`,
   `msclkid`, `mc_*`) are dropped, the query string is sorted (`std.querysort`).
10. While the backend is healthy, an expired object is used for at most 60 seconds while a fresh one is fetched
    (`req.grace = 60s`, the same as the kernel's `StaleWhileRevalidate` default). A sick backend allows the whole
    `beresp.grace`.

## vcl_hash

URL, host and `X-Forwarded-Proto`. The scheme is part of the key because a page rendered for `https` holds `https`
links and a cookie flag that an `http` page does not. Do not add `Cookie`: anonymous requests have none left, and
everything else is passed.

## vcl_backend_response

1. `x-url` and `x-host` are written on every object, for bans by URL.
2. An optional block copies `Surrogate-Key` (or `Cache-Tag`) to `xkey` when `TagHeader` names another header.
3. A `5xx` is never stored; during a background fetch the old object is kept (`return (abandon)`).
4. Static files lose any `Set-Cookie` and get one day when the backend sent no lifetime.
5. An answer with `Set-Cookie`, with `private`, `no-store` or `no-cache` in `Cache-Control`, or with `Vary: *` is
   marked uncacheable for 120 seconds ("hit-for-miss": the next requests go straight to the backend, without waiting
   for each other).
6. An answer without a lifetime is uncacheable too. The kernel sends `no-cache` by default; answers of its HTTP cache
   to anonymous visitors carry `public, max-age=300` (and `s-maxage` when a page expires sooner,
   [Caching time-dependent content](../caching-time-dependent-content.md)).
7. Optional (commented): with purges in place, tagged pages may be kept for an hour (`beresp.ttl = 1h`). The browser
   still gets the backend's `max-age`.
8. `beresp.grace = 24h` and `beresp.keep = 1h`: expired objects stay to bridge a backend outage and for conditional
   requests.
9. Text answers are stored compressed (`do_gzip`).

## vcl_deliver

A client in `debuggers` gets `X-Cache` (`HIT`, `MISS`, `PASS`) and `X-Cache-Hits`. Everybody else gets no `xkey`,
`Surrogate-Key`, `Cache-Tag`, `X-Exp-Cache`, `Via` or `X-Varnish`. The ban helpers `x-url` and `x-host` are removed for
everybody.

## vcl_purge and vcl_synth

`vcl_purge` restarts a URL purge once with `X-Forwarded-Proto: http` (see above). `vcl_synth` answers every synthetic
response as `text/plain` with the reason as the body, so `curl` shows `Purged 3 objects` or `Forbidden`.

## ESI

Exponential does not emit `<esi:include>` tags, so the reference VCL does not switch ESI on. The parts of a page that
differ per visitor (the form token) are put back by the kernel's HTTP cache, which answers signed-in visitors itself.

## Testing changes

Every change: `varnishd -C -f /etc/varnish/default.vcl > /dev/null`, then the shipped tests:

```bash
sed '/\.probe = {/,/^    }/d' share/varnish/default.vcl > var/tmp/test.vcl
varnishtest -Dvcl=$PWD/var/tmp/test.vcl share/varnish/tests/*.vtc
```

The probe is removed for the test because the test backend answers no health checks. `purge-token.vtc` also needs
`/etc/varnish/purge.token` holding `s3cret`; run it in a container
([Testing, varnishtest](testing-with-curl-varnishlog-varnishstat.md#varnishtest)). Add a case to the `.vtc` files for
every rule you add.

## Related pages

- [Purging: tags, URLs and bans](purging-tags-urls-and-bans.md)
- [Signed-in users and the role-aware cache](signed-in-users-and-role-aware-cache.md)
- [Security](security.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
