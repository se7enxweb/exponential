---
title: Securing LiteSpeed Cache in front of Exponential
audience: admin, hosting
summary: The security rules for LSCache with Exponential - X-LiteSpeed headers never reach visitors (extraHeaders unset), purges only from trusted addresses and with a token kept in a 0600 file, never an answer that sets a cookie or belongs to one visitor in the public cache, the admin never cached, HTTP and HTTPS copies never mixed behind a TLS proxy.
keywords: security, X-LiteSpeed-Tag hidden, extraHeaders unset, internal ids, PURGE 405, trusted T, accessControl, X-Exp-Purge-Token, TokenFile 0600, PurgeAllowedAddresses, Set-Cookie, no-cache, personal data, admin siteaccess, CachedSiteAccesses, X-Forwarded-Proto, PublicSchemes, TrustedProxies, TLS terminator
type: guide
---
# Security

[LiteSpeed guide](README.md) · Previous: [Purging](purging.md) · Next: [Runtimes](runtimes.md)

## What visitors must not see

The purge tags name internal node, object, class and section ids. LiteSpeed removes `X-LiteSpeed-Purge` always, and
`X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag` and `X-LiteSpeed-Vary` from an answer served from its cache, but
OpenLiteSpeed 1.9.6 passed the last three on with an answer that was not (a miss, tested). The server configuration of
[step 1](setup-step-by-step.md#step-1-the-server-configuration) unsets them in every context that serves the site.
`X-LiteSpeed-Cache: hit|miss` is LiteSpeed's own and harmless; keep it while testing.

## Who may purge

- **`PURGE` requests** are accepted only from trusted addresses: `accessControl { allow ALL, 127.0.0.1T, <cron host>T }`
  on OpenLiteSpeed, the Allowed List on Enterprise. Every other address gets `405` (tested). Never mark a public
  address or a CDN's addresses as trusted.
- **The purge endpoint** `exp_proxy_purge/lspurge` answers POST only, from `PurgeAllowedAddresses[]` only (loopback by
  default), with the token only. The token lives in the file of `TokenFile`, mode `0600`, owned by the user PHP runs
  as; the driver refuses a file others can read. It is never in an INI file, the repository, a log line or the status
  page. Behind a proxy that hides the caller (PHP-FPM or Velocity behind LiteSpeed), every caller looks local and the
  token is the guard.

## What must never be stored

- **An answer that sets a cookie** goes out `no-cache`. LSCache keeps such an answer when told to, and serves it
  without the `Set-Cookie` (tested), so the kernel never tells it to.
- **The admin and edit views:** only the siteaccesses of `CachedSiteAccesses[]` are ever public, and the edit views are
  no content views; both go out `no-cache`.
- **POST and other methods, errors, redirects, the debug report, a page with `cache_ttl=0`, maintenance:** `no-cache`.
  Every answer starts as `no-cache` when the request arrives; only a page that passed every rule gets `public` or
  `private`.
- **A signed-in visitor's page** is private or not kept, never public, unless you chose role-based sharing
  ([Signed-in users](signed-in-users.md)).

## HTTP and HTTPS

A plain and a TLS listener of LiteSpeed keep separate copies, but **`X-Forwarded-Proto` is not part of LSCache's key**
(tested): behind a front proxy that ends TLS, an HTTP and an HTTPS answer would share one copy. Exponential makes public
copies for the schemes of `[LiteSpeedSettings] PublicSchemes[]` only, `https` by default, and works out the scheme as
the kernel does (`TrustedProxies[]`). Redirect HTTP to HTTPS in front.

## Automatic check

The cron part `exp_proxy_purge` asks the site's front pages as an anonymous visitor and switches caching off if a
signed-in page ever comes back ([Emergencies](emergencies.md)).

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
