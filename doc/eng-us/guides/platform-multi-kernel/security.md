---
title: Security of the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: The security model of the Multi-Kernel Bridge - trusted forwarded headers in strip-set, append or RFC 7239 mode with trusted proxies, correlation ids, cookie isolation between kernels with path scoping and optional prefixes, secrets only as environment or secret store references, vendor isolation and the opt-in principle check, Composer's advisory block kept on with documented fork-evidence lists, failure containment with timeouts, circuit breakers and a branded error page, CSRF and bodies passed unchanged, and code installs only through Composer.
keywords: security, trusted headers, X-Forwarded-For, Forwarded, RFC 7239, strip-set, append, trusted_proxies, X-Request-Id, correlation id, cookie isolation, prefix_cookies, cookie path, secrets, environment variables, secret store, expSecrets, 0640, vendor isolation, principle check, opt-in, Composer advisories, fork evidence, fork-evidence.json, advisories:refresh, audit.ignore, circuit breaker, error page, CSRF, DISALLOW_FILE_MODS, mTLS
type: guide
---
# Security

[MKB guide](README.md) · Previous: [Caching and purge](caching-and-purge.md) · Next: [Profiles and conformance](profiles-and-conformance.md)

Putting a second application behind the platform must not open a way around it. The bridge's rules:

## Trusted headers

An upstream believes the forwarded headers it receives, so a client must never be able to set them. The bridge builds
them itself, in one of three modes (`forwarded.mode`):

| Mode | What reaches the upstream |
|---|---|
| `strip-set` (default) | Every client `X-Forwarded-*`, `Forwarded`, `X-Exp-*`, `X-Request-Id` and `X-Correlation-Id` header is dropped; then the canonical values are set from what the platform knows |
| `append` | Like strip-set, except that when the hop that reached the platform is a trusted proxy (`forwarded.trusted_proxies`), its `X-Forwarded-For` chain is kept and the client is appended |
| `rfc7239` | Strip, then one `Forwarded` header (RFC 7239) plus the `X-Exp-*` headers |

List your load balancer or CDN in `forwarded.trusted_proxies`, the same way the platform itself trusts them (see
[Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)). The identity headers (`X-Exp-Kernel-Identity`
and the other `X-Exp-*`) are always removed from the client's request, also for routes the web server answers by itself
(`routing: edge`), so an assertion can only come from the platform.

Every proxied request carries a correlation id (`X-Request-Id`): it is in the upstream's request, in the log line and on
the error page, so one id follows a request through every kernel.

## Cookie isolation

- The platform's session and login cookies (`PHPSESSID`, `eZSESSID*`, `IBX_SESSION_ID*`, `REMEMBERME`, `is_logged_in`)
  are never sent to an upstream. In-process kernels never see them either.
- An upstream's cookies are scoped to its public path, so the blog's cookies do not travel to the shop.
- With `prefix_cookies: true` an instance's cookies reach the visitor with the instance name as prefix and travel back
  unprefixed and alone; needed when an upstream uses the same cookie name as the platform (an Exponential target's
  `eZSESSID`).
- The conformance rules check cookie scoping on every proxied instance.

## Secrets

Secrets are references only: `%env(...)%` or the [secret store](../../features/6.0/secret-store.md), never literal values in the configuration. `kernel:add` prints the environment variables to
set and writes generated keys and salts as files under `var/multi-kernel/secrets/` with mode 0640, readable by the pool
user. An instance whose secret cannot be resolved fails alone: the configuration is resolved per instance, when that
instance is first used, so a broken secret never takes the platform down.

## Opt-in and vendor isolation

- **Opt-in only.** No platform package requires the bundle, a bridge or a foreign kernel; the doctor's principle check
  (`Doctor\PrincipleCheck`) fails if one does, and the same gate runs in the CI of the bundle and of every bridge.
- **Vendor isolation.** A proxied kernel has its own Composer project. The doctor checks that the platform's autoloader
  never points into it, and compares the library versions an in-process kernel bundles with the platform's.
- **Code only through Composer.** In-process WordPress runs with `DISALLOW_FILE_MODS` and the automatic updater off;
  `exponential:kernel:run` refuses code installs from the foreign command lines (wp-cli, the Joomla console ...). The
  generated web server rules for WordPress serve only its static files, never its PHP.

## Advisories and the fork-evidence list

Composer's advisory block stays on in every project. Where a project has to ignore an advisory, because 7x maintains a
fork that fixes it, the ignore is documented fork evidence: each entry names the advisory, the package and the 7x fork
release that fixes it ("Fixed in", "Resolved in", "Not affected and hardened in", "Not applicable to"
`se7enxweb/<package> <version>`).

- `exponential:kernel:doctor` compares the project's `config.policy.advisories.ignore-id` and `config.audit.ignore` with
  the documented list (`Resources/advisories/fork-evidence.json` in the bundle).
- `exponential:kernel:advisories:refresh --from=<composer.json file or https URL>` rebuilds that list into
  `config/exponential_multi_kernel/fork-evidence.json`, which the doctor then prefers. It takes only entries that name
  the fork release, refuses a source whose two lists differ, and never changes the project's `composer.json`.
- On 2.5 the branch's own `composer.json` carries the same documented list, copied unchanged from the Nexus projects and
  refreshed only from there.

## Containment

- **In-process:** a state guard restores the platform's superglobals, working directory, handlers, locale, timezone, ini
  values, session reference and output buffers after every call; every `Throwable` from the kernel is caught and turned
  into the branded error page; WordPress's `exit` and `wp_die()` are caught as well. Kernels that can end the PHP process
  with an engine fatal run proxied.
- **Proxied:** connect and read timeouts per target, a circuit breaker per target (`transport.breaker`, default `5/30/60`),
  and an empty answer after a fatal or `exit()` under PHP-FPM, all turned into the platform's branded error page with
  the correlation id. Other routes keep serving.
- **Bodies and CSRF:** request bodies and headers other than the trust headers pass unchanged, so CSRF tokens work.
  Response bodies are passed through unchanged; rewriting is opt-in per route (`rewrite_body: true`).
- **HTTP upstreams over the network:** use the mTLS options (`transport.tls`: `cafile`, `local_cert`, `local_pk`,
  `peer_name`, as file paths).

Related: [Identity](identity.md) · [Troubleshooting](troubleshooting.md) · [Security and audit](../security-and-audit.md)
