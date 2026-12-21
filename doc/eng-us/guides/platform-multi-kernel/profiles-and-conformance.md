---
title: Profiles and conformance in the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: The versioned upstream profiles of the Multi-Kernel Bridge - what a profile describes (versions and their lifecycle, transport, identity, cookies, cache tags, conformance probes, the last weekly result), the eight profile packages, how kernel:add and kernel:doctor follow the lifecycle, the weekly upstream check, writing a profile, and exponential:kernel:conformance with the bridge's own rules and the recorded runs.
keywords: profile, profile package, exponential-mkb-profile, profile.yaml, profile.schema.json, schema 1, versions, lifecycle, supported, deprecated, removed, last_conformance, conformance, probes, missing_path, p95_ms, exponential:kernel:conformance, --profile-file, --samples, --report, bin/validate-profile, bin/check-upstream, weekly workflow, correlation id, hop-by-hop headers, cookie scope
type: guide
---
# Profiles and conformance

[MKB guide](README.md) · Previous: [Security](security.md) · Next: [Compatibility matrix](compatibility-matrix.md)

A profile describes an upstream, not the platform: which of its versions are supported, how it is reached, how it signs
readers in, and what a working installation of it answers. The bundle reads it when an instance is added, when the
doctor runs and when conformance is checked.

## The profile packages

| Package | Kernel | Has a bridge |
|---|---|---|
| [`exponential-platform-multi-kernel-profile-wordpress`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-wordpress) | WordPress 6 and 7 | yes |
| [`exponential-platform-multi-kernel-profile-laravel`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-laravel) | Laravel 11 to 13 | yes |
| [`exponential-platform-multi-kernel-profile-drupal`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-drupal) | Drupal 10 to 12 | yes |
| [`exponential-platform-multi-kernel-profile-joomla`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-joomla) | Joomla 5 and 6 | yes |
| [`exponential-platform-multi-kernel-profile-symfony-app`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-symfony-app) | Symfony apps 6.4 to 8 | yes |
| [`exponential-platform-multi-kernel-profile-codeigniter`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-codeigniter) | CodeIgniter 4 | yes |
| [`exponential-platform-multi-kernel-profile-exponential`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential) | Exponential and Exponential Platform targets | no |
| [`exponential-platform-multi-kernel-profile-generic`](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic) | Any HTTP application; reference profiles for WSGI, ASGI, Rack and Plone | no |

All are below `se7enxweb/` on Packagist, released as 1.0.0.0 (`~1.0.0.0`), with one branch, `1.x`, for every platform line. The package type
is `exponential-mkb-profile`; the bundle finds installed profiles through Composer's `installed.json`. Each bridge
requires its profile, so you rarely require one by hand.

## What a profile says

```yaml
schema: 1
name: wordpress
kernel: wordpress
description: WordPress 6.x and 7.x
upstream:
  package: johnpbloch/wordpress-core
versions:
  '7': supported
  '6': supported
  '5': removed
transport:
  type: fastcgi
  script: index.php
  php: '7.4'                 # the PHP floor of its pool
identity: assertion
cookies: path
cache_tag_header: auto
conformance:
  probes:
  - name: front page
    path: /
    expect: { status: [200], body_contains: '<html' }
  missing_path: /__mkb_conformance_missing__/
  p95_ms: 1000
last_conformance:
  result: pass               # written by the weekly run
```

- **versions** and their lifecycle: `supported`, `deprecated` or `removed`. `kernel:add` refuses a version the installed
  profile marks removed or does not list, and warns about a deprecated one; `kernel:doctor` does the same for existing
  instances.
- **transport**: FastCGI front controllers or HTTP, and the PHP floor for the pool.
- **conformance**: the probes, an optional `missing_path` that must stay a 404, and a p95 budget in milliseconds.
- **last_conformance**: the latest weekly result, which `kernel:doctor` reports.

The schema is `profile.schema.json`, schema 1; new optional keys do not change the schema version, so a profile written
for schema 1 keeps validating.

## Weekly upstream checks

Every profile repository runs `bin/validate-profile` (the profile against the schema) in its CI and a weekly workflow
every Monday that runs `bin/check-upstream`: when a new upstream major is not in the version matrix yet, it opens an
issue (one, not one per week). The bundle's own live conformance workflow runs the probes against real upstreams.

## exponential:kernel:conformance

```bash
bin/console exponential:kernel:conformance shop
bin/console exponential:kernel:conformance portal --samples=50 --report=var/multi-kernel/conformance-portal.json
bin/console exponential:kernel:conformance app --profile-file=path/to/profile.yaml
```

The command runs the profile's probes through the platform's own proxy path, the same path visitors take, and adds the
bridge's rules to every probe:

- the request carries a correlation id;
- no hop-by-hop headers come back;
- cookies are scoped to the instance's public path;
- no redirect points at an internal address;
- a missing page stays a 404;
- the p95 latency of `--samples` requests (default 20) stays within the profile's budget.

Profiles may add a CSRF probe (Joomla does): the form's token accepted, its absence refused. The public base URL is
taken from the running kernel, so `%env()%` values in `public_base_url` work.

## Recorded runs

| Kernel | Upstream | Checks |
|---|---|---|
| WordPress | WordPress 6.9 and 7 | pass |
| Joomla | Joomla 6.2.2, three front controllers | 13 pass, CSRF probe pass |
| Drupal | Drupal 11.5 and 12 | pass |
| Laravel | Laravel 13, pool installed with `--apply-system` | pass |
| Symfony app | Symfony 8 skeleton, proxied | 7 pass |
| CodeIgniter | CodeIgniter 4.7 appstarter, proxied | 7 pass |
| Exponential | Exponential 6.0.15 and platform pairs 6.x to 2.5, 4.6 to 6.x | pass |
| Plone, WSGI, ASGI, Rack | Plone 6.1, fixture applications | 14 of 14, 12 each |

The reports are JSON files in the bundle's `docs/e2e/`.

Related: [Console commands](console-commands.md#exponentialkernelconformance) · [Generic, Python, Ruby and Plone](generic-python-ruby-plone.md)
