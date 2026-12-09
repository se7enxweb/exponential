# The session end point <prefix>/graphql/query

> Exponential React · developer and operations guide · [All pages](README.md)

Besides `/api/graphql`, every siteaccess has a second GraphQL end point: the module view `graphql/query`, reached at
`<siteaccess prefix>/graphql/query` (for the React siteaccess `/react/graphql/query`). It runs with the web session
of the request, the same session PHP pages use. `react_media` uses it in two places: the SSR service, for pages that
depend on the visitor's session, and the inline editor in the browser. This page explains both and the rules around
them.

## The two GraphQL end points

| | `/api/graphql` | `<prefix>/graphql/query` |
|---|---|---|
| Who is the requester | anonymous, an API key, a public read key or an OAuth token | the web session of the cookie |
| `accountForms` | `null` | answered for the session |
| Commerce basket of the web session | no | `commerceBasketGet`, `commerceWishlistGet` |
| Persisted-queries-only mode | applies | not applied (the playground of Setup > GraphQL runs here) |
| Caching | anonymous answers may be cached | `Cache-Control: private, no-store` |
| Policy | per operation | `graphql/query` in the siteaccess, for the user of the session |

`graphql.ini [GraphQLSettings] Enabled` switches both: disabled, "the session end point graphql/query answers 404".

## From the SSR service, as the visitor

For `user/login`, `user/edit`, `user/register`, the basket and the wish list, `loadSessionForms()` posts to the
session end point **with the visitor's own `Cookie` header**:

```ts
if (cookie !== '') headers['Cookie'] = cookie;
const endpoint = `${config.siteUrl}${config.prefix}/graphql/query`;
const self = ownRequestSignature(endpoint, 'POST');     // X-Exp-Self, when the request shield's key exists
if (self) headers['X-Exp-Self'] = self;
const res = await fetchImpl(endpoint, { method: 'POST', headers, body: JSON.stringify({ query: sessionFormsQuery(kind, signedIn) }),
                                        redirect: 'manual', signal: AbortSignal.timeout(config.timeoutMs) });
if (res.status !== 200) throw new NotMine(`session end point ${res.status}`);
```

- The kernel session stays the only truth: a passkey challenge is issued into it, the form token is its own.
- The kernel's `Set-Cookie` headers are passed on to the browser.
- Nothing of it is cached: neither the API answer cache (a request with a `Cookie` header is never stored) nor the
  page cache (`X-Exp-SSR-Cache: BYPASS`).
- A refusal leaves the page to PHP.

## From the browser: the inline editor

A signed-in editor (cookie `is_logged_in=true`) loads the editor chunk. It writes drafts through the GraphQL
mutations of `@exponentialcms/write` on `<prefix>/graphql/query` with the editor's own cookies. Every mutation
carries the session's form token as `X-CSRF-Token`; the editor reads the token from the PHP page's
`<meta name="csrf-token">`, fetched with `X-Exp-SSR: off`. The kernel answers the end point only for a signed-in
session with the policy `graphql/query`, and runs a mutation only with the right token.

## Policies

| Use | Role | Policy |
|---|---|---|
| Sign-in page drawn by React | Anonymous | `graphql/query`, limited to the React siteaccess |
| Profile, signed-in basket and wish list | the visitor's own roles | `graphql/query` |
| Inline editing | the editor's roles | `graphql/query` plus `content/edit` on the node |

## The request shield in front

A site with `exp_request_shield` checks visitors before the kernel sees them. Two things keep the end point usable:

- The SSR service's calls carry `X-Exp-Self`, the installation's own-request signature (two minutes, one address).
  The shield lets them through before its visitor checks; the kernel's own rules still apply in full.
- The editor's POSTs come from the browser. Where the shield's rules refuse POSTs by default, allow this one path,
  for example:

```text
# Inline editing on react_media: signed-in sessions only (kernel policy + form token)
[EXAMPLE-REACT-EDIT] allow POST /react/graphql/query
expect POST /react/graphql/query header Origin:https://www.example.com with pass   answered
```

An anonymous POST then reaches the kernel, which answers 403; signed-in sessions work.

## Try it

```bash
# as an anonymous visitor (a cookie jar keeps the session the kernel starts)
curl -s -c jar -b jar https://www.example.com/react/graphql/query -H 'Content-Type: application/json' \
  -d '{"query":"{ accountForms { login { rememberMe canRegister } } }"}'
```

## See also

- [accountForms](account-forms.md)
- [Pages drawn for one session](session-pages.md)
- [Inline editing for signed-in editors](inline-editing.md)
- [The request shield and the SSR service](request-shield-interplay.md)
- [Authentication](../authentication.md)
