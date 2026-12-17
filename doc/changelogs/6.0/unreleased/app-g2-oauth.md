## 16 December 2026: OAuth for apps: public clients, several redirect URIs, discovery and refresh token rotation

### Added

- Added: Public OAuth clients for mobile, desktop and browser apps: a client type in Setup > oAuth admin and the
  console command `exp:oauth:client` (list, show, create, redirect-uris), no secret, PKCE with S256 only, a fixed
  client identifier such as `exponential-app` (doc/eng-us/headless/oauth-for-apps.md).
- Added: Several redirect URIs per client (`ezprest_clients.redirect_uris`), checked per RFC 8252: https, http on
  127.0.0.1 or [::1] matched with any port, private-use schemes in reverse domain order; never a fragment, user
  information or a scheme such as `javascript:`.
- Added: OAuth 2.0 Authorization Server Metadata (RFC 8414) at `/.well-known/oauth-authorization-server` and
  `/api/auth/v1/oauth/metadata` (`rest.ini [OAuthSettings] ServerMetadata`, `Issuer`, `AuthorizationEndpoint`).
- Added: Refresh token reuse detection (`RefreshTokenReuseDetection`, public clients by default): a refresh token is
  used once, also under concurrent requests; a rotated one presented again revokes the sign-in (`ezprest_token_rotated`).
- Added: Upgrade step `6.0.15-oauth-public-clients` for every engine, and the lines in the 6.0.0 to 6.0.15 update files.

### Updated

- Updated: A public client is confirmed by the user on every sign-in (`PublicClientConsent=always`), gets no implicit
  token while PKCE is required for it (`ImplicitGrant`), and a code is redeemed only with the redirect URI it was
  issued for (`ezprest_authcode.redirect_uri`).
- Updated: `If-None-Match` is in the default `rest.ini [CorsSettings] AllowedHeaders[]`.
- Updated: The consent form of oauth/authorize carries a one-time value bound to the session and the request, and
  names where the user is sent; an authorization code is used once (atomically) and lives `AuthCodeTTL` seconds (600,
  before TokenTTL); a confidential client's loopback redirect URI is still compared exactly.
- Added: Well-known URIs of the REST kernel (`rest.ini [WellKnownSettings] Map[]`): `/.well-known/<name>` that is no
  file on disk goes to `index_rest.php` and is routed to the REST route the map names (the OAuth metadata, and routes
  extensions add).

- Updated: The implicit grant (`response_type=token`) is off by default (`rest.ini [OAuthSettings] ImplicitGrant=disabled`),
  in new installations and after an upgrade: its token travels in the redirect address (RFC 9700, section 2.1.2). A
  site whose old clients still use it sets `ImplicitGrant=enabled`; a public client never gets it while PKCE is required.
- Fixed: The Vary header of a REST answer keeps `Origin`: the content API's own Vary replaced the one of the CORS
  handling, so a shared cache could serve one origin's answer to another.

- Updated: The issuer of the OAuth metadata is `Issuer` or else `site.ini [SiteSettings] SiteURL`, never the Host header
  of the request; a public client never gets the password grant, also when `PasswordGrantClients[]` lists it.

### Upgrade note

- A client that still asks `response_type=token` gets `error=unsupported_response_type` until the site sets
  `rest.ini [OAuthSettings] ImplicitGrant=enabled`. Move such clients to the authorization code with PKCE.

- Run `./console exp:upgrade` (step `6.0.15-oauth-public-clients`) together with the code: until
  `ezprest_clients.redirect_uris`, `ezprest_authcode.redirect_uri` and `ezprest_token_rotated` exist, the OAuth server
  and the oauthadmin pages fail for every client.
