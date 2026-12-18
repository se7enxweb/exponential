# Getting Started

This page takes you from nothing to a working Exponential site you can edit: what you need, the ways to install, the
first sign-in, a short tour of the administration, your first content, where design and extensions come in, how to
upgrade and where to get help. Each section is short and points to the page with the full detail.

What Exponential is, where it comes from and how it is put together is in
[Introducing Exponential](INTRODUCING.md).

## Contents

1. [Requirements](#1-requirements)
2. [Choose an install path](#2-choose-an-install-path)
3. [Install on Linux or macOS](#3-install-on-linux-or-macos)
4. [Install on Windows](#4-install-on-windows)
5. [Install with containers](#5-install-with-containers)
6. [The setup wizard, the kickstarter and the console install](#6-the-setup-wizard-the-kickstarter-and-the-console-install)
7. [Serve the site](#7-serve-the-site)
8. [First sign-in](#8-first-sign-in)
9. [A tour of the administration](#9-a-tour-of-the-administration)
10. [Your first content](#10-your-first-content)
11. [Design and extensions](#11-design-and-extensions)
12. [After installing](#12-after-installing)
13. [Upgrades with xne](#13-upgrades-with-xne)
14. [Where to get help](#14-where-to-get-help)

## 1. Requirements

| You need | Details |
|---|---|
| **PHP 8.0 to 8.6** | PHP 7.4 is usable without support ([why](help/why-exponential-supports-php-7-4.md)). Use the newest PHP your system offers. `memory_limit` at least `64M`, `max_execution_time` at least 30 seconds, `date.timezone` set. |
| **PHP extensions** | `dom`, `libxml`, `mbstring`, `pcre`, `json`, `iconv`, `reflection`, `session`, `spl`, `simplexml`; for the setup wizard also `zlib`, `intl`, `xsl`, one database extension and `gd` or ImageMagick. `curl`, `openssl` and `pcntl` are recommended. |
| **Composer 2.x** | Installs the kernel's libraries (the [Exponential Components](features/6.0/expcomponents.md)) and the extensions listed in `composer.json`. Exponential does not run without `composer install`. |
| **A database** | Optional: SQLite 3 is the default and needs no server. PostgreSQL 13 to 19, MongoDB, MariaDB, Oracle, MySQL and Microsoft SQL Server are supported too ([Choosing a database](help/choosing-a-database.md), [Database support](help/database-support.md)). |
| **A web server** | Optional: Exponential Velocity is part of Exponential and serves HTTP and HTTPS itself. Apache, nginx, LiteSpeed, Caddy, IIS and others work as well. |

The full list, with every setup check by name, is in [Installing Exponential 6.0](INSTALL.md#2-requirements) and the
chapter [02-requirements](install/02-requirements.md). Which operating systems run Exponential:
[Operating system support](help/os-support.md).

## 2. Choose an install path

| You want to | Do this |
|---|---|
| Try Exponential in five minutes | The quick start in [section 3](#3-install-on-linux-or-macos) |
| Build websites and follow development | Git clones of the kernel and every extension ([Develop with Git](help/develop-with-git.md)) |
| Run on Windows Server or a Windows desktop | [Section 4](#4-install-on-windows) |
| Run in Docker or Podman | [Section 5](#5-install-with-containers) |
| Answer every question in a browser | The setup wizard ([section 6](#6-the-setup-wizard-the-kickstarter-and-the-console-install)) |
| Script repeatable or unattended installs | The kickstarter or `exp:install` ([section 6](#6-the-setup-wizard-the-kickstarter-and-the-console-install)) |
| Use a Symfony based distribution instead | [Distributions of Exponential](DISTRIBUTIONS.md) |

All three installers run the same setup steps and produce the same kind of installation: the kernel, the extensions of
`composer.json`, a site package with its content and design, and three siteaccesses, `site` for visitors, `admin`
for administrators and `editor` for editors.

## 3. Install on Linux or macOS

The quickest way, for a site you only run (release archives without history):

```bash
composer create-project se7enxweb/exponential exponential
cd exponential
php bin/php/console exp:install --apply --random-password --url=http://localhost:8087
php bin/php/console exp:velocity start --engine=php
```

The recommended way for anyone who builds websites: Git clones with their full history, so you can see what changed,
keep your own changes on a branch and send fixes back as pull requests.

```bash
composer config --global 'preferred-install.se7enxweb/*' source
git clone https://github.com/se7enxweb/exponential.git
cd exponential
git switch -c my-site
composer install
```

The first line is needed once per user account. Then install with one of the methods in
[section 6](#6-the-setup-wizard-the-kickstarter-and-the-console-install). Check the console with
`php bin/php/console --version`. Every way to get the code: [3. Get the code](INSTALL.md#3-get-the-code).

## 4. Install on Windows

Windows is a first-class platform: the official PHP for Windows behind IIS (with FastCGI, URL Rewrite and a ready
`web.config`), Apache, or Exponential Velocity with its portable worker pool, on Windows Server 2022 and 2025 and on
Windows 10 and 11. The commands are the same, in PowerShell or the command prompt, with backslashes:
`php bin\php\console exp:install --apply`. Read [Exponential on Windows](help/exponential-on-windows.md) for PHP, the
web servers, Microsoft SQL Server and the services.

## 5. Install with containers

Official images for amd64 and arm64 are published as `ghcr.io/se7enxweb/exponential` (PHP 8.0 to 8.6, 8.6 by
default). An image runs as `www-data`, listens on port 8080 and installs a site on its first start:

```bash
docker run -d --name exponential -p 8080:8080 \
  -v exp-var:/var/www/exponential/var \
  -v exp-override:/var/www/exponential/settings/override \
  -v exp-siteaccess:/var/www/exponential/settings/siteaccess \
  ghcr.io/se7enxweb/exponential:edge
docker exec exponential cat var/log/initial-admin-password    # the administrator's password
```

That is one container on SQLite, served by Apache with PHP-FPM; `-velocity` tags serve it with Velocity, and the
Compose files in `docker/` add MariaDB or PostgreSQL. Tags, variables, volumes and secrets:
[Containers: Docker and Podman](help/hosting/models/containers-docker-and-podman.md).

## 6. The setup wizard, the kickstarter and the console install

| | Setup wizard | Kickstarter | Console install |
|---|---|---|---|
| Started by | opening the site in a browser | `php bin/php/console exp:kickstarter run --apply --force` | `php bin/php/console exp:install --apply` |
| Answers come from | the forms, one page per step | `kickstart.ini` in the installation root | command-line options, each with a default |
| Best for | a first install, trying Exponential | repeatable, scripted or unattended installs | the fastest install; scripts and CI |
| Dry run | no | `run --dry-run` | `--dry-run`, `--print` |

- **The setup wizard** starts by itself while `settings/site.ini` has `[SiteAccessSettings] CheckValidity=true`: serve
  the installation, open its address, and answer the pages from the system check to the site administrator. Only the
  browser that started it gets through; other visitors see "The site is being set up". Page by page:
  [5. Install with the setup wizard](INSTALL.md#5-install-with-the-setup-wizard) and the chapter
  [05-setup-wizard](install/05-setup-wizard.md).
- **The kickstarter** runs the same steps without a browser and reads every answer from `kickstart.ini`
  (`exp:kickstarter ini` writes one; `kickstart.ini-dist` is the commented template). Read the warning about
  `DatabaseAction` before a run: [6. Install with the kickstarter](INSTALL.md#6-install-with-the-kickstarter),
  [06-kickstarter](install/06-kickstarter.md).
- **`exp:install`** builds the configuration from its options. With no options it installs the `sevenx_multisite`
  package on SQLite with the user `admin` and a generated password; `--db=pgsql`, `--db=mysql`, `--db=mongodb` or
  `--db=oracle` choose another database, and `--force` is needed to replace an existing installation:
  [7. Install with one console command](INSTALL.md#7-install-with-one-console-command),
  [07-console-install](install/07-console-install.md).

## 7. Serve the site

The document root is always the installation root. For trying Exponential, `exp:velocity start --engine=php` starts
PHP's own server, which is for development only. For a real site, use Exponential Velocity's `qbix` engine, the
recommended engine for every stage, or Apache or nginx with PHP-FPM:

```bash
php bin/php/console exp:velocity config set --apply ServerSettings Engine qbix
php bin/php/console exp:velocity start
```

Velocity serves HTTPS itself, with a certificate you give it, a self-signed one or one from Let's Encrypt. Web server
configurations, permissions and reverse proxies:
[8. Serve the site](INSTALL.md#8-serve-the-site-web-server-https-and-permissions), the
[web server examples](examples/web-servers/apache-virtual-host.md) and
[how Exponential is served](INTRODUCING.md#how-exponential-is-served).

## 8. First sign-in

Open the administration: with `exp:install`'s defaults that is `/admin/user/login` below the site address (the
installer prints the exact address). Sign in as `admin` with the password the installer printed or wrote to
`var/log/initial-admin-password`, which only the file's owner can read.

Then, at once:

1. Change the password (**Change password** in the user menu), and delete `var/log/initial-admin-password`.
2. Create personal accounts for the people who work on the site instead of sharing `admin`
   ([Setting up editor and admin accounts](help/setting-up-editor-and-admin-accounts.md)).

The sign-in form, two-step sign-in, lockout and a forgotten password: [Logging into the admin](help/logging-into-the-admin.md).
Which password each installer starts with: [The default administrator password](help/default-administrator-password.md).
A lost administrator password is reset as root with
`php bin/php/resetuserpassword.php --allow-root-user -u admin -g`.

## 9. A tour of the administration

![The administration showing the Websites folder: the content structure tree on the left, the item's tabs and sub items in the middle, and cache, bookmark, interface and user tools on the right](images/readme/admin-content-tree.webp)

The administration has three columns under one header.

- **The header** holds the tabs (**Dashboard**, **Content structure**, **Media**, **Users**, **Store** and more,
  depending on your role and the extensions), the search field, and buttons to open the site, switch between light and
  dark mode, open the help, see notifications, open the user menu and sign out.
- **The left column** is the content tree: every item of the site in its place. Below it are the **Trash** and the
  **Content finder**, which finds an item by its id, path or address.
- **The middle** shows the item you opened: its name, class and visibility, the buttons **Edit**, **Upload**,
  **Import/Export**, **Move**, **Copy** and **Remove**, its tabs (**View**, **Details**, **Translations**, **Locations**,
  **Relations**, **Audit** and more) and the table of its **Sub items**, where **Create new** adds content below it.
- **The right column** clears caches, keeps your bookmarks, and sets the interface language and the administration
  design for your account.

Both side columns can be hidden or resized. The whole tour, with the dashboard and an item's page in detail:
[A tour of the administration](help/admin-tour.md).

## 10. Your first content

1. In the content tree, open the folder where the new item belongs.
2. Under **Sub items**, press **Create new** and choose a class, for example **Folder** or **Article**.
3. Fill in the fields. Required fields carry a star.
4. Press **Send for publishing** to publish, **Store draft and exit** to keep working later, or **Discard draft** to
   leave without a trace.

![Editing a folder: the buttons Send for publishing, Store draft and exit and Discard draft at the top, the fields Name, Short name and Summary with their Exponential Intelligence actions, and the object information on the left](images/readme/admin-folder-edit.webp)

Editing an existing item works the same way: open it and press **Edit**. Every change is a new version, so an earlier
one can always be restored. More:
[Creating and editing content](help/editing-content.md),
[Publishing and versions](help/publishing-and-versions.md),
[Media and uploads](help/media-and-uploads.md),
[Searching](help/searching.md), and the editor's first hour in [Getting started](help/getting-started.md).
A guided first hour from the install to a first template change: [Getting started](guides/getting-started.md).

## 11. Design and extensions

- **Design.** A site's look comes from its design: templates, style sheets and images, chosen per siteaccess and
  overridden piece by piece. Find the template that wrote a page, override it and switch the admin design:
  [Templates and design](guides/templates-and-design.md). Template engines other than the built-in one:
  [Template engines](guides/template-engines.md).
- **Extensions.** Most functionality beyond the kernel comes in extensions installed with Composer. Which ones a new
  installation has and activates: [Extensions of a new installation](features/6.0/extensions-of-a-new-installation.md).
  Finding, installing and building one: [Extensions](guides/extensions.md) and [Extending Exponential 6.0](EXTENDING.md).
- **Optional parts.** The job queue `expqueue` and the writing assistant Exponential Intelligence (`expai`) come with
  every installation; how to switch them on is in [10. After installing](INSTALL.md#10-after-installing).
- **Settings.** Where settings live and which file wins: [Configuring Exponential 6.0](CONFIGURING.md).

## 12. After installing

- **Cronjobs** publish scheduled content, send notifications and clean up: `php runcronjobs.php --list` shows the parts
  to add to the site user's crontab, and Velocity's scheduler can run them instead.
- **Caches**: clear the smallest thing that fixes a problem, for example `php bin/php/ezcache.php --clear-tag=ini`
  after a settings change; with Velocity, `exp:velocity deploy` does every step in order.
- **The request shield** protects a new installation from its first request; check **Setup** > **Request shield** in
  the first days ([Request shield guide](guides/request-shield.md)).
- **Backups** of the database, `var/storage`, `settings/override` and `settings/siteaccess`.

The complete checklist: [10. After installing](INSTALL.md#10-after-installing). Running a site day to day:
[Operating a site](guides/operating-a-site.md).

## 13. Upgrades with xne

**xne** (Exponential Network) is the upgrade tool of Exponential. It looks at an installation, plans the upgrade, makes
a verified backup, brings files, libraries and database to the new release, checks the result, and rolls everything
back by itself when a step fails:

```bash
xne plan     --root=/var/www/example.com     # what would change; nothing is touched
xne upgrade  --root=/var/www/example.com     # verified backup, upgrade, health check, automatic rollback on failure
xne rollback --root=/var/www/example.com     # files and database back to the newest backup
```

xne is GPL-2.0-or-later, published on [github.com/se7enxweb/xne](https://github.com/se7enxweb/xne) and as the Composer
package `se7enxweb/xne`. It drives the kernel's own `exp:upgrade` for the database and settings steps.

- [Upgrading with xne](guides/upgrading-with-xne.md): installing xne, a first upgrade, channels, rollback and Windows.
- [Upgrading with the console](guides/upgrading-with-the-console.md): `exp:upgrade` when you put the new code in place
  yourself.
- [Upgrading](guides/upgrading.md): from 4.x, 5.x or an earlier 6.0.x; [Updating Exponential 6.0](UPDATE.md): the short
  procedure within 6.0.

Never run an installer over an existing site.

## 14. Where to get help

1. **This help.** It ships with every installation (the **?** button in the header) and is online at
   [doc.exponential.earth](https://doc.exponential.earth/exphelp/dashboard).
2. **When something goes wrong**: [When something goes wrong](help/when-something-goes-wrong.md) and the table in
   [12. Troubleshooting](INSTALL.md#12-troubleshooting). Errors are written to `var/log/error.log`.
3. **The community**: the [forums](https://share.exponential.earth/forums) and the
   [Telegram chat](https://t.me/exponentialcms); every channel is in [Exponential Community](COMMUNITY.md). The
   project sites and the regional portals for the Americas, Africa, Europe and Asia are introduced in
   [Exponential World](EXPONENTIAL_WORLD.md).
4. **Support**: volunteer and commercial support, and how to ask a question that gets answered, in
   [Getting Support](SUPPORT.md).
5. **Bugs and security**: the [issue tracker](https://issues.exponential.earth); security problems privately to
   security@se7enx.com ([security policy](../../SECURITY.md)).

## Related pages

- [Introducing Exponential](INTRODUCING.md)
- [Installing Exponential 6.0](INSTALL.md) and the [installation book](install/README.md)
- [Help for editors and users](help/README.md)
- [The learning path of the guides](guides/README.md)
- [Glossary](glossary.md)
- [Exponential World](EXPONENTIAL_WORLD.md): the websites of the Exponential network
