---
title: Identity in the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: How the Multi-Kernel Bridge signs readers in to every kernel - the signed, short-lived and request-bound identity assertion and its claims, key rotation and replay protection, the companions of each bridge, OAuth 2.0 with PKCE and OpenID Connect against the Exponential kernel's own provider (kernel:add --identity=oauth or oidc), role maps and the user link table (sync-users), user modes and platform identity into another platform (accept_identity).
keywords: identity, single sign-on, SSO, signed assertion, JWS, HS256, exp-mkb-identity+jwt, X-Exp-Kernel-Identity, key rotation, replay, nonce, request binding, companion, OAuth 2.0, PKCE, S256, OpenID Connect, OIDC, discovery, JWKS, ID token, userinfo, end session, public client, role_map, ROLE_EXP_EDITOR, sync-users, link table, EXP_MKB_USERS, EXP_MKB_LINK_BY_LOGIN, EXP_MKB_APPLY_ROLES, accept_identity, firewall_context
type: guide
---
# Identity

[MKB guide](README.md) · Previous: [Exponential as a target](exponential-as-target.md) · Next: [Caching and purge](caching-and-purge.md)

The platform is where readers sign in. Every kernel behind it learns who the reader is from the platform, in one of three
ways, chosen per instance with `identity.mode` (`kernel:add --identity=...`):

| Mode | For | How |
|---|---|---|
| `assertion` (default) | Kernels with a bridge companion, and any application that can verify a JWS | The platform signs a short-lived assertion per proxied request |
| `oauth`, `oidc` | Applications with their own login stack, non-PHP applications | The application signs readers in against the Exponential kernel's OAuth 2.0 / OpenID Connect provider |
| `none` | Public applications | No identity is sent |

No session is ever shared between kernels: the platform's session and login cookies (`PHPSESSID`, `eZSESSID*`,
`IBX_SESSION_ID*`, `REMEMBERME`, `is_logged_in`) never go upstream.

## The signed assertion

For every proxied request the platform signs an assertion of the signed-in reader and sends it in the request header
`X-Exp-Kernel-Identity`. It is a compact JWS:

- header: `alg` `HS256`, `typ` `exp-mkb-identity+jwt`, `kid` (the current key's id);
- claims: `iss`, `aud` (the instance name), `sub` (the platform user id), `login`, `roles`, `sa` (the siteaccess),
  `lang`, `rid` (the correlation id), `iat`, `exp`, a random `nonce`, and `req`: the method, the path and a SHA-256 hash
  of the body, which bind the assertion to this one request.

Its lifetime is at most 30 seconds (`identity.ttl`, default 30). The verifier checks the key, the audience, the lifetime,
the request binding and the nonce (a replayed assertion is refused). Keys are a key ring, key id => base64 secret,
current key first, so a key can be rotated by adding the new one in front and removing the old one later:

```yaml
exponential_multi_kernel:
    instances:
        shop:
            identity:
                mode: assertion
                keys: '%env(json:EXP_MKB_KEYS_SHOP)%'     # never a literal
                ttl: 30
```

`kernel:add` writes the instance's signing keys to `var/multi-kernel/secrets/<name>-keys.json` (mode 0640) and names
the environment variable that points to them. A client cannot inject an assertion: every `X-Exp-*` request header is
stripped before the platform sets its own (see [Security](security.md#trusted-headers)).

### The companions

Each bridge ships a companion that runs inside the foreign application, verifies the assertion and signs the linked user
in for that one request: the WordPress must-use plugin, the Laravel middleware, the Drupal authentication module
`exp_mkb_companion`, the Joomla system plugin `plg_system_expmkb`, the Symfony event subscriber and the CodeIgniter
filter. Companion settings are environment variables or constants:

| Setting | Meaning |
|---|---|
| `EXP_MKB_INSTANCE` | The instance name, checked against the audience |
| `EXP_MKB_KEYS_FILE` / `EXP_MKB_KEYS` | The keys, as a file (preferred) or as JSON |
| `EXP_MKB_USERS` | `platform-master` (the default) or `two-way`: the companion signs the asserted, linked user in; `separate`: the application keeps its own users apart |
| `EXP_MKB_LINK_BY_LOGIN` | Link an existing account by login or e-mail |
| `EXP_MKB_APPLY_ROLES` | `0` stops the companion from applying the mapped roles |

A platform that is itself the target of another platform verifies the assertion with `accept_identity` (see
[Exponential as a target](exponential-as-target.md#signing-in-through-the-platform)).

## OpenID Connect and OAuth 2.0

The Exponential kernel is an OAuth 2.0 authorization server with PKCE and an OpenID Connect provider: discovery at
`/.well-known/openid-configuration`, the JWKS, RS256 ID tokens, userinfo, refresh with rotation and reuse detection,
revocation and end session. An application with its own login stack signs readers in there:

```bash
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app \
    --identity=oidc --oauth-issuer=https://www.example.com --oauth-redirect-uri=https://www.example.com/app/oauth/callback
```

`kernel:add` registers the instance in Exponential as a public PKCE client named `exp-mkb-<site>-<name>` (a second run
finds it again instead of creating another), and records `client_id`, `issuer`, `redirect_uris`, and for `oidc` also
`discovery` (`<issuer>/.well-known/openid-configuration`) and `scopes` (`openid profile email`). Without
`--oauth-issuer`, the issuer comes from the environment variable `EXP_MKB_OAUTH_ISSUER`; `--legacy-root` names the
Exponential root that registers the client when it is not `<project>/ezpublish_legacy`. `kernel:doctor` reports an
`oidc` instance whose issuer does not offer OpenID Connect.

Proven with client libraries in three languages: Python (authlib, with its OpenID Connect ID token check), PHP
(league/oauth2-client with firebase/php-jwt) and Ruby (oauth2 with jwt): login with PKCE S256 and a nonce, the ID token
checked against the JWKS (`iss`, `aud`, `exp`, `nonce`), userinfo and refresh. The kernel refuses a public client whose
redirect is plain `http` on a host other than a loopback address; use `https`.

## Role maps

By default the assertion carries the reader's platform roles. A role map translates them into the application's own
roles, and with a map only mapped roles are asserted:

```yaml
exponential_multi_kernel:
    instances:
        blog:
            identity:
                mode: assertion
                keys: '%env(json:EXP_MKB_KEYS_BLOG)%'
                role_map:
                    ROLE_EXP_ADMINISTRATOR: administrator
                    ROLE_EXP_EDITOR: editor
```

Platform content roles are named `ROLE_EXP_<IDENTIFIER>`. The companions apply only the mapped roles to their own users
(WordPress roles, Shield groups, `ROLE_<NAME>` in a Symfony application ...).

`exponential:kernel:sync-users <instance>` writes the instance's link table, `var/multi-kernel/links/<instance>.json`:
every enabled platform user with the roles the map gives them. Only the user id, the login and the mapped roles leave
the platform; users the map gives no role are listed unlinked.

```bash
bin/console exponential:kernel:sync-users blog --dry-run
```

Related: [Security](security.md) · [Console commands](console-commands.md#exponentialkernelsync-users) ·
[OAuth PKCE in the kernel](../../bc/6.0/oauth-pkce.md)
