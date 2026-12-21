---
title: Multi-Kernel Bridge compatibility matrix
audience: developer, admin, hosting
summary: Which kernel runs in-process and which is proxied on each Exponential Platform line (DXP 2.5, 3.3, 4.6, 5.x, 6.x) with the Multi-Kernel Bridge - the lines with their Synergy and PHP versions, every supported kernel version with the Symfony and PHP it needs and its gate, the full mode table, the gates on by default, the database engines per kernel and the rules that move an instance to proxy mode.
keywords: compatibility matrix, mode selection, in-process, proxy, platform line, Synergy, Symfony, PHP version, gate, laravel-shared-deps, symfony-app-bundles, drupal-session, drupal-session-12, PASSED_GATES, CompatibilityMatrix, WordPress, Laravel, Drupal, Joomla, Symfony app, CodeIgniter, Exponential, generic, Plone, WSGI, ASGI, Rack, database engines, collision scanner, second instance
type: guide
---
# Compatibility matrix

[MKB guide](README.md) · Previous: [Profiles and conformance](profiles-and-conformance.md) · Next: [Troubleshooting](troubleshooting.md)

The compatibility checker decides each instance's mode when it is added, and again when the doctor runs, from the
platform line, the kernel and its version, the database and the PHP version. The source is
`Compatibility\CompatibilityMatrix` in the bundle; this page shows what it decides.

## The platform lines

| Line | Symfony (7x Synergy) | PHP |
|---|---|---|
| DXP 2.5 | 3.4 | 7.4+ |
| DXP 3.3 | 5.4 | 8.0+ |
| DXP 4.6 | 5.4 | 7.4+ (to 8.5) |
| DXP 5.x | 7.4 | 8.3+ |
| DXP 6.x | 8.2 | 8.4+ |

## The mode per line

**IP** = in-process, **P** = proxied. The table holds for a MySQL or MariaDB platform, the line's PHP and the first
instance of a kernel.

| Kernel and version | Needs | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|---|
| Exponential legacy (fallback) | the legacy bridge | IP | IP | IP | IP | IP |
| WordPress 6 | PHP 7.2+, no Symfony | IP | IP | IP | IP | IP |
| WordPress 7 | PHP 7.4+, no Symfony | IP | IP | IP | IP | IP |
| Laravel 11 | Symfony 7.0+, PHP 8.2, gate `laravel-shared-deps` | P | P | P | IP | P |
| Laravel 12 | Symfony 7.2+, PHP 8.2, gate `laravel-shared-deps` | P | P | P | IP | P |
| Laravel 13 | Symfony 7.4+ or 8.0+, PHP 8.3, gate `laravel-shared-deps` | P | P | P | IP | IP |
| Drupal 10 | Symfony 6.4 | P | P | P | P | P |
| Drupal 11 | Symfony 7.0+, PHP 8.3, gate `drupal-session` | P | P | P | IP | P |
| Drupal 12 | Symfony 8.2+, PHP 8.5, gate `drupal-session-12` | P | P | P | P | P |
| Symfony app 6.4 | Symfony 6.4, gate `symfony-app-bundles` | P | P | P | P | P |
| Symfony app 7 | Symfony 7.4, PHP 8.2, gate `symfony-app-bundles` | P | P | P | IP | P |
| Symfony app 8 | Symfony 8.0+, PHP 8.4, gate `symfony-app-bundles` | P | P | P | P | IP |
| Joomla 5, 6 | proxy only | P | P | P | P | P |
| CodeIgniter 4 | PHP 8.1, worker mode (4.7+) | P | P | P | IP | IP |
| Exponential (as a target) | proxy only | P | P | P | P | P |
| Generic, Plone, WSGI, ASGI, Rack | proxy only | P | P | P | P | P |

A kernel's Symfony must have the line's Synergy major, at the line's minor or below it.

## Gates

Some in-process cells need a proof of their own before they are switched on, a gate. The gates that passed are on by
default on their line:

| Line | On by default |
|---|---|
| 5.x | `laravel-shared-deps` (Laravel 11 to 13), `symfony-app-bundles` (Symfony 7 apps), `drupal-session` (Drupal 11, inside the session switch) |
| 6.x | `laravel-shared-deps` (Laravel 13), `symfony-app-bundles` (Symfony 8 apps) |

`drupal-session-12` (Drupal 12 on 6.x) is not proven yet, so Drupal 12 is proxied. A site can switch a gate off, or on:

```yaml
exponential_multi_kernel:
    gates:
        laravel-shared-deps: false
```

`--mode=in-process` before a gate is proven is accepted and recorded as forced; where the matrix says proxy for any
other reason, in-process is refused.

## What else moves an instance to proxy mode

The checker goes through these rules in order; the first that applies wins, and its reason is stored with the instance
(`mode_reason`) and shown by `kernel:list` and the doctor:

1. the kernel is proxy-only (Joomla, Drupal 10, Exponential, generic, Plone, WSGI, ASGI, Rack), or proxied on this line
   (CodeIgniter on 2.5, 3.3 and 4.6);
2. a kernel of the same kind is already loaded in-process: a second copy cannot share the process;
3. the kernel does not support the platform's database: it gets its own database in proxy mode;
4. the line's Synergy is not the Symfony the kernel needs;
5. the site's PHP is older than the kernel needs: the pool runs its own PHP;
6. the collision scanner found global functions, classes or constants that clash with an in-process instance: the newer
   instance moves to proxy;
7. the kernel's gate is not passed.

`--mode=proxy` always works.

## Database engines

| Kernel | Engines it supports in-process |
|---|---|
| WordPress | MySQL, MariaDB |
| Laravel | MySQL, MariaDB, PostgreSQL, SQLite |
| Drupal | MySQL, MariaDB, PostgreSQL, SQLite |
| Joomla | MySQL, MariaDB, PostgreSQL |
| CodeIgniter | MySQL, MariaDB, PostgreSQL, SQLite, Oracle |

## Supported versions

WordPress 6 and 7, Laravel 11 to 13, Drupal 10 to 12, Symfony apps 6.4 to 8, Joomla 5 and 6, CodeIgniter 4, and proxied
Exponential, WSGI, ASGI, Rack and Plone targets. The bridges conflict with WordPress core 8.0 and later, Drupal core 13.0
and later and Laravel 14.0 and later until a profile lists them.

Related: [Installing](installing.md#move-to-the-next-platform-line) · [Profiles and conformance](profiles-and-conformance.md)
