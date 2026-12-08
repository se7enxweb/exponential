# Security model

> Exponential React · developer and operations guide · [All pages](README.md)

`react_media` adds a second renderer (Node.js) next to PHP. Its security model is short: the service only reads,
only anonymously, only from loopback, and every change goes through the kernel exactly as with the PHP design. This
page lists each rule, where the code enforces it, and what to keep in mind when you extend the service.

## Exposure

| Rule | Where |
|---|---|
| Listens on a loopback address only (`127.0.0.1`, `::1`, `localhost`); any other host is refused at start unless `EXP_SSR_ALLOW_PUBLIC=1` | `readConfig()` in `ssr/src/lib.ts` |
| `EXP_SSR_ALLOW_PUBLIC=1` exists for a private address between web nodes or a container network, never for a public interface | your firewall |
| `EXP_SSR_SITE_URL` must be an origin (`https://host`), `EXP_SSR_SITEACCESS` letters, digits and underscore | `readConfig()` |
| Runs as the site's own user; the systemd unit adds `NoNewPrivileges`, `ProtectSystem=strict`, `ProtectHome=read-only`, `PrivateTmp`, `RestrictAddressFamilies`, `RestrictNamespaces`, `MemoryMax=512M` | `ssr/systemd/exp-react-ssr@.service` |
| vcc's unit runs as the site's user, never root, with `NoNewPrivileges`, `ProtectSystem=full`, `PrivateTmp` | vcc |

The front routes only `GET` and `HEAD` below the prefix and the bundle below `<prefix>/_ssr/`. `POST /_ssr/purge`
has no authentication and relies on loopback; never route it from a public front.

## Reads only, anonymous only

- Every `POST` goes to PHP (`X-Exp-SSR-Reason: method`). Forms post to the kernel with media's action and field
  names; the kernel checks form tokens, policies and workflows.
- Pages are rendered from anonymous API reads (or with a public read key, which may only read), so a cached page holds
  public content only and may be shared between visitors.
- A visitor with a session cookie (`eZSESSID...` or `is_logged_in`) gets the same public page with
  `Cache-Control: private, no-store`.
- Pages drawn for one session (sign-in, profile, registration, basket, wish list) are read from the session end point
  **with the visitor's own cookie** and never cached; the kernel session stays the only truth. Their answers are
  `private, no-store`, and the kernel's `Set-Cookie` is passed on.
- The API answer cache keeps only successful anonymous reads: no `Authorization`, no `Cookie`, no mutation, no errors
  (`cacheKey()`, `cacheable()` in `ssr/src/apicache.ts`).

## Output encoding

- React escapes every text and attribute.
- Rich text is the kernel's rendered HTML from the API, inserted with `dangerouslySetInnerHTML`. Treat it as trusted
  kernel output; never pass visitor input through the same component.
- Links from block parameters pass `linkHref()` in `lib.ts`, which drops `javascript:`, `vbscript:` and `data:`.
- The hydration data is written by `jsonForScript()`, which escapes `<`, `>`, `&`, U+2028 and U+2029.
- `serveAsset()` in `server.ts` normalizes the path, serves only below `dist/client/assets/`, and only `.js`,
  `.css` and `.map` with their types (anything else as `application/octet-stream`).

## CSRF and inline editing

The service holds no form token. The inline editor (`ssr/src/edit/index.ts`, loaded only for signed-in users) reads
the token of the PHP page and sends it as `X-CSRF-Token` with every request to `<prefix>/graphql/query`. The kernel
runs a mutation only with that token. A form token is never written into a cached page.

## Webhooks

`POST /_ssr/webhook` exists only with `EXP_SSR_WEBHOOK_SECRET`. The receiver of `@exponentialcms/client` checks the
HMAC-SHA256 signature (`X-Exponential-Signature: sha256=<hex>` over `X-Exponential-Timestamp + "." + body`), the
timestamp, drops deliveries it has handled (answer `200 duplicate`), and refuses bodies over 1 MiB (`413`). Rotate:

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

## Keys and secrets

| Secret | Lives in | Never in |
|---|---|---|
| Public read key (`EXP_SSR_API_KEY`) | the service environment file | repositories, images, the browser bundle |
| Webhook secret (`EXP_SSR_WEBHOOK_SECRET`) | the service environment; the kernel keeps its copy in the secret store | settings files |
| Request shield key (`var/request-shield/cache/self.key`) | the installation, readable by the site's user | environment files, other hosts |

## Content Security Policy

The service sets no CSP; send it from the front. A React page needs `script-src 'self'` for media's color mode guard,
media's scripts it links and the bundle below `<prefix>/_ssr/assets/`. The inline JSON blocks (`exp-react-data`,
`exp-cc-config`, JSON-LD) are data, not scripts.

## See also

- [The request shield and the SSR service](request-shield-interplay.md)
- [The public read key](public-read-key.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [Events, webhooks and subscriptions](../events-and-webhooks.md)
- [Security and audit](../../guides/security-and-audit.md)
