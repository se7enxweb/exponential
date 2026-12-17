# oauth/public-clients Specification (delta)

## ADDED Requirements

### Requirement: Public clients can be registered
An administrator SHALL be able to register a client without a secret in Setup > oAuth admin and with
`exp:oauth:client create --public`, optionally with a fixed client identifier.

#### Scenario: Console
- **WHEN** `./console exp:oauth:client create --name=App --public --client-id=exponential-app --redirect-uri=earth.exponential.app:/oauth/callback` runs
- **THEN** the client `exponential-app` exists without a secret and with that redirect URI, and the command exits 0

### Requirement: Several redirect URIs, loopback with any port
A client SHALL have up to 20 redirect URIs. A request's redirect URI SHALL match one of them as a whole string, except
an http address on 127.0.0.1 or [::1], which SHALL match with any port when scheme, host, path and query are equal.

#### Scenario: Desktop app
- **WHEN** a client registered `http://127.0.0.1/oauth/callback` asks with `http://127.0.0.1:53111/oauth/callback`
- **THEN** the request is accepted; `http://localhost:53111/oauth/callback` is refused with 400

### Requirement: Public clients use S256, no implicit grant, consent each time
A public client SHALL be refused `code_challenge_method=plain` and `response_type=token` while PKCE is required for
it, and the user SHALL confirm it on every sign-in unless `PublicClientConsent=remembered`.

#### Scenario: Implicit grant
- **WHEN** a public client asks `response_type=token`
- **THEN** the redirect carries `error=unsupported_response_type` and no token is issued

### Requirement: The code is redeemed with its own redirect URI
The token request SHALL repeat the redirect URI the code was issued for.

#### Scenario: Other port
- **WHEN** a code issued for `http://127.0.0.1:5000/cb` is redeemed with `http://127.0.0.1:5001/cb`
- **THEN** the answer is `invalid_grant` and the code is used up

### Requirement: Authorization server metadata
`/.well-known/oauth-authorization-server` and `/api/auth/v1/oauth/metadata` SHALL answer the RFC 8414 document without
authentication, built from the settings, unless `ServerMetadata=disabled` (404).

### Requirement: Refresh token reuse detection
For public clients (or all, by setting) a refresh token SHALL be usable once; presenting a rotated one again SHALL
revoke every token of that client and user and answer `invalid_grant`.

#### Scenario: Stolen refresh token
- **WHEN** a refresh token that was already rotated is presented
- **THEN** every token of that client and user is removed and the request is refused
