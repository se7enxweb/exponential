# OAuth for apps: public clients, PKCE, discovery and refresh tokens

**What this is.** How a mobile, desktop or browser application signs people in to an Exponential site with OAuth 2:
registering it as a **public client** (no secret, PKCE with S256), its **redirect URIs** (several per client,
loopback addresses with any port, private-use schemes, https), the **authorization server metadata** an app reads to
find the end points (RFC 8414), **refresh token rotation** with reuse detection, and calling the API from a browser
(CORS). It follows OAuth 2.0 for Native Apps (RFC 8252) and the OAuth 2.0 Security Best Current Practice (RFC 9700).

**When to read it.** When you build an app on Exponential where each person signs in with their own account (the
Exponential App, a companion app, a single-page web application, a desktop tool), and when you run a site that such
apps connect to.

**Since** Exponential 6.0.15. The database needs the step `6.0.15-oauth-public-clients` (`./console exp:upgrade`);
until then no authorization code is issued.

## Contents

1. [The flow in one picture](#the-flow-in-one-picture)
2. [Registering an app](#registering-an-app)
3. [Redirect URIs](#redirect-uris)
4. [Discovery: the metadata document](#discovery-the-metadata-document)
5. [Signing in](#signing-in)
6. [Refresh tokens: rotation and reuse detection](#refresh-tokens-rotation-and-reuse-detection)
7. [Browser apps: CORS](#browser-apps-cors)
8. [What a public client cannot do](#what-a-public-client-cannot-do)
9. [Settings](#settings)
10. [Security notes](#security-notes)
11. [Related pages](#related-pages)

## The flow in one picture

```text
app                                   site
 |  GET /.well-known/oauth-authorization-server  ->  issuer, authorization_endpoint, token_endpoint, S256
 |  open the system browser:
 |  GET /oauth/authorize?response_type=code&client_id=exponential-app
 |      &redirect_uri=earth.exponential.app:/oauth/callback&state=<random>
 |      &code_challenge=<BASE64URL(SHA256(verifier))>&code_challenge_method=S256
 |                                       the person signs in (second step included) and confirms the app
 |  <- 302 earth.exponential.app:/oauth/callback?code=<code>&state=<random>
 |  POST /api/auth/v1/oauth/token
 |      grant_type=authorization_code&client_id=exponential-app&code=<code>
 |      &redirect_uri=earth.exponential.app:/oauth/callback&code_verifier=<verifier>
 |  <- {"access_token": "...", "refresh_token": "...", "expires_in": 3600}
 |  every API call: Authorization: Bearer <access_token>
 |  POST /api/auth/v1/oauth/token  grant_type=refresh_token&client_id=exponential-app&refresh_token=<token>
 |  <- a new access token AND a new refresh token; the old refresh token is used up
```

The app never sees the person's password and never holds a secret of its own.

## Registering an app

An administrator registers each app once per site.

**In the administration:** Setup > oAuth admin > New REST application. Choose the client type **Public** for an app
installed on devices or a single-page web application, give the redirect URIs (one per line) and, for an app that is
the same on every site, a fixed client identifier. A public client gets no secret; the type cannot be changed later.

**From the console:**

```bash
./console exp:oauth:client create --name="Exponential App" --public --client-id=exponential-app \
    --redirect-uri=earth.exponential.app:/oauth/callback \
    --redirect-uri=http://127.0.0.1/oauth/callback \
    --redirect-uri=https://se7enxweb.github.io/exponential-app/auth.html
./console exp:oauth:client list
./console exp:oauth:client show exponential-app
./console exp:oauth:client redirect-uris exponential-app --redirect-uri=...   # replaces the list
```

`create` without `--public` registers a confidential client (a server application) and prints its secret once.
`--json` prints the result as JSON. Exit codes: 0 done, 1 refused (the reasons are printed), 2 wrong arguments.

The people who sign in need the policy `oauth/authorize`
([the oauth/authorize policy](../bc/6.0/oauth-authorize-policy.md)).

## Redirect URIs

A client has up to 20 redirect URIs. A request names one of them; it is compared as a whole string, with one
exception:

| Registered | Matches | For |
|---|---|---|
| `https://app.example.com/oauth/callback` | exactly this address | web apps, claimed https links of native apps |
| `com.example.app:/oauth/callback` | exactly this address | native apps (a private-use scheme, RFC 8252 section 7.1) |
| `http://127.0.0.1/oauth/callback` | `http://127.0.0.1:<any port>/oauth/callback` | desktop apps that listen on a port the system gives them (RFC 8252 section 7.3) |
| `http://[::1]/oauth/callback` | `http://[::1]:<any port>/oauth/callback` | the same with IPv6 |

Rules a redirect URI must follow:

- no fragment (`#`), no user information (`user@`), no white space or control characters, at most 2000 characters;
- never `javascript:`, `data:`, `vbscript:`, `file:`, `about:`, `blob:`, `filesystem:`, `view-source:`, `ws:`, `wss:`;
- for a **public** client: `https` with a host; `http` only on `127.0.0.1` or `[::1]`; any other scheme in reverse
  domain order (it contains a dot, such as `earth.exponential.app`), so two apps are unlikely to claim the same one;
- `localhost` is not a loopback address here: a name can be resolved elsewhere (RFC 8252 section 8.3). Use
  `127.0.0.1`.

The token request must repeat the redirect URI of the authorization request exactly, port included (RFC 6749 section
4.1.3); another registered address does not redeem the code. A client stored before 6.0.15 keeps its single
"Endpoint URI" as its only redirect URI.

## Discovery: the metadata document

`GET /.well-known/oauth-authorization-server` (RFC 8414) answers without authentication:

```json
{
  "issuer": "https://www.example.com",
  "authorization_endpoint": "https://www.example.com/oauth/authorize",
  "token_endpoint": "https://www.example.com/api/auth/v1/oauth/token",
  "response_types_supported": ["code"],
  "response_modes_supported": ["query"],
  "grant_types_supported": ["authorization_code", "refresh_token"],
  "token_endpoint_auth_methods_supported": ["client_secret_post", "none"],
  "code_challenge_methods_supported": ["S256"],
  "authorization_response_iss_parameter_supported": false,
  "exp_pkce_required_for_public_clients": true,
  "exp_refresh_token_rotation": true,
  "exp_refresh_token_reuse_detection": "public",
  "exp_loopback_redirect_any_port": true,
  "exp_token_scopes": true
}
```

- The same document is at `/api/auth/v1/oauth/metadata`, for web servers that do not pass `/.well-known` to the
  installation. With Apache the rule is in `.htaccess_root`: a `/.well-known/<name>` that is no file on disk goes to
  `index_rest.php`; with nginx `location ^~ /.well-known/` tries the file and then the REST kernel (see
  [the nginx example](../examples/web-servers/nginx.md)). The REST kernel answers the names of `rest.ini
  [WellKnownSettings] Map[]` and 404 for any other; an extension adds its own (such as `assetlinks.json`) with
  `Map[<name>]=<route below the API prefix>` and a route of its REST provider.
  Where the web server's rules predate that rewrite and send `/.well-known/<name>` to `index.php`, `index.php` hands
  every such name (one segment) to the REST kernel without reading a setting, so the names an extension maps answer
  there too; deeper paths (ACME) and dot names stay with the web server and the site.
- `password` appears in `grant_types_supported` only while `PasswordGrantClients[]` names a client; `plain` in
  `code_challenge_methods_supported` only with `AllowPlainPkce=enabled` (and never for a public client).
  `response_types_supported` names only `code`: the implicit grant (`ImplicitGrant`) is kept for confidential clients
  written before, never offered to a public client while PKCE is required for it, and not advertised.
- With OpenID Connect (on by default) the document also names the userinfo, JWKS, end-session and revocation end points
  and `scopes_supported` (`openid`, `profile`, `email`), and is served at `/.well-known/openid-configuration` as well:
  see [OpenID Connect](openid-connect.md). The scope of a grant decides what the ID token and userinfo carry; the
  access token still acts with the rights of its user in the REST API. A personal API key can be narrowed
  ([Authentication, Scopes](authentication.md#scopes)).
- `issuer` is `Issuer` when set, otherwise `site.ini [SiteSettings] SiteURL` with `https://` in front; never the host
  a request names. With neither, the document is not served (404, and a line in the error log).
- A public client never gets the password grant, also when `PasswordGrantClients[]` lists it (a warning is logged).

## Signing in

1. Make a `code_verifier` of 43 to 128 characters of `[A-Za-z0-9-._~]` (64 random characters is a good choice) and
   `code_challenge = BASE64URL(SHA256(code_verifier))` without padding; make a random `state`.
2. Open the **system browser** (ASWebAuthenticationSession, Custom Tabs, the default browser on the desktop), never an
   embedded web view, at the `authorization_endpoint` with `response_type=code`, `client_id`, `redirect_uri`, `state`,
   `code_challenge` and `code_challenge_method=S256`.
3. The person signs in on the site's own page (the second sign-in step happens there) and confirms the app. A
   **public** client is confirmed on **every** sign-in (`PublicClientConsent=always`): another app on the device could
   use its client_id and redirect URI, so a code is never handed out without the person seeing the request.
4. The site redirects to the redirect URI with `code` and `state`. Compare `state`; abort on a mismatch.
5. `POST` the code to the `token_endpoint` (`application/x-www-form-urlencoded`) with `grant_type=authorization_code`,
   `client_id`, `code`, the same `redirect_uri` and `code_verifier`. A public client sends no `client_secret`.
6. Send `Authorization: Bearer <access_token>` with every request. The token expires after `expires_in` seconds
   (`TokenTTL`, one hour by default).

Errors at the authorization end point come back to the redirect URI as `error` and `error_description` with the
`state`, except when the client or the redirect URI is wrong: then the site answers `400` itself and redirects nowhere.

## Refresh tokens: rotation and reuse detection

Every refresh returns a **new refresh token**; the old one is used up. Keep only the newest.

For public clients (`RefreshTokenReuseDetection=public`, the default) the server remembers the SHA-256 hash of every
refresh token it rotated, until that token would have expired (`ezprest_token_rotated`). If a used-up refresh token
comes back, either the app or someone who copied the token used it twice; the server cannot tell which, so it
**revokes every token of that app and user** and answers `400 invalid_grant` ("Specified refresh-token was already
used; the sign-in was revoked."). The person signs in again; a thief is locked out.

The same holds for two refreshes with one token at the same time: only the first gets new tokens. An app must
therefore refresh from one place (one request in flight per site), not from every screen at once.

A refresh token expires `RefreshTokenTTL` seconds after the last refresh (30 days by default). A disabled or locked
user gets no new tokens.

## Browser apps: CORS

A single-page application calls the API from another origin. Allow its origin exactly in `rest.ini [CorsSettings]`
(a siteaccess or override file); the settings cover everything below `/api`: the content API, `/api/graphql`, the
token end point and the metadata.

```ini
[CorsSettings]
Cors=enabled
AllowedOrigins[]=https://se7enxweb.github.io
ExposedHeaders[]=ETag
ExposedHeaders[]=X-Request-Id
ExposedHeaders[]=Retry-After
ExposedHeaders[]=X-Exponential-Schema
```

An origin is scheme, host and port, never a path or a trailing slash. Keep `AllowCredentials=disabled`: the app sends
its token in the `Authorization` header, not cookies. The default `AllowedHeaders[]` include `Authorization`,
`Content-Type` and `If-None-Match`. Details: [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md).

A browser app is a public client; its redirect URI is an https page of the app (for example
`https://se7enxweb.github.io/exponential-app/auth.html`). Keep the refresh token in memory, or in `sessionStorage`
only when the person chose to stay signed in, never in `localStorage`.

## What a public client cannot do

| | Confidential client | Public client |
|---|---|---|
| Client secret | yes, shown once | none |
| PKCE | optional (`RequirePkceForConfidentialClients`) | required, `S256` only |
| `response_type=token` (implicit) | only with `ImplicitGrant=enabled` (off by default) | refused while PKCE is required |
| Consent | asked once | asked on every sign-in (`PublicClientConsent`) |
| Refresh token reuse detection | with `RefreshTokenReuseDetection=all` | yes |
| Redirect URIs | as before, also plain http | https, loopback, reverse domain scheme |

## Settings

`rest.ini [OAuthSettings]`:

| Setting | Default | Meaning |
|---|---|---|
| `RequirePkceForPublicClients` | `enabled` | a public client must send a `code_challenge` |
| `AllowPlainPkce` | `disabled` | accept `plain` (confidential clients only) |
| `ImplicitGrant` | `disabled` | offer `response_type=token` (off since 6.0.15); never to a public client while PKCE is required for it |
| `PublicClientConsent` | `always` | `always`: confirm a public client on every sign-in; `remembered`: once |
| `RefreshTokenReuseDetection` | `public` | `public`, `all` or `disabled` |
| `ServerMetadata` | `enabled` | serve the metadata document |
| `Issuer` | empty | the issuer; empty: `https://` + site.ini `SiteURL` |
| `AuthorizationEndpoint` | empty | empty: `{issuer}/oauth/authorize`; set it when people sign in on another siteaccess |
| `TokenTTL`, `RefreshTokenTTL` | `3600`, `2592000` | lifetimes in seconds |

## Security notes

- A public client's `client_id` is not a secret. PKCE binds each code to the app that asked for it; the consent on
  every sign-in keeps an impersonating app from getting a code silently.
- The server never stores a refresh token it rotated, only its hash; the table is no use to whoever reads it.
- A reuse is written to `var/log/security.log` and the debug output with the client and the user, never the token.
- Set `Issuer` on sites with several host names, so a client always sees the same issuer.

- Every consent form carries a one-time value bound to the session and to the request's parameters: an Authorize POST
  that did not come from the form shown to that person grants nothing. The page names where the person is sent (the
  host, or "an app on this device").
- `scope` is optional; the Exponential App sends none. The one-time value is computed from the parameters as the
  consent form posts them back, so a missing `scope` counts as empty and a missing `code_challenge_method` as the
  method it stands for. A different client, redirect URI, scope, state or challenge still gives a different value.
  (Until 18 December 2026 a request without `scope` showed the consent page again after every Authorize.)
- An authorization code is used once (removed before the tokens are issued) and lives `AuthCodeTTL` seconds (600).
- Refresh token reuse is decided on a duplicate key only; another database error is an error, not a revocation. A
  request that won a race with a reused token withdraws its new token when the loser revoked the sign-in meanwhile.

## Related pages

- [Authentication](authentication.md): which credential for which client, keys, scopes, sessions
- [OpenID Connect](openid-connect.md): ID tokens, userinfo, signing out, for applications that sign users in
- [PKCE and state for the OAuth server](../bc/6.0/oauth-pkce.md)
- [The oauth/authorize policy](../bc/6.0/oauth-authorize-policy.md)
- [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md)
- RFC 6749 (OAuth 2.0), RFC 7636 (PKCE), RFC 8252 (native apps), RFC 8414 (metadata), RFC 9700 (security BCP)
