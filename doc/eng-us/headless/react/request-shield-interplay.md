# The request shield and the SSR service

> Exponential React · developer and operations guide · [All pages](README.md)

An installation with the extension `exp_request_shield` checks every request before the kernel: methods per path,
budgets per visitor, a JavaScript browser check for new or fast clients, and the origin of form posts. The SSR service
sends many requests from one address and runs no JavaScript, so it identifies itself with a signature the shield
trusts. This page explains that signature, the browser check, and the one rule a site adds for inline editing.

## X-Exp-Self: the installation's own requests

`ssr/src/selfsign.ts` makes the same signature as the shield's `expRequestShield::selfHeader()`:

```text
X-Exp-Self: <unix time>.<hex HMAC-SHA256>
HMAC input: "<time>\n<METHOD>\n<host, lower case>\n<path with query>"
key:        var/request-shield/cache/self.key      (64 hexadecimal digits)
```

- The shield accepts a valid signature **before its visitor checks**, for two minutes and only for the address that
  was signed. The kernel's own rules still apply in full: policies, the session, form tokens.
- `EXP_SSR_SELF_KEY_FILE` names another key file (a container that mounts the key read-only).
- No key file means no header: `ownRequestSignature()` returns `null` and requests go out unsigned, which is right
  for an installation without the shield.

Signed requests:

| Request | Code |
|---|---|
| every GraphQL query of a page (`/api/graphql`) | `signedFetch()` in `ssr/src/data.ts`, around the client's `fetch` |
| the session end point `<prefix>/graphql/query` (sign-in, profile, basket, wish list) | `loadSessionForms()` in `ssr/src/data.ts` |
| media's page head, read for the stylesheet links | `themeAssets()` in `ssr/src/theme.ts` |
| the `HEAD` checks of video preview images | `resolveVideoThumbs()` in `ssr/src/videothumb.ts` |

The browser never sees the key or a signature: `theme.ts` and `videothumb.ts` are also part of the browser bundle and
receive the signer as a parameter instead of importing `selfsign.ts`.

## The browser check (429)

A new client, or one over its pace, gets the shield's browser check: HTML for pages, and on `/api/**` a JSON `429`
with the header `Request-Shield-Challenge`. The SSR service never sees it as long as its requests are signed. When the
key is unreadable (wrong owner, wrong path), symptoms are:

- many pages declined with the reason `error`, and `render-failed` log lines whose error names the refused call;
- `media head unavailable: ...` when the head read is refused.

Check the key as the site's user: `test -r var/request-shield/cache/self.key && echo readable`. Keep the clocks in
sync (NTP): a signature carries its time.

Test harnesses that compare pages from outside the node are visitors too: they pass the check once in a real
browser context and then fetch through that context.

## Inline editing: allow POST to the session end point

The inline editor of signed-in users sends its GraphQL requests from the browser to `<prefix>/graphql/query`, with the
session cookie and `X-CSRF-Token`. The shipped `exponential.rules` allow `POST` on `/api/**` and on form modules, not
on that path, so the shield answers `405` (rule `EXP-POST`) until the site allows it. Add to
`settings/request-shield/request-shield.rules`:

```text
# Inline editing on react_media: the editor of a signed-in user posts to the session end point of GraphQL of the
# react siteaccess. The kernel answers it only for a signed-in session with the policy graphql/query and runs a
# mutation only with the session's form token (X-CSRF-Token). Only this path, only POST, only from the site's pages.
[EXAMPLE-REACT-EDIT] allow POST /react/graphql/query   # react_media inline editing: signed-in sessions only
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

The `expect` line is a test the shield runs when the rules load. Anonymous posts then reach the kernel, which refuses
them with `403`; signed-in sessions work. The rule file is per node; copy it to every web node.

## The public read key and the shield

The shield and the API's rate limit are separate. The signature keeps the shield out of the way; the API still counts
the service as an anonymous client (`graphql.ini RateLimitAnonymous=120` per minute and address) unless it sends a
public read key, which has its own limit (`RateLimitPublicKey=3000`). See [The public read key](public-read-key.md).

## See also

- [Setting up the request shield](../../guides/request-shield.md)
- [CORS, rate limits and the request shield](../cors-rate-limits-and-shield.md)
- [Security model](security-model.md)
- [The public read key](public-read-key.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
