# OpenID Connect: signing users in to other applications

**What this is.** Exponential's OAuth 2 server is also an **OpenID Connect 1.0 provider**. Another application (a
WordPress, Laravel, Drupal or Joomla site, a single-page application, a mobile app) signs its users in with their
Exponential account through any standard OpenID Connect client library: it reads the discovery document, sends the
user to `oauth/authorize` with the scope `openid`, gets a signed **ID token** with its tokens, verifies it against the
published keys (**JWKS**), reads the user's name and e-mail address at the **userinfo** end point and signs the user
out again at the **end-session** end point.

**When to read it.** When you connect an application to an Exponential site as its sign-in ("Log in with ..."), and
when you run a site that such applications use.

**Since** Exponential 6.0.15. The database needs the step `6.0.15-oauth-openid-connect` (`./console exp:upgrade`), and
the signing keys need the secret store (Setup > Secrets, table `exp_secret`).

## Contents

1. [What is supported](#what-is-supported)
2. [Connecting an application](#connecting-an-application)
3. [Discovery](#discovery)
4. [Signing in](#signing-in)
5. [The ID token](#the-id-token)
6. [Userinfo](#userinfo)
7. [Signing out](#signing-out)
8. [Signing keys and rotation](#signing-keys-and-rotation)
9. [Errors](#errors)
10. [Settings](#settings)
11. [Security notes](#security-notes)
12. [Related pages](#related-pages)

## What is supported

| Part | Supported |
|---|---|
| Flow | authorization code (`response_type=code`), with PKCE (S256); required for public clients |
| Scopes | `openid`, `profile`, `email`; other scopes are left out of the grant |
| ID token | signed with RS256 (default) or ES256; `iss`, `sub`, `aud`, `exp`, `iat`, `auth_time`, `nonce`, `at_hash`, and the claims of the scopes |
| Subject | `public`: one stable, opaque `sub` per user (never the login, the e-mail address or an object ID) |
| Request parameters | `nonce`, `prompt` (`none`, `login`, `consent`, `select_account`), `max_age`, `state` |
| End points | discovery, JWKS, userinfo (GET and POST), end session (RP-initiated logout), token revocation (RFC 7009) |
| Client authentication | `client_secret_basic`, `client_secret_post`, `none` (public clients) |
| Not supported | implicit and hybrid flows, request objects, the `claims` parameter, pairwise subjects, front- and back-channel logout, dynamic client registration |

## Connecting an application

Register the application as an OAuth client, in Setup > oAuth admin or on the console:

```bash
# a server-side application (WordPress, Laravel ...): a confidential client with a secret
./console exp:oauth:client create --name="Community forum" \
    --redirect-uri=https://forum.example.com/openid-connect-authorize
# a single-page or mobile application: a public client, PKCE only
./console exp:oauth:client create --name="Example App" --public --client-id=example-app \
    --redirect-uri=com.example.app:/oauth/callback
```

Give the application three values: the **issuer** (`https://www.example.com`, the site's address), the **client ID**
and, for a confidential client, the **client secret**. A library that supports discovery needs nothing else.

The users who sign in need the policy `oauth/authorize` (see [the oauth/authorize policy](../bc/6.0/oauth-authorize-policy.md)).
Two-step sign-in applies as on every web sign-in: the user signs in on the site's own sign-in form, which asks for the
second step where the account needs it. The token end point itself never asks for one.

## Discovery

```
GET https://www.example.com/.well-known/openid-configuration
```

The same document is served at `/.well-known/oauth-authorization-server` (RFC 8414) and below the API prefix at
`/api/auth/v1/oauth/openid-configuration` for hosts that do not pass `/.well-known` to the site. Its OpenID Connect
part:

```json
{
  "issuer": "https://www.example.com",
  "authorization_endpoint": "https://www.example.com/oauth/authorize",
  "token_endpoint": "https://www.example.com/api/auth/v1/oauth/token",
  "userinfo_endpoint": "https://www.example.com/api/auth/v1/oauth/userinfo",
  "jwks_uri": "https://www.example.com/api/auth/v1/oauth/jwks",
  "end_session_endpoint": "https://www.example.com/oauth/logout",
  "revocation_endpoint": "https://www.example.com/api/auth/v1/oauth/revoke",
  "scopes_supported": ["openid", "profile", "email"],
  "response_types_supported": ["code"],
  "subject_types_supported": ["public"],
  "id_token_signing_alg_values_supported": ["RS256"],
  "token_endpoint_auth_methods_supported": ["client_secret_basic", "client_secret_post", "none"],
  "code_challenge_methods_supported": ["S256"],
  "prompt_values_supported": ["none", "login", "consent", "select_account"]
}
```

The issuer is `rest.ini [OAuthSettings] Issuer`, or else `site.ini [SiteSettings] SiteURL` with `https://`; never the
host of the request.

## Signing in

```
GET https://www.example.com/oauth/authorize?response_type=code&client_id=example-app
    &redirect_uri=com.example.app:/oauth/callback&scope=openid%20profile%20email
    &state=af0ifjsldkj&nonce=n-0S6_WzA2Mj
    &code_challenge=E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cQ&code_challenge_method=S256
```

- `nonce` (up to 255 characters) comes back in the ID token; the library checks it.
- `prompt=none`: no page is shown. A user who is not signed in gets `error=login_required`; a user who would have to
  confirm the application (a public client, or one not yet authorized) gets `error=consent_required`.
- `prompt=login` or `select_account`: the user signs in again, also when signed in already.
- `prompt=consent`: the confirmation page is shown, also for an application the user authorized before.
- `max_age=<seconds>`: a sign-in older than that is made again. The ID token then carries `auth_time`.

The application redeems the code at the token end point as with plain OAuth:

```
POST /api/auth/v1/oauth/token
grant_type=authorization_code&code=...&redirect_uri=...&client_id=example-app&code_verifier=...
```

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCIsImtpZCI6Ii4uLiJ9...."
}
```

A refresh (`grant_type=refresh_token`) keeps the scope and returns a new ID token with the same `sub` and `auth_time`
(without `nonce`). Every token response has `Cache-Control: no-store`.

## The ID token

| Claim | Value |
|---|---|
| `iss` | the issuer |
| `sub` | the user's subject: 64 hexadecimal characters derived from the user's content object remote ID; stable when the user is renamed or changes the e-mail address |
| `aud` | the client ID |
| `exp`, `iat` | expiry (`IdTokenTTL`, one hour by default) and issue time |
| `auth_time` | when the user signed in on the site, when known |
| `nonce` | the `nonce` of the authorization request |
| `at_hash` | the hash of the access token issued with it |
| `name`, `given_name`, `family_name`, `preferred_username`, `updated_at` | scope `profile`: the user's name, the attributes `first_name` and `last_name`, the login, the last change |
| `email`, `email_verified` | scope `email` |

The header names the key (`kid`) of the JWKS document that verifies the signature.

## Userinfo

```
GET /api/auth/v1/oauth/userinfo
Authorization: Bearer <access token>
```

returns the claims of the user as the token's scope releases them (`sub` always). POST with the token in the
`Authorization` header or as `access_token` in the form body works as well. A token issued without the scope `openid`
gets `403` with `error="insufficient_scope"`; a missing, unknown or expired token, or one of a disabled or locked
user, gets `401` with `WWW-Authenticate: Bearer ... error="invalid_token"`.

## Signing out

```
GET https://www.example.com/oauth/logout?id_token_hint=<ID token>
    &post_logout_redirect_uri=https://forum.example.com/&state=xyz
```

- With an `id_token_hint` of the signed in user (an expired ID token is fine) the user is signed out at once.
- Without one, or with one of another user, the user is asked to confirm; another site cannot sign users out with a
  link.
- `post_logout_redirect_uri` must be one of the client's registered redirect URIs, matched as `oauth/authorize`
  matches them; the client is named by the hint or by `client_id`. Any other address gets an error page and no
  redirect. `state` comes back unchanged.
- Without `post_logout_redirect_uri` the user sees a page that says so.

Signing out ends the session on the site. To end the application's tokens as well, the application revokes its refresh
token:

```
POST /api/auth/v1/oauth/revoke
token=<refresh or access token>&client_id=...(&client_secret=...)
```

The answer is `200` whether or not the token existed (RFC 7009); a token of another client is left alone.

## Signing keys and rotation

The first ID token (or the first request for the JWKS document) makes a signing key. The keys are kept, encrypted, in
the kernel's secret store (Setup > Secrets, name `oauth.oidc.signing_keys`); only their public halves are published.

```bash
./console exp:oauth:keys                         # the keys: kid, algorithm, made, retired
./console exp:oauth:keys --rotate --apply        # a new key; the old one stays published for KeyGracePeriod
./console exp:oauth:keys --purge --apply         # remove keys whose grace period is over
```

A rotated key stays in the JWKS document for `KeyGracePeriod` seconds (seven days by default), so ID tokens signed
before still verify and applications that cache the key set find the new key. `KeyRotationDays` rotates the key
automatically when the next ID token is signed after that many days.

In a cluster every node reads the same secret store; the secret store's own key (`EXP_SECRET_KEY` or its key file)
must be the same on every node.

## Errors

The token and revocation end points answer every error as the JSON object of RFC 6749, section 5.2, with
`Content-Type: application/json` and `Cache-Control: no-store`:

```json
{"error": "invalid_grant", "error_description": "Specified refresh-token has expired."}
```

The status is `400`, or `401` with `WWW-Authenticate` for `invalid_client`. A code or refresh token that is unknown,
expired, already used or issued to another client is `invalid_grant`.

## Settings

`rest.ini [OpenIDConnectSettings]`:

| Setting | Default | Meaning |
|---|---|---|
| `OpenIDConnect` | `enabled` | `disabled`: the scope `openid` is ignored; discovery, JWKS and userinfo answer 404 |
| `SigningAlgorithm` | `RS256` | `RS256` or `ES256` |
| `IdTokenTTL` | `3600` | lifetime of an ID token in seconds |
| `KeyGracePeriod` | `604800` | seconds a rotated key stays published |
| `KeyRotationDays` | `0` | rotate the key automatically after this many days; 0 = only with `exp:oauth:keys` |
| `EndSessionEndpoint` | empty | the end-session address in the discovery document; empty: `{issuer}/oauth/logout` |
| `GivenNameAttribute`, `FamilyNameAttribute` | `first_name`, `last_name` | the user class attributes of `given_name` and `family_name` |
| `EmailVerified` | `auto` | `email_verified`: `auto` is true when `site.ini [UserSettings] VerifyUserType=email`; `true`; `false` |

The settings of the OAuth server itself (`[OAuthSettings]`: `Issuer`, `AuthorizationEndpoint`, PKCE, token
lifetimes) apply as described in [OAuth for apps](oauth-for-apps.md#settings).

## Security notes

- ID tokens are signed with a key that never leaves the secret store; `none` and HMAC algorithms are never accepted,
  also not in an `id_token_hint`.
- The scope decides what the ID token and userinfo carry. It does not narrow what the access token may do in the REST
  API: that is the user's rights, as for every OAuth token. Give applications that only sign users in no more than
  that.
- `post_logout_redirect_uri` is checked against the registered redirect URIs, so the end-session end point is no open
  redirector.
- `sub` is the stable identifier to link accounts with; the e-mail address can change.

## Related pages

- [OAuth for apps](oauth-for-apps.md): clients, PKCE, redirect URIs, refresh token rotation, CORS
- [Authentication](authentication.md): which credential for which client
- [The secret store](../features/6.0/secret-store.md)
- OpenID Connect Core 1.0, Discovery 1.0, RP-Initiated Logout 1.0; RFC 7517 (JWK), RFC 7519 (JWT), RFC 7009 (revocation)
