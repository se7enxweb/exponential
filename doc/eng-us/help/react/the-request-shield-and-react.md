---
title: The request shield and React
audience: admin, hosting
category: administration
order: 82
summary: How the request shield and the React site work together - the service's own requests signed with X-Exp-Self, the browser check visitors may see, the contact form's fallback, and the rule that allows editing in place to post to the siteaccess's GraphQL address.
keywords: request shield, exp_request_shield, X-Exp-Self, self.key, signature, browser check, 429, EXP-POST, 405, graphql/query, editing in place, rule, exception, pace limit, own requests
type: help
---
# The request shield and React

The request shield checks every request before the kernel starts. React adds a busy client (the SSR service) and,
for editors, posts to the API. Both are taken care of.

## The service's own requests are signed

The service asks the site for many pages from one address. It signs its server-side requests (GraphQL queries, the
read of media's head, video preview checks) with **`X-Exp-Self`**, an HMAC made with the installation's key
`var/request-shield/cache/self.key`, the same signature the shield makes for the kernel's own requests. The shield
lets a validly signed request pass its visitor checks for two minutes, for that address only. A signature grants no
rights: policies, sessions and form tokens still apply.

- The service runs as the site's user, so it can read the key. Never copy the key elsewhere.
- Keep the server's clock right (NTP): the signature carries its time.
- No shield installed, no key file: the requests go unsigned.

## Visitors

Visitors may see the browser check before sign-in and registration, as on any page of the site:
[The browser check](the-browser-check-one-moment-please.md). The React contact form falls back to a normal post when
the shield asks for the check.

## Editing in place needs a POST to the API

The editor sends its drafts to `<siteaccess prefix>/graphql/query` with a `POST`. If the shield's rules refuse a
`POST` there (answer 405, rule `EXP-POST` in the log), editing in place cannot save. Allow `POST` to that address in
the site's own rule file. The kernel still demands the session's form token for every change, and anonymous posts are
refused by the kernel (403). See the [request shield cookbook](../request-shield/cookbook.md) for exceptions.

## Related pages

- [Request shield: start here](../request-shield/README.md)
- [Editing in place does not save](inline-editing-does-not-save.md)
