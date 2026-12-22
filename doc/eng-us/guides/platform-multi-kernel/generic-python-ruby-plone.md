---
title: Any HTTP application, Python, Ruby and Plone behind the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Any PHP application, Python WSGI or ASGI application, Ruby Rack application or Plone site behind Exponential Platform through the Multi-Kernel Bridge's proxy path - always proxied, reached over FastCGI or HTTP, joined only by open standards (HTTP, RFC 7239, OAuth 2.0 and OpenID Connect, cookies, cache tags); the generic profile and its reference profiles for WSGI, ASGI, Rack and Plone, identity without a companion, and conformance.
keywords: generic, any HTTP application, Python, WSGI, PEP 3333, ASGI, Ruby, Rack, Plone, Zope, proxy only, HTTP transport, mTLS, exponential-platform-multi-kernel-profile-generic, standards/wsgi.yaml, standards/asgi.yaml, standards/rack.yaml, standards/plone.yaml, OpenID Connect, OAuth, JWS, HS256, X-Exp-Kernel-Identity, conformance
type: guide
---
# Generic, Python, Ruby and Plone

[MKB guide](README.md) · Previous: [CodeIgniter](codeigniter.md) · Next: [Exponential as a target](exponential-as-target.md)

**Profile:** `se7enxweb/exponential-platform-multi-kernel-profile-generic` ([GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-profile-generic)). There is no
bridge package: `exponential:kernel:add generic` (and `plone`, `wsgi`, `asgi`, `rack`) uses the profile directly.

## What it covers

| Kernel name | Upstream | Reference profile |
|---|---|---|
| `generic` | Any HTTP application, or any PHP application behind its own PHP-FPM pool | `profile.yaml` |
| `wsgi` | A Python WSGI application (PEP 3333) | `standards/wsgi.yaml` |
| `asgi` | A Python ASGI application (ASGI 3.0) | `standards/asgi.yaml` |
| `rack` | A Ruby Rack application (Rack 3) | `standards/rack.yaml` |
| `plone` | A Plone 6 site (WSGI, Zope), Classic UI | `standards/plone.yaml` |

All of them are **proxied on every platform line**: they always run in their own process. Nothing language-specific runs
in the platform; the application is joined only through standards: HTTP, the forwarded headers of RFC 7239, OAuth 2.0
and OpenID Connect, path-scoped cookies and cache tags.

## Add one

```bash
# any HTTP application on a loopback port, mounted at /app
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app --dry-run

# a PHP application in its own PHP-FPM pool
bin/console exponential:kernel:add generic --name=legacyapp --upstream-url=unix:///run/php-fpm/legacyapp.sock \
    --script-filename=/var/www/legacyapp/public/index.php --path=/old --dry-run

# a Plone site on its own host, signed in with OpenID Connect
bin/console exponential:kernel:add plone --name=plone --upstream-url=http://127.0.0.1:8080 \
    --host=plone.example.com --identity=oidc --oauth-issuer=https://www.example.com --dry-run
```

The HTTP transport keeps connections alive, handles chunked bodies, has connect and read timeouts
(`transport.connect_timeout_ms`, default 1000; `transport.read_timeout_ms`, default 15000) and takes mTLS options
(`transport.tls`: `cafile`, `local_cert`, `local_pk`, `peer_name`, as file paths, never key material). A circuit breaker
per target (`transport.breaker`, default `5/30/60`) stops calling an upstream that keeps failing; the visitor gets the
platform's branded error page with a correlation id.

## Identity without a companion

There is no companion to install in a Python or Ruby application. Two standard ways sign readers in:

- **OpenID Connect or OAuth 2.0 with PKCE** against the Exponential kernel's own provider (`--identity=oidc` or
  `--identity=oauth`). `kernel:add` registers the instance as a public client. Any OIDC client library works; the
  bridge's proof used Python's authlib and Ruby's oauth2 and jwt gems (ID tokens checked against the JWKS, userinfo,
  refresh, revocation, end session). See [Identity](identity.md#openid-connect-and-oauth-20).
- **The signed assertion** (`--identity=assertion`): a compact JWS (HS256) in a request header, valid for at most
  30 seconds and bound to the request. Any JWT library can verify it with the instance's key.

## Conformance

```bash
bin/console exponential:kernel:conformance app
bin/console exponential:kernel:conformance plone --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-generic/standards/plone.yaml
```

The reference profiles probe the front page, a redirect and a missing page on top of the bridge's rules (correlation id,
no hop-by-hop headers, cookies scoped to the public path, no internal redirects, a missing page stays a 404, a p95
budget). Recorded runs: WSGI, ASGI and Rack fixture applications passed 12 checks each, and a real Plone 6.1 site passed
14 of 14, with the anonymous redirect to Plone's login rewritten to the public host.

## Migrating from a generic, Python, Ruby or Plone site

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add generic --name=<name> --upstream-url=<its address> --dry-run` (`plone` for Plone): the site keeps running as it is.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source `rest_api` or `json` (its API), `sitemap` with `webpage` (its pages by its sitemap).
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with a generic, Python, Ruby or Plone site next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Profiles and conformance](profiles-and-conformance.md) · [Security](security.md)
