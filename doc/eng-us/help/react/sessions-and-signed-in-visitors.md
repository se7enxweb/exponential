---
title: Sessions and signed-in visitors
audience: admin, website-creator, developer
category: hosting
order: 80
summary: How the React site treats visitors with a session - what counts as a session, cached pages sent private, module forms from PHP, pages drawn per session with the visitor's own cookie, and why the service itself stays anonymous.
keywords: session, signed in, eZSESSID, is_logged_in, cookie, private, no-store, session form, per session, BYPASS, form token, anonymous, kernel session, source of truth
type: help
---
# Sessions and signed-in visitors

## The service is anonymous

The SSR service reads the API without any visitor's identity. Every cached React page shows what an anonymous
visitor may see, and can be shared between visitors. The kernel's session stays the only source of truth for who
someone is.

## What counts as a session

| Cookie | Meaning |
|---|---|
| `eZSESSID...` | the kernel started a session (for example after something was put in the cart) |
| `is_logged_in=true` | the visitor is signed in |

## How each kind of page treats a session

| Page | Visitor without a session | Visitor with a session |
|---|---|---|
| Content pages | from the page cache, `public, max-age=60` | the same page from the cache, sent `private, no-store` |
| Cached module pages (forgotten password, search) | React | PHP (`session form`): forms need the session's form token |
| Per-session pages (cart, sign-in, registration, profile, wish list) | as the page needs | React, drawn for this request with the visitor's own cookie, `BYPASS`, `private, no-store` |
| Editing in place | not loaded | loaded for signed-in visitors, working with their session |

For a per-session page, the service asks the kernel with the visitor's cookie, renders the page for that request
only, never keeps it, and passes the kernel's `Set-Cookie` headers on to the browser.

## Personal content

Cached React pages carry no personal details. Anything personal is drawn per session or by the kernel's own pages.

## Related pages

- [Permissions and what React shows](permissions-and-what-react-shows.md)
- [Signing in and your account](signing-in-and-your-account.md)
