# Proposal

API gap G2 of the Exponential App specification (se7enxweb/exponential-app, docs/spec.md, section 18): OAuth for
public and native applications. Approved by the owner on 2026-12-16 for Exponential 6.0.15.

## Why

The OAuth server of the REST layer supports PKCE and treats a client stored without a secret as public, but an app
cannot be registered as one and cannot find the end points:

- Setup > oAuth admin creates only confidential clients (a random secret is always made); there is no console way to
  register a client.
- A client has one "Endpoint URI", compared by exact string (`ezpRestClient::isEndPointValid()`). A native app needs
  several: a private-use scheme on phones, a loopback address on the desktop (`http://127.0.0.1:<port>`, a port the
  system gives it at the time of the request, RFC 8252 section 7.3) and an https page for the web build.
- There is no `/.well-known/oauth-authorization-server` (RFC 8414); every app has to be configured by hand.
- Refresh tokens rotate, but a stolen refresh token used after the app refreshed is not noticed, and two concurrent
  refreshes with one token both succeed.
- A public client may use `plain` PKCE (when `AllowPlainPkce` is on) and the implicit grant, which bypasses PKCE; it
  is authorized silently after the first time, so an app impersonating it on a device gets a code without the user
  seeing the request (RFC 8252 section 8.6). The token request does not have to repeat the redirect URI of the code.

## What changes

- Public clients: client type at creation (admin form and `exp:oauth:client create --public`), no secret, PKCE with
  S256 only, no implicit grant while PKCE is required, consent on every sign-in (`PublicClientConsent=always`).
- Redirect URIs: `ezprest_clients.redirect_uris` (one per line, up to 20; `endpoint_uri` keeps the first), validated
  per RFC 8252 (https; http only on 127.0.0.1 or [::1] for a public client; private-use schemes in reverse domain
  order; never a fragment, user information or a dangerous scheme), matched exactly except loopback addresses,
  which match with any port. A code stores its redirect URI (`ezprest_authcode.redirect_uri`) and is redeemed only
  with the same one.
- Discovery: RFC 8414 metadata at `/.well-known/oauth-authorization-server` and `/api/auth/v1/oauth/metadata`, built
  from the settings (`ServerMetadata`, `Issuer`, `AuthorizationEndpoint`).
- Refresh token reuse detection: the hash of every rotated refresh token is kept in `ezprest_token_rotated` until it
  would have expired; its primary key makes a refresh token single use; reuse revokes every token of that client and
  user (`RefreshTokenReuseDetection=public|all|disabled`).
- CORS: `If-None-Match` in the default `AllowedHeaders[]` (G12); the existing `[CorsSettings]` cover the content
  API, GraphQL, the token end point and the metadata.
- Schema change on every engine through the kernel schema and the upgrade step `6.0.15-oauth-public-clients`;
  the 6.0.0 to 6.0.15 update files of MySQL, PostgreSQL and SQLite.

## Not changed

- OAuth tokens keep acting with all rights of their user; scopes for tokens are out of scope (the metadata says so
  with `exp_token_scopes: false`).
- Confidential clients keep their behaviour, including plain http redirect URIs and the implicit grant.
