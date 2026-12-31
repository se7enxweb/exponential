# Exponential 6.0.x

![Exponential - Project Logo](https://github.com/user-attachments/assets/c2f9e973-0b4f-4e58-ac76-f0308775e3c1)

**Exponential is an open source content management system and PHP application platform: a CMS, a digital experience
platform and an e-commerce system in one installation.** It runs on Linux, macOS and Windows, on PHP 8.0 to 8.6, on
seven databases, and it ships its own application server, Exponential Velocity. It is free software under the GNU
GPL, version 2 or any later version.

![The Exponential administration: the content structure tree on the left, the Websites folder with its tabs and sub items in the middle, cache, bookmark and interface tools on the right](doc/eng-us/images/readme/admin-content-tree.webp)

New here? Read **[Introducing Exponential](doc/eng-us/INTRODUCING.md)** for the whole story (what it is, its history,
features, editions, architecture and community) and **[Getting Started](doc/eng-us/GETTING_STARTED.md)** for the
first hour: install, sign in, a tour of the administration, first content, upgrades and help.

## Before you install: Composer is required

Exponential 6.0.x needs [Composer](https://getcomposer.org/download/). Download Exponential, then run
`composer install` in the root directory of the installation. It installs the kernel's PHP libraries (the Exponential
Components) and the extensions listed in `composer.json`. Without it the software does not run.

## Try the demos

Public demonstration sites are rebuilt on a schedule from the newest sources on GitHub (branch `main`), on SQLite
and in demo mode. Sign in, edit and publish freely: every change is gone after the next rebuild, and the
administrator password cannot be changed there.

| Demo | Site | Administration | User / password |
|---|---|---|---|
| Exponential demo | [demo.exponential.earth](https://demo.exponential.earth/) | [edit.demo.exponential.earth](https://edit.demo.exponential.earth/) | `admin` / `publish` |
| Latest build of `main` | [latest.demo.exponential.earth](https://latest.demo.exponential.earth/) | [latest.demo.exponential.earth/admin](https://latest.demo.exponential.earth/admin) | `admin` / `publishing` |
| CJW starter site (two languages) | [site.cjw.demo.exponential.earth](https://site.cjw.demo.exponential.earth/) | [site.cjw.demo.exponential.earth/admin](https://site.cjw.demo.exponential.earth/admin) | `admin` / `publish` |
| 7x demo | [demo.se7enx.com](https://demo.se7enx.com/) | [edit.demo.se7enx.com](https://edit.demo.se7enx.com/) | `admin` / `publish` |

Do not enter real personal data on a demo. Running a demo of your own:
[Running a demo site](doc/eng-us/help/designers/distribution/demo-sites.md).

## Quick start

The shortest path needs only PHP and Composer (SQLite, no database server):

```bash
composer create-project se7enxweb/exponential exponential
cd exponential
php bin/php/console exp:install --apply --random-password --url=http://localhost:8087
php bin/php/console exp:velocity start --engine=php
```

Open `http://localhost:8087/site/` for the site and `http://localhost:8087/admin/user/login` for the administration.
The user is `admin`; the password is printed once and written to `var/log/initial-admin-password`. On Windows the
same commands run in PowerShell (`php bin\php\console ...`); see
[Exponential on Windows](doc/eng-us/help/exponential-on-windows.md).

Building websites? Get the kernel and every se7enxweb extension as Git clones with their history, so you can follow
development, keep your changes on a branch and contribute fixes back:

```bash
composer config --global 'preferred-install.se7enxweb/*' source
git clone https://github.com/se7enxweb/exponential.git
cd exponential
git switch -c my-site
composer install
```

[Develop with Git](doc/eng-us/help/develop-with-git.md) explains each step. Every install path (the setup wizard, the
kickstarter, `exp:install`, containers), the web server and the steps after installing are in
[Getting Started](doc/eng-us/GETTING_STARTED.md) and the full guide [doc/eng-us/INSTALL.md](doc/eng-us/INSTALL.md).

## Where it runs

| | |
|---|---|
| **PHP** | 8.0 to 8.6 supported, PHP 8.6 out of the box in every installation; 7.4 usable without support ([why 7.4](doc/eng-us/help/why-exponential-supports-php-7-4.md), [PHP 8.0 support](doc/eng-us/bc/6.0/php-8.0-support.md), [PHP 8.6 support](doc/eng-us/bc/6.0/php-8.6-support.md)) |
| **Operating systems** | Linux (the reference platform), macOS, Windows Server 2022 and 2025, Windows 10 and 11 ([Operating system support](doc/eng-us/help/os-support.md), [Exponential on Windows](doc/eng-us/help/exponential-on-windows.md)) |
| **Databases**, in order of preference | SQLite 3 (the default, no server), PostgreSQL 13 to 19, MongoDB, MariaDB, Oracle, MySQL, Microsoft SQL Server 2017 to 2025 and Azure SQL ([Database support](doc/eng-us/help/database-support.md), [Moving off an old database](doc/eng-us/help/moving-off-an-old-database.md)) |
| **Web servers** | Exponential Velocity (built in, recommended), Apache, nginx, LiteSpeed, Caddy, IIS and any server that rewrites URLs to `index.php` ([web server examples](doc/eng-us/INTRODUCING.md#web-servers)) |
| **Containers** | `ghcr.io/se7enxweb/exponential` for amd64 and arm64 ([Containers: Docker and Podman](doc/eng-us/help/hosting/models/containers-docker-and-podman.md)) |
| **Clusters** | `exp:cluster:enable` makes a site a DFS cluster on any supported database ([Clustering in Exponential 6.0](doc/eng-us/features/6.0/clustering-overview.md)) |

## Highlights of the 6.0.15 line

- **Exponential Velocity**, the application server, is part of Exponential: it keeps the application loaded between
  requests and serves HTTP and HTTPS itself ([Velocity is part of Exponential 6.0.15](doc/eng-us/help/velocity-is-part-of-exponential-6-0-15.md),
  [engines](doc/eng-us/bc/6.0/velocity-engines.md)).
- **Exponential Intelligence**, a writing assistant in the administration that writes drafts only, with hosted
  providers in the US or the EU or a model on your own server ([expai](doc/eng-us/features/6.0/extensions/expai.md)).
- **Exponential Layouts**, a visual page builder: layouts, zones and blocks, and rules that decide which pages get them
  ([guide](doc/eng-us/bc/6.0/LAYOUTS.md)).
- **The custom tag library**: 1,000 ready-made elements for rich text in four families (commerce, data, media, layout),
  from price tables and charts to audio players and callouts. Editors pick them from a searchable catalog with a
  preview, and administrators switch them on and off per site under Setup > Custom tags
  ([library](doc/eng-us/features/6.0/custom-tag-library.md), [every tag](doc/eng-us/customtags/README.md),
  [in the editor](doc/eng-us/features/6.0/custom-tag-editors.md), [your own tags](doc/eng-us/guides/custom-tags-developer.md),
  [online gallery](https://doc.exponential.earth/custom-tags)).
- **Class overrides from extensions**: an active extension replaces a kernel class, a Composer library class or
  another extension's class by carrying a class of the same name, with no `composer.json` change and no settings file;
  `./console exp:autoload:overrides check` reports every override
  ([guide](doc/eng-us/features/6.0/autoload-overrides.md)).
- **No fixed maximum number of content languages** in 6.0.15 (main branch): 62 of them can be the main language of
  content, every further one is a language for translations and is switched on once with `./console exp:language:extra`
  ([guide](doc/eng-us/guides/content-languages.md#13-more-than-62-languages)).
- **A tamper-evident audit trail**, the **content finder**, background **content jobs** and the **job queue**,
  **packages** end to end in a classic or JSON format, more than 360 locales with right-to-left support, Microsoft SQL
  Server and Azure SQL, and the LoveStack improvements rebuilt with credit to Mugo Web.

The full list is in [Introducing Exponential](doc/eng-us/INTRODUCING.md#what-is-exponential) and the
[6.0.15 changelog](doc/changelogs/6.0/6.0.15.md).

![Editing a folder in the Exponential administration: the edit form with name, short name and summary fields, Exponential Intelligence actions on each field, and the object information column on the left](doc/eng-us/images/readme/admin-folder-edit.webp)

## Documentation

- **[doc.exponential.earth](https://doc.exponential.earth/)**: the documentation portal, with the user manual, the
  technical manual, the extensions catalog and the [help center](https://doc.exponential.earth/exphelp/dashboard)
  online. Its most used pages are listed in [Introducing Exponential](doc/eng-us/INTRODUCING.md#where-to-start).
- **[The help center](doc/)** ships with every installation under `doc/` and in the administration interface.
- Start with [Introducing Exponential](doc/eng-us/INTRODUCING.md), [Getting Started](doc/eng-us/GETTING_STARTED.md),
  [Installing](doc/eng-us/INSTALL.md), [Configuring](doc/eng-us/CONFIGURING.md), [Updating](doc/eng-us/UPDATE.md),
  [Extending](doc/eng-us/EXTENDING.md), [Supported Extensions](doc/eng-us/SUPPORTED_EXTENSIONS.md),
  [Distributions](doc/eng-us/DISTRIBUTIONS.md) and [History](doc/eng-us/HISTORY.md).

The documentation is published under the [GNU Free Documentation License, version 1.3 or any later
version](https://doc.exponential.earth/documentation-license).

## Community and help

- **Issues**: the [Exponential Project Issue Tracker](https://issues.exponential.earth) for the kernel, and
  [exponential-community issues](https://github.com/se7enxweb/exponential-community/issues) for the community,
  ecosystem and websites.
- **Security**: report a [security issue](SECURITY.md) privately by e-mail to security@se7enx.com.
- **Talk**: the [forums](https://share.exponential.earth/forums), the
  [Telegram chat](https://t.me/exponentialcms), the [project website](https://exponential.earth) and
  [extension support](https://support.exponential.earth). Every channel is listed in
  [Exponential Community](doc/eng-us/COMMUNITY.md); paid and volunteer support in [Getting Support](doc/eng-us/SUPPORT.md).
- **Contribute**: read [CONTRIBUTING.md](CONTRIBUTING.md). Code contributions to the kernel are merged only after the
  author has signed the Exponential Foundation and 7x Contributor Licensing Agreement (version 1.1.0), which assigns
  the copyright of the contribution to them; see [Copyright assignment (CLA)](CONTRIBUTING.md#copyright-assignment-cla).
  Your own custom extensions are not affected.
- **Fund the project**: [sponsor.se7enx.com](https://sponsor.se7enx.com),
  [paypal.com/paypalme/7xweb](https://www.paypal.com/paypalme/7xweb) or
  [github.com/sponsors/se7enxweb](https://github.com/sponsors/se7enxweb).

## Who makes Exponential

[7x](https://se7enx.com) leads the development, support and hosting of Exponential and took over the project in 2023;
the nonprofit Exponential Foundation is its steward. Exponential is the continuation of the eZ Publish legacy kernel
(1999 to 2021). This project is not associated with the original eZ Publish software or its original developer, eZ
Systems, or with Ibexa. The Symfony based distributions (Exponential Platform Legacy, Nexus and DXP) are compared in
[Distributions of Exponential](doc/eng-us/DISTRIBUTIONS.md) and introduced in
[Introducing Exponential](doc/eng-us/INTRODUCING.md#what-is-exponential-platform).

## License and copyright

Exponential is licensed under the GNU General Public License, version 2 or (at your option) any later version. Note
that the eZ Publish based Non-Free 'Professional Licenses' are no longer available. The license is in [LICENSE](LICENSE) and at
[gnu.org](https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt). Using Exponential under the GPL is free of charge.

Exponential Copyright © 1998-2026 Exponential Foundation and 7x. Originally developed by eZ Systems AS as eZ Publish:
Copyright (C) 1999 - 2014 eZ Systems AS. See [COPYRIGHT.md](COPYRIGHT.md) and
[Copyright and copyleft](doc/eng-us/help/copyright-and-copyleft.md).

## Fork Exponential: your own copy, kept in sync

Want Exponential under your own GitHub or GitLab organization, to build on it, review every change before it reaches you,
or keep a long-term copy for your clients? Use **[fork-exponential](https://github.com/se7enxweb/fork-exponential)**.

Exponential is spread over many repositories: the kernel, its libraries, extensions, themes, clients, apps and
documentation. fork-exponential knows the official list (more than 200 public repositories, grouped and marked
when a working install needs them), so one command forks exactly the part you need and another keeps it current:

```bash
composer global require se7enxweb/fork-exponential   # or download the PHAR from its releases

fork-exponential fork   --required --target=my-org --dry-run   # see the plan first
fork-exponential fork   --required --target=my-org             # fork what a working install needs
fork-exponential status --required --target=my-org             # how far each fork is ahead or behind
fork-exponential sync   --required --target=my-org             # bring every fork up to date
```

It works across hosts in any direction: GitHub to GitHub, GitHub to GitLab, GitLab to GitLab and GitLab back to
GitHub, including a self-hosted GitLab, with Gitea and Forgejo as targets too. Re-syncing an existing pair never
overwrites history that has diverged unless you ask for it with `--force-with-lease`, and `--two-way` sends your own
commits back the other way.

That makes even very large upstream changes easy to follow from a distance: `status` shows at a glance which of
your forks are behind and by how much, and `sync` brings all of them forward in one run instead of one repository
at a time. Every command has a `--dry-run` and a `--json` mode for scripts and scheduled jobs, waits out API rate
limits on its own, and never forks anything you did not select.

**[Get fork-exponential](https://github.com/se7enxweb/fork-exponential)** and keep your Exponential in step with
the project.
