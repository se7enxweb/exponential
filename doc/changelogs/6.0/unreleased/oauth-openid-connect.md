## 2026-12-20: The OAuth server is an OpenID Connect provider, and its token end point answers errors as JSON

### Added

- Added: OpenID Connect 1.0 on the kernel's OAuth 2 server, so another application signs users in with their Exponential account through a standard client library (doc/eng-us/headless/openid-connect.md). The scopes `openid`, `profile` and `email` are stored with the authorization code and the tokens; a grant with `openid` gets a signed ID token (RS256 by default, ES256 with `SigningAlgorithm`) with `iss`, `sub`, `aud`, `exp`, `iat`, `auth_time`, `nonce`, `at_hash` and the claims of its scopes. `sub` is stable and opaque: a hash of the user's content object remote ID.
- Added: Discovery at `/.well-known/openid-configuration` (and `/api/auth/v1/oauth/openid-configuration`); the RFC 8414 document names the same end points, `scopes_supported` and `client_secret_basic`.
- Added: The JWKS document at `/api/auth/v1/oauth/jwks`. The signing keys are made on first use and kept in the secret store (`oauth.oidc.signing_keys`); `./console exp:oauth:keys --rotate --apply` makes a new key and keeps the old one published for `KeyGracePeriod` (seven days), `KeyRotationDays` rotates automatically.
- Added: The userinfo end point at `/api/auth/v1/oauth/userinfo` (GET and POST, bearer token; 401 `invalid_token`, 403 `insufficient_scope` with `WWW-Authenticate: Bearer`).
- Added: RP-initiated logout at `oauth/logout`: an `id_token_hint` of the signed in user signs out at once, otherwise the user confirms; `post_logout_redirect_uri` must be one of the client's registered redirect URIs.
- Added: `nonce`, `prompt` (`none`, `login`, `consent`, `select_account`) and `max_age` at `oauth/authorize`. The session keeps the time of the sign-in for `auth_time`.
- Added: Token revocation (RFC 7009) at `/api/auth/v1/oauth/revoke`, and client authentication with an `Authorization: Basic` header (`client_secret_basic`) at the token end point.
- Added: The columns `ezprest_authcode.oidc_nonce`, `ezprest_authcode.oidc_auth_time` and `ezprest_token.oidc_auth_time` in every engine's schema, the 6.0.0 to 6.0.15 update files and the upgrade step `6.0.15-oauth-openid-connect`; rest.ini `[OpenIDConnectSettings]`.

### Fixed

- Fixed: The token end point answers every error as the JSON object of RFC 6749, section 5.2 (`{"error", "error_description"}`, `application/json`, `Cache-Control: no-store`; 401 with `WWW-Authenticate` for `invalid_client`), where it sent the text "invalid_grant: ..." as text/html that client libraries could not read. An unknown, expired or used authorization code or refresh token is `invalid_grant`. Successful token responses carry `token_type` and `Cache-Control: no-store`.
