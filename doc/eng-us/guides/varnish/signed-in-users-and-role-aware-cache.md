---
title: Signed-in users, sessions and the role-aware cache behind Varnish
audience: admin, hosting, developer
summary: Why Varnish never answers a signed-in visitor or a visitor with a session, how the VCL recognizes them (eZSESSID, PHPSESSID, is_logged_in), how the kernel's role-aware HTTP cache still answers members from a stored page per role, form tokens, baskets, and what to do with personal data in pages.
keywords: signed in, logged in, is_logged_in, eZSESSID, PHPSESSID, session cookie, SessionNameHandler, SessionNamePrefix, SessionNamePerSiteAccess, role-aware cache, permission context, role context, private context, Scope=anonymous, form token, basket, Cache-Control private no-store, Vary Cookie, personal data, cookie stripping
type: guide
---
# Signed-in users and the role-aware cache

[Varnish guide](README.md) · Previous: [Purging](purging-tags-urls-and-bans.md) · Next: [Grace and stale content](grace-and-stale-content.md)

## Contents

1. [The rule](#the-rule)
2. [How the VCL recognizes them](#how-the-vcl-recognizes-them)
3. [Members are still fast](#members-are-still-fast)
4. [Anonymous visitors with a session](#anonymous-visitors-with-a-session)
5. [Pages that show personal data](#pages-that-show-personal-data)
6. [Checking it](#checking-it)

## The rule

**Varnish never answers a signed-in visitor or a visitor with a session from its store, and never stores what was
rendered for one.** It does not know who the visitor is or which roles they have; the kernel does. Three things make
the rule hold, so that one mistake does not leak a page:

1. `vcl_recv` passes every request with a session cookie or a non-empty `is_logged_in` cookie.
2. The kernel answers every visitor with a session with `Cache-Control: private, no-store` and without `ETag` or
   `Last-Modified` (`ezpKernelWeb`, `ezpHttpCacheContract::personalAnswerHeaders()`).
3. `vcl_backend_response` never stores an answer that is `private`, `no-store` or `no-cache`, or that sets a cookie.

## How the VCL recognizes them

```vcl
if (req.http.Cookie ~ "(^|;\s*)(eZSESSID[^=]*|PHPSESSID|is_logged_in)=[^;]") {
    return (pass);
}
```

| Cookie | Set by | When |
|---|---|---|
| `eZSESSID<digest>` | the kernel, `site.ini [Session] SessionNameHandler=custom` | `SessionNamePrefix` (`eZSESSID`) plus, with `SessionNamePerSiteAccess=enabled`, a digest per siteaccess |
| `PHPSESSID` | PHP, `SessionNameHandler=default` (the shipped value) | PHP's `session.name`; change the VCL if yours differs |
| `is_logged_in` | the kernel (`ezpKernelWeb`), "for use by http cache solutions" | `true` for every signed-in visitor; removed on sign-out |

Exponential starts a session only when it needs one (sign-in, a basket, a form with a token). An ordinary anonymous
visitor carries none of these cookies, and the VCL removes every other cookie (analytics, consent) so all anonymous
visitors share one copy of each page.

## Members are still fast

Passed requests reach the kernel, and the kernel's role-aware HTTP cache (`httpcache.ini Enabled=enabled`,
`Scope=all`) answers them from a stored page before the kernel boots: every member with the same roles and role
limitations shares one copy; a policy that depends on the user (`Owner`, `Group`, `User_Section`, `User_Subtree`)
gives that user a private copy. Measured on a reference installation: about 480 answers a second for signed-in members
from the store under Apache, against 4 for a full render ([The role-aware HTTP cache](../../bc/6.0/httpcache.md)).

So the split is: Varnish for anonymous visitors and static files, the kernel's store for members.

## Anonymous visitors with a session

A visitor who put something in the basket, or who opened a form with a form token, has a session without being signed
in. They are passed too, and the kernel answers them `private`. Their pages are theirs: the basket count, the form
token. The kernel's HTTP cache puts each visitor's own form token back into a stored page on every hit.

## Pages that show personal data

Varnish only stores anonymous pages, so the member's name in a header never reaches it. In the kernel's store, members
of one role share a page: a page that prints the member's own name belongs in a private context, out of the cache
(`cache_ttl=0`), or the whole site uses `Scope=anonymous` ([httpcache.ini for Varnish](httpcache-ini-settings.md#scope)).

## Checking it

```bash
# anonymous: cacheable, a HIT on the second request
curl -sI -H 'Host: www.example.com' http://127.0.0.1/ | grep -i -E 'cache-control|x-cache'
# signed in: copy the session cookie from the browser
curl -sI -H 'Host: www.example.com' -H 'Cookie: is_logged_in=true; eZSESSID...=...' http://127.0.0.1/ \
  | grep -i -E 'cache-control|x-cache'
# Cache-Control: private, no-store     X-Cache: PASS (or MISS with hit-for-miss)
```

The shipped `varnishtest` file `share/varnish/tests/anonymous-signed-in-and-purges.vtc` checks the same: a request
with `is_logged_in=true` and one with an `eZSESSID...` cookie reach the backend each time.

## Related pages

- [The VCL explained](the-vcl-explained.md#vcl_recv)
- [Security](security.md)
- [Sessions](../sessions.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
