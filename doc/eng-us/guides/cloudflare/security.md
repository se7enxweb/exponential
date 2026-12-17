---
title: Cloudflare security for Exponential - WAF, rate limiting, bots, Turnstile, Access, Tunnel and mTLS
audience: admin, hosting, developer
summary: Using Cloudflare's security features for an Exponential site - WAF managed rules and the rich-text editor, custom rules for the login, the administration and the API, rate limiting rules for login, search and language switching with a real crawl storm as the example, Bot Fight Mode, Turnstile and the captcha datatypes Exponential ships, Zero Trust Access in front of the admin siteaccess, Cloudflare Tunnel instead of open ports, mTLS for machine clients of the API, and how all of it works with the request shield.
keywords: Cloudflare, WAF, managed rules, OWASP, custom rules, rate limiting, brute force, /user/login, admin siteaccess, /api/, /api/graphql, oauth token, switchlanguage, content/search, crawl storm, Bot Fight Mode, Super Bot Fight Mode, managed challenge, Turnstile, captcha, hCaptcha, reCAPTCHA, Zero Trust, Access, Cf-Access-Jwt-Assertion, Cloudflare Tunnel, cloudflared, mTLS, API Shield, client certificate, exp_request_shield, request shield, trust
type: guide
---
# Security

[Cloudflare guide](README.md) · Previous: [Purging Cloudflare on publish](purging.md) · Next: [Storage and media](storage-and-media.md)

Cloudflare stops traffic before it costs the origin anything; Exponential decides what a request may do once it
arrives (roles and policies, the form token, two-factor login, API scopes, the request shield). Use both: the edge
for volume and known attacks, Exponential for everything that needs to know the user.

## Contents

1. [Before you start: the visitor's address](#before-you-start-the-visitors-address)
2. [WAF managed rules](#waf-managed-rules)
3. [Custom rules for Exponential](#custom-rules-for-exponential)
4. [Rate limiting rules](#rate-limiting-rules)
5. [A real case: a crawl storm on language switching and search](#a-real-case-a-crawl-storm-on-language-switching-and-search)
6. [Bots](#bots)
7. [Turnstile and captchas on forms](#turnstile-and-captchas-on-forms)
8. [Zero Trust Access in front of the administration](#zero-trust-access-in-front-of-the-administration)
9. [Cloudflare Tunnel instead of open ports](#cloudflare-tunnel-instead-of-open-ports)
10. [mTLS for machine clients of the API](#mtls-for-machine-clients-of-the-api)
11. [Cloudflare and the request shield together](#cloudflare-and-the-request-shield-together)

## Before you start: the visitor's address

Every rule at the origin (the request shield, login throttling, the logs) needs the visitor's real address, not
Cloudflare's: [The visitor's real address](dns-proxying-and-tls.md#the-visitors-real-address). Do this first.

## WAF managed rules

- Switch on the **Cloudflare Managed Ruleset**, and the **OWASP Core Ruleset** if your plan has it, in "log" first.
- The administration posts HTML: the online editor sends rich text, templates and settings pages send markup. OWASP
  rules flag that as cross-site scripting. Add a **skip** for the administration only: its host
  (`admin.example.com`), or its path (`/admin/`), ideally only for requests that also passed
  [Access](#zero-trust-access-in-front-of-the-administration).
- Front-end forms that take rich text (comments, forum posts) need the same check: read the log before you switch
  from "log" to "block".

## Custom rules for Exponential

Paths that matter (with a siteaccess in the path, they start with `/<siteaccess>/`):

| Path | What |
|---|---|
| `/user/login`, `/user/register`, `/user/forgotpassword`, `/user/activate` | sign-in, registration, password reset |
| `/content/action`, `/content/edit`, `/content/collectedinfo` | editing and front-end forms, information collection |
| `/switchlanguage/to/` | language switching between siteaccesses |
| `/content/search` | the built-in search |
| `/api/` | `index_rest.php`: the content API (`/api/content/v1`), GraphQL (`/api/graphql`), OAuth tokens (`/api/auth/v1/oauth/token`), REST v1/v2 (`/api/ezp/v1`, `/api/ezp/v2`) |
| `/oauth/authorize` | the OAuth authorization page for apps |
| the administration | its own host, or `/admin` (the name of the admin siteaccess) |

Examples (Security > WAF > Custom rules):

- **Administration only from your country or network** (when you do not use Access):
  `(http.host eq "admin.example.com") and not ip.src in {192.0.2.0/24}` → Block.
- **Blocking the API by country** is usually too blunt; prefer the [rate limits](#rate-limiting-rules) and the API's
  own settings (`graphql.ini Introspection=signed-in` keeps the schema to signed-in requests).
- **Methods:** `(http.request.uri.path eq "/user/login" and not http.request.method in {"GET" "POST"})` → Block.
- **Forms from outside:** `(http.request.method eq "POST" and starts_with(http.request.uri.path, "/user/register"))`
  → Managed Challenge, which uses Cloudflare's challenge platform (the same as Turnstile) with no change to Exponential.

Keep a challenge away from `/api/`: apps and server-side programs cannot answer a challenge.

## Rate limiting rules

Counted per visitor address (and per path where the rule says so), at the edge:

| Rule | Matches | Suggested start | Action |
|---|---|---|---|
| Sign-in | `POST` to `/user/login`, `/admin/user/login`, `/api/auth/v1/oauth/token` | 10 per minute | Block for 10 minutes |
| Registration and password reset | `POST` to `/user/register`, `/user/forgotpassword` | 5 per 10 minutes | Managed Challenge |
| Language switching | `/switchlanguage/to/` | 30 per minute | Managed Challenge |
| Search | `/content/search` | 30 per minute | Managed Challenge |
| API | `/api/` | what your apps really send, times two | Block (`429`) |

- Exponential has its own limits behind these: `MaxNumberOfFailedLogin` locks an account (off by default), the
  OAuth password grant counts failures (`rest.ini PasswordGrantMaxFailures`, `PasswordGrantFailureWindow`), API keys
  have a per-minute limit, and the request shield paces visitors. The edge rule keeps the volume away; the kernel's
  rules know the account.
- Start in "log" (or with a high threshold), look at the matches for a week, then tighten.
- Apps behind one carrier address (mobile networks) share an address: keep API limits generous and let API keys and
  OAuth limits decide per client.

## A real case: a crawl storm on language switching and search

A large community site on Exponential, with many siteaccesses for its languages, slowed to a crawl without any
change on its side. The logs showed crawlers walking every page's language links
(`/switchlanguage/to/<siteaccess>/<path>`) for every page in every language, and requesting search result pages with
ever new query strings. None of these can come from a cache: language switching answers each request with a redirect
that depends on the page, and every search query is a new page. Each request was a full PHP request; the number of
combinations was effectively unlimited.

What fixed it, in this order:

1. A **rate limiting rule** on `/switchlanguage/to/` and on `/content/search`, counted per address, with a Managed
   Challenge past the threshold. Real visitors switch language once and search a few times; crawlers stopped at the
   challenge.
2. The request shield at the origin, with Cloudflare trusted, paces what still arrives per real visitor address
   ([The request shield](../request-shield.md)).

The same pattern fits every page that cannot be cached and can be multiplied by a parameter: search, filters with
many combinations, calendar views far into the future, print and PDF views.

## Bots

- **Bot Fight Mode** (and Super Bot Fight Mode on paid plans) challenges or blocks automated traffic for the whole
  zone. Check that what must reach the site still does: apps and programs using `/api/`, uptime monitors, your
  payment provider's callbacks, webhook senders, and search engine crawlers you want (verified bots are let through).
  Where the plan lets you, exclude `/api/` and callback paths.
- **AI crawlers:** Cloudflare can block known AI crawlers separately, and can serve a `robots.txt` that names them;
  Exponential's own `robots.txt` stays where it is.
- **Crawl budget:** the edge cache answers well-behaved crawlers for anonymous pages; [edge caching](edge-caching-without-varnish.md)
  helps more against crawl load than any block.

## Turnstile and captchas on forms

**What Exponential ships:** the extensions `hcaptcha` and `recaptcha` (required by the root `composer.json`), each
with a datatype that you add as an attribute to a content class. A form of that class (a feedback or contact form,
a comment) then asks for the captcha when it is submitted.

**Cloudflare Turnstile is not built in.** There is no Turnstile datatype. Three ways to use it:

1. **No code: a challenge rule.** A WAF custom rule with **Managed Challenge** on the form's `POST` path
   (`/content/action`, `/user/register`) or on the form page uses Cloudflare's challenge, which is Turnstile's
   technology, at the edge. Nothing changes in Exponential. Visitors who passed once are not asked again for the
   clearance's lifetime.
2. **The widget in a template, checked by your own code.** Add the Turnstile script and
   `<div class="cf-turnstile" data-sitekey="...">` to the form's template. The widget alone protects nothing: the
   token it adds (`cf-turnstile-response`) must be verified on the server against
   `https://challenges.cloudflare.com/turnstile/v0/siteverify` with the secret key. That needs PHP: a datatype of
   your own (the `hcaptcha` datatype is a good model; its verification URL and the posted field are the parts that
   differ) or a check in your module. Keep the secret in the kernel's secret store, not in an INI file.
3. **Use hCaptcha or reCAPTCHA** as shipped, and Cloudflare's challenge rules at the edge.

## Zero Trust Access in front of the administration

Cloudflare Access puts a sign-in (your identity provider, one-time PIN by mail) in front of a host or a path, before
a request reaches Exponential.

- **Application:** a self-hosted application for `admin.example.com`, or for `www.example.com/admin` when the
  administration is a path siteaccess. A separate host is easier to protect and to exclude from caching.
- **Policy:** your staff's identity provider group, or their mail domain; require a device posture or a country if
  you need to.
- **Exponential's login stays:** Access decides who may reach the administration; Exponential decides what they may
  do. Keep two-factor login or passkeys switched on in Exponential as well ([Two-factor login](../two-factor-login.md),
  [Passkeys](../passkeys.md)).
- Exponential does not read the `Cf-Access-Jwt-Assertion` header and does not sign users in from Access (no single
  sign-on from Access is built in). If you rely on Access alone, also make sure the origin cannot be reached around
  it ([Closing the origin](dns-proxying-and-tls.md#closing-the-origin)), or validate the header in the web server.
- Paths the administration needs from outside (the editor's preview of the public site, the help pages it opens) stay
  on the public host. Server-side tasks (`./console`, cron parts) do not go through Cloudflare at all.

## Cloudflare Tunnel instead of open ports

`cloudflared` on the origin opens an outbound connection to Cloudflare; the web server listens on loopback only and
no web port is open to the internet.

- Point the tunnel at the local web server (`https://localhost:443` with `noTLSVerify` for the origin's own
  certificate, or `http://localhost:80`) or at Velocity's local port.
- Requests now come from `127.0.0.1`, which `TrustedProxies[]` trusts by default. Set
  `ClientIpByCustomHTTPHeader=CF-Connecting-IP` (or `X-Forwarded-For`) and the kernel takes the visitor's address
  from `cloudflared`'s header; with Apache or nginx, use their real-IP module with `127.0.0.1` as the trusted proxy.
- Behind plain HTTP from `cloudflared`, the kernel needs `X-Forwarded-Proto: https` from the trusted loopback to build
  `https://` links; `cloudflared` sends it.
- Several connectors (replicas) of one tunnel keep it up when one host fails. For weighted, health-checked traffic
  over several nodes, give each node its own tunnel and put them in a load balancer
  ([Clusters and reliability](clusters-and-reliability.md)).
- SSH and database access for staff can go through the same tunnel with Access, instead of open ports.

## mTLS for machine clients of the API

For programs that call the API (an ERP pushing content, a partner's importer), Cloudflare's API Shield can require
a client certificate:

- Give those programs a host of their own (`api.example.com`, a siteaccess or the same installation's `/api/`).
- Create client certificates in Cloudflare (SSL/TLS > Client Certificates) and enable mTLS for that host.
- A custom rule blocks `/api/` on that host when `not cf.tls_client_auth.cert_verified`.
- Exponential still authenticates every call with OAuth or an API key and checks its scopes and policies; mTLS only
  decides who may connect. Browser apps and mobile apps use the public host without mTLS.

## Cloudflare and the request shield together

The request shield (`exp_request_shield`, [The request shield](../request-shield.md)) runs at the very start of every
request at the origin. Behind Cloudflare:

- it must see the visitor's address: either the web server sets `REMOTE_ADDR` (mod_remoteip, nginx `real_ip`), or
  the shield's rules `trust` Cloudflare's ranges;
- Cloudflare's rules take the volume; the shield's rules know Exponential's paths, its pace limits and its browser
  check, and keep working if a request reaches the origin some other way;
- a `429` or a browser check from the shield is an answer of the origin: look at its `cf-cache-status` once and
  make sure no Cache Rule (one that caches status codes, or overrides the edge TTL) stores it.

## Related pages

- [The request shield](../request-shield.md)
- [CORS, rate limits and the request shield (headless)](../../headless/cors-rate-limits-and-shield.md)
- [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)
- [Security and audit](../security-and-audit.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
