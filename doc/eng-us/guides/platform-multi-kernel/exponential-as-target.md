---
title: Exponential as a target of the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Exponential installations behind an Exponential Platform with the Multi-Kernel Bridge - Exponential 6 (legacy) sites and other platform lines (DXP, Nexus, Legacy from 2.5 to 6.x) as proxied targets of a newer platform, the legacy fallback that runs in-process, prefixed session cookies, the platform identity into a target with accept_identity, namespaced cache tags and one purge, and the exponential profile's conformance probes.
keywords: Exponential as target, legacy fallback, legacy bridge, Exponential 6, DXP 2.5, DXP 3.3, DXP 4.6, DXP 5.x, DXP 6.x, Nexus, proxy, prefix_cookies, eZSESSID, accept_identity, firewall_context, platform.yaml, exponential-platform-multi-kernel-profile-exponential, upgrade path, side by side
type: guide
---
# Exponential as a target

[MKB guide](README.md) · Previous: [Generic, Python, Ruby and Plone](generic-python-ruby-plone.md) · Next: [Identity](identity.md)

Exponential is the platform, and it can also be what the platform serves: an Exponential 6 site, or an Exponential
Platform installation of another line, can sit behind a newer platform. That lets a team move a site to a newer line
section by section, or keep an older installation running under the new site's address, sign-in and cache.

**Profile:** `se7enxweb/exponential-platform-multi-kernel-profile-exponential` ([GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-profile-exponential)). No bridge
package: `exponential:kernel:add exponential` uses the profile directly.

## Two different things

| | Legacy fallback | Exponential as a target |
|---|---|---|
| What | The Exponential 6 kernel of this installation, through the legacy bridge | Another Exponential or Exponential Platform installation |
| Mode | In-process on every line | Proxied on every line, over HTTP or FastCGI |
| Instance | `legacy`, on by default when the legacy bridge is installed (`fallback.legacy`) | Any name, added with `kernel:add exponential` |
| Routing | The last entry of the fallback chain | Path or host mounts, or a place in the fallback chain |

The legacy fallback appears in `exponential:kernel:route:list` as the fallback row. See the
[legacy bridge](../../features/6.0/legacy-bridge.md) for how the Exponential 6 kernel runs inside the platform.

## Add a target

```bash
bin/console exponential:kernel:add exponential --name=archive --mode=proxy \
    --upstream-url=http://127.0.0.1:8081 --host=archive.example.com --dry-run
```

Set `prefix_cookies: true` on the instance. Exponential's session cookie has the same name on both sides (`eZSESSID`),
and the proxy never sends the platform's own cookies upstream, so without a prefix nobody could stay signed in to the
target. With it, the visitor holds `<instance>_eZSESSID`, and the target receives its cookie unprefixed and alone.

```yaml
exponential_multi_kernel:
    instances:
        archive:
            kernel: exponential
            mode: proxy
            prefix_cookies: true
            public_base_url: 'https://archive.example.com'
            transport: { type: http, address: 'http://127.0.0.1:8081' }
```

A target behind the platform runs without its own internal HTTP cache; the platform's cache and purge cover it.

## Signing in through the platform

- **An Exponential 6 target** has its own login: the target's OAuth server or its login form. The redirects the target
  sends are rewritten to the public host.
- **A platform target** can accept the platform's identity: the host asserts the signed-in reader, the target verifies
  the assertion and signs that user in for the one request (`accept_identity`), then restores its session.

```yaml
# on the target platform
exponential_multi_kernel:
    accept_identity:
        audience: archive                         # the instance name the host gave this platform
        keys: '%env(json:EXP_MKB_ACCEPT_KEYS)%'   # the same keys as the host's identity.keys
```

`firewall_context` (default `ibexa`, the session key `_security_<context>`) tells both sides where the signed-in reader
lives in the session.

## Cache tags and purge

The target's cache tags (`X-Cache-Tags` or xkey) arrive at the host namespaced as `<instance>.<tag>`, and one purge
reaches every layer:

```bash
bin/console exponential:kernel:cache:purge archive --tag=l2 --tag=c1
```

## Conformance

`profile.yaml` describes Exponential (legacy) targets: the front page, the login form, the OAuth metadata, a missing
page. `platform.yaml` describes platform targets (DXP and Nexus):

```bash
bin/console exponential:kernel:conformance archive
bin/console exponential:kernel:conformance archive \
    --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-exponential/platform.yaml
```

Recorded pairs: a DXP 6.x host in front of a legacy-only Exponential 6.0.15 (conformance passed, sign-in through the
platform, prefixed cookies, a stopped target answered with the branded 502 while other routes kept serving), 6.x in
front of 2.5, 4.6 in front of 6.x and 5.x in front of 3.3, with the platform identity into a 2.5 target and a purge
round trip.

## Migrating from an older Exponential site

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add exponential --name=<name> --mode=proxy --upstream-url=<its address> --dry-run`, with `prefix_cookies: true`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source `exponential_site` (its REST API, down a subtree, keeping remote IDs) or `ezpkg` (an Exponential package).
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with an older Exponential site next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md) · [Caching and purge](caching-and-purge.md) · [Security](security.md#cookie-isolation)
