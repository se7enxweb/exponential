# Tasks

- [x] Redirect URI rules and matching (RFC 8252), several per client, loopback with any port
- [x] Public clients in the admin form and `exp:oauth:client`; fixed client identifiers
- [x] S256 only, no implicit grant, consent on every sign-in, code bound to its redirect URI
- [x] RFC 8414 metadata at `/.well-known/oauth-authorization-server` and `/api/auth/v1/oauth/metadata`
- [x] Refresh token reuse detection, single use under concurrency
- [x] Schema: `share/db_schema.dba`, the kernel schemas of every engine, the 6.0.15 update files, upgrade step
- [x] Tests: `expOAuthPublicClientRulesTest`, `expOAuthPublicClientStorageTest`, the authorize harness, PKCE tests
- [x] Guides EN and DE: `doc/eng-us/headless/oauth-for-apps.md`, `doc/ger-de/headless/oauth-fuer-apps.md`
- [x] Every administration catalogue translates the new texts
- [ ] Verified on alpha after the upgrade: an app signs in with PKCE from a loopback port and a custom scheme
