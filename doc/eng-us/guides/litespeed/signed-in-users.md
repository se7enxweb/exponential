---
title: Signed-in users with LiteSpeed Cache
audience: admin, hosting, developer
summary: How Exponential keeps pages of signed-in users with LSCache - the private cache for two minutes (default), role-based sharing with the _lscache_vary cookie, or no caching at all - why a signed-in visitor never gets the anonymous copy, how a user's own POST purges their private pages, and the client IP in LSCache's private key.
keywords: signed-in users, logged in, private cache, private,max-age=120, PrivateMaxAge, SignedIn, private, vary, bypass, _lscache_vary, X-LiteSpeed-Vary, role-based cache, roles, limitations, Owner, private,*, PurgeOwnPrivate, is_logged_in, eZSESSID, client IP, account bar, JavaScript fill, ESI
type: guide
---
# Signed-in users

[LiteSpeed guide](README.md) · Previous: [Setting up](setup-step-by-step.md) · Next: [Purging](purging.md)

## Contents

1. [The three modes](#the-three-modes)
2. [Never the anonymous copy](#never-the-anonymous-copy)
3. [A user's own changes](#a-users-own-changes)
4. [The private cache's key](#the-private-caches-key)
5. [The account bar, notifications and edit buttons](#the-account-bar-notifications-and-edit-buttons)

## The three modes

`httpcache.ini [LiteSpeedSettings] SignedIn`:

| Mode | Header on a signed-in user's content view | Use it when |
|---|---|---|
| `private` (default) | `X-LiteSpeed-Cache-Control: private,max-age=120` (`PrivateMaxAge`) | Pages show the member's own data (a name in the header, vote buttons). LSCache keeps each page for that visitor alone. |
| `vary` | `public,max-age=300` with the role value in the `_lscache_vary` cookie | Pages show nothing of the user. Users with the same roles and assignment limitations share one copy. A user whose policies depend on who they are (Owner, Group, User_Section, User_Subtree and similar limitations) falls back to `private`. |
| `bypass` | `no-cache` | Nothing of a signed-in visitor may be kept by the server. The kernel's own HTTP cache still serves them per role. |

An anonymous visitor with a session (a basket, for example) is treated as `private`: their pages are never shared.

## Never the anonymous copy

LSCache keys its public copies on the cookie `_lscache_vary` by itself, with no server rule (tested on OpenLiteSpeed
1.9.6). Exponential sets it with the sign-in's own answer, so the very next page is never the copy kept for anonymous
visitors: `signed-in` under `private` and `bypass`, the role value under `vary`, `session` for an anonymous visitor
with a session. It is removed again when the visitor has neither the `is_logged_in` cookie nor a session cookie. An
answer that sets it is never kept.

`X-LiteSpeed-Vary: cookie=<name>` (documented by LiteSpeed) did not vary the cache on OpenLiteSpeed 1.9.6 (tested), so
Exponential relies on `_lscache_vary` on both editions. The role value is an HMAC of the user's role ids and limitation
values: it says nothing about the user and cannot be guessed.

## A user's own changes

When a signed-in visitor (or one with a session) sends a form (POST), the answer carries
`X-LiteSpeed-Purge: private,*` (`PurgeOwnPrivate=enabled`): the pages LSCache keeps for them alone are dropped, so they
see their change on the next page. The private lifetime is short (two minutes) for the same reason.

## The private cache's key

On OpenLiteSpeed 1.9.6 the private cache is keyed by the address, the query, **all request cookies and the client IP**
(tested). Two sessions are kept apart; the same session from another IP gets its own copy. Two consequences:

- `private,*` drops every private copy of that client IP, not only of that session. That costs a few renders, never
  correctness.
- Behind a front proxy that hides the client IP (nginx or a CDN in front of LiteSpeed on 127.0.0.1), every visitor
  shares one IP for this key. Visitors stay apart by their cookies (each has their own session cookie), but set
  LiteSpeed's real-IP handling for the front proxy so the key is the visitor's.

## The account bar, notifications and edit buttons

With the default, the parts of a page that belong to one visitor (account bar and user menu, notification counters,
edit buttons and form tokens) are filled in by JavaScript after the page loads, so the same page can be kept for many
visitors. LiteSpeed ESI is the planned alternative for LiteSpeed Enterprise; OpenLiteSpeed does not process ESI (an
`<esi:include>` reached the visitor raw, tested), so it will never be switched on there.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
