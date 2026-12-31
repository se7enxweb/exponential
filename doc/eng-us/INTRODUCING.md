# Introducing Exponential
![Exponential - Powered by SQLite Logo](https://github.com/user-attachments/assets/b16a5e96-7483-4e83-b658-ac4fe92e84b8)
<img width="1200" height="693" alt="MongoDB-exp" src="https://github.com/user-attachments/assets/ef51c832-149e-4742-8b41-6f2c07ea6b6b" />
![Exponential - Project Logo](https://github.com/user-attachments/assets/c2f9e973-0b4f-4e58-ac76-f0308775e3c1)

This page introduces Exponential: what it is and where it comes from, what it does, the editions and distributions,
how it is put together, the products around it and the community behind it. It is the long form of the project's
README. For the first hour with an installation, read [Getting Started](GETTING_STARTED.md); for every detail of an
install, [Installing Exponential 6.0](INSTALL.md).

## Contents

1. [In short](#in-short)
2. [What is Exponential?](#what-is-exponential)
3. [History of the project](#history-of-the-project)
4. [Main Exponential features](#main-exponential-features)
5. [Exponential Intelligence (new!)](#exponential-intelligence-new)
6. [Exponential Layouts (Revolutionary)](#exponential-layouts-revolutionary)
7. [The ecosystem](#the-ecosystem)
8. [Architecture overview](#architecture-overview)
9. [How Exponential is served](#how-exponential-is-served)
10. [Requirements](#requirements)
11. [Platforms](#platforms)
12. [Databases](#databases)
13. [Installation](#installation)
14. [Editions and distributions](#editions-and-distributions)
15. [Exponential Documentation](#exponential-documentation)
16. [Community](#community)
17. [License](#license)
18. [Copyright](#copyright)

## In short

- **What it is.** An open source content management system and PHP application platform: a CMS, a digital
  experience platform and an e-commerce system in one installation, with a content model you define yourself.
- **Where it comes from.** Exponential continues the eZ Publish legacy kernel, whose code goes back to 1999. 7x took
  over the project in 2023, and the product has been called Exponential since August 2025.
- **Where it runs.** Linux, macOS and Windows; PHP 8.0 to 8.6 (7.4 usable without support); SQLite, PostgreSQL,
  MongoDB, MariaDB, Oracle, MySQL and Microsoft SQL Server; behind any web server, or on its own application server,
  Exponential Velocity.
- **What comes with it.** Exponential Intelligence (a writing assistant that writes drafts only), Exponential Layouts
  (a visual page builder), an audit trail, the content finder, content jobs, a job queue and the help center you are
  reading.
- **License.** Free software under the GNU General Public License, version 2 or any later version
  (GPL-2.0-or-later). Its documentation is under the GNU Free Documentation License 1.3 or later.

## What is Exponential?

### Recent improvements to Exponential
Exponential (the application of interest) is delivered to users worldwide by a web
server. It runs behind any of the usual ones, and since 6.0.15 it also ships one
of its own — **Exponential Velocity** — which is considerably faster. See
[How Exponential is served](#how-exponential-is-served) below.

**As of 6.0.15, the Velocity Internet / Web Application Server is part of Exponential.** The root `composer.json`
requires `se7enxweb/exponential-velocity` (`~0.0.4.57`); it is no longer a suggestion, so every installation has it,
on every PHP Velocity runs on (8.0 and later, the stock PHP of Red Hat Enterprise Linux 9 included; it comes through the metapackage `se7enxweb/exponential-php-floor`, which leaves it out on PHP 7.4). This marks a
turning point for the project: a cornerstone, a capstone, and a new level of application system integration, which
provides even greater features out of the box in the core product, by default. Exponential is a whole working unit,
not just a framework: a rapid application development (RAD) stack for Internet applications that is a CMS, a digital
experience platform and an e-commerce system in one installation. See
[Velocity is part of Exponential 6.0.15](help/velocity-is-part-of-exponential-6-0-15.md).

Exponential with a full complement of all popular and available php extensions installed like SQLite3 users no longer require a dedicated database server anymore with Exponential 6.

With PHP we require composer to install Exponential software and no other software required to run
the application. This is an incredible improvement to the kernel (core) of Exponential.

The 6.0.15 line also brings, among much else (the full list is in the
[6.0.15 changelog](../changelogs/6.0/6.0.15.md)):

- **[Exponential Intelligence](#exponential-intelligence-new)**, a writing assistant in the administration
  interface that writes drafts, never publishes on its own, and works with hosted providers in the US or the EU or
  with a model on your own server.
- **[Exponential Layouts](#exponential-layouts-revolutionary)**, a visual page builder: layouts, zones and blocks
  that editors arrange, and rules that decide which pages get them.
- **A tamper-evident audit trail** with a console, charts, alerts, streamed and background exports, and channels of
  extensions ([audit guide](bc/6.0/audit.md)).
- **The content finder** (Setup > Content finder): find the content behind an id, a remote id, a URL alias, a page
  address or a file path, and act on it within your rights ([feature](features/6.0/content-finder.md)).
- **Content jobs and a job queue**: large removes, copies, moves, package installs and audit exports run in the
  background ([content jobs](bc/6.0/content-jobs.md)); the job queue `expqueue` runs the queued work of
  extensions ([expqueue](features/6.0/extensions/expqueue.md)).
- **Packages end to end** on Setup > Packages: every upload validated, installs in the background or as drafts, a
  JSON package format next to the classic one ([packages guide](guides/packages.md),
  [JSON format](bc/6.0/package-json-format.md)).
- **More than 360 locales**, over 300 of them new: content in Bengali, Urdu, Persian, Vietnamese, Swahili, Romanian,
  Tibetan, Yiddish, Latin and nearly every other written language of the world, with their dates, numbers and
  currencies, for every inhabited country and territory; the administration in more than 150 languages, all of them
  complete (the current totals are at the top of [languages](languages.md)); right-to-left languages get
  `dir="rtl"` in content and in the administration ([right to left](features/6.0/right-to-left.md)).
- **No fixed maximum number of content languages** on the main branch (6.0.15): 62 of them can be the main language of
  content, every further one is a language for translations and is switched on once
  ([more than 62 languages](guides/content-languages.md#13-more-than-62-languages)).
- **Microsoft SQL Server and Azure SQL** on a driver of the kernel's own (`expSQLServerDB`), with installer entries
  and a DFS cluster backend, tested on SQL Server 2017, 2019, 2022 and 2025 and on Windows
  ([SQL Server driver](features/6.0/sqlserver-database-driver.md)).
- **Velocity on Windows**: a portable worker pool (Velocity 0.0.4.63 and later) runs persistent PHP workers where
  there is no `fork()`, tested on Windows Server 2022 and 2025 ([Exponential on Windows](help/exponential-on-windows.md)).
- **MariaDB, MySQL, PostgreSQL, SQLite, Oracle, MongoDB and SQL Server** on one kernel, PHP 8.0 to 8.6 (PHP 7.4 usable without support), and the bundled
  application server Exponential Velocity, part of Exponential as of 6.0.15 (required at `~0.0.4.57`, which runs on PHP 8.0 as well, answers HEAD over HTTP/2 with its
  headers only and drains its connections when it stops).

### What does Exponential provide for end users building websites?

Exponential is a professional PHP application framework with advanced CMS (content management system) functionality. As a CMS its most notable feature
is its fully customizable and extendable content model.
It is also suitable as a platform for general PHP development, allowing
you to develop professional Internet applications, fast.

Standard CMS functionality, like news publishing, e-commerce and forums is
built in and ready for you to use. Its stand-alone libraries can be
used for cross-platform, secure, database independent PHP projects.

Exponential is database, platform and browser independent. Because it is
browser based it can be used and updated from anywhere as long as you have
access to the Internet.

(Referred to as `legacy` in Exponential Platform 5.x and Ibexa OSS)

### Exponential today

Exponential is a modern content management system that runs where your organization already runs:

- **Linux, macOS and Windows.** Windows is a first-class platform: the official PHP for Windows with IIS, Apache or
  Exponential Velocity, on Windows Server 2022 and 2025 and on Windows 10 and 11
  ([Exponential on Windows](help/exponential-on-windows.md)).
- **Current PHP**: PHP 8.0 to 8.6 supported, PHP 7.4 usable without support
  ([why 7.4](help/why-exponential-supports-php-7-4.md)).
- **Seven databases on one kernel**: SQLite (no server at all), PostgreSQL 13 to 19, MongoDB, MariaDB, Oracle, MySQL,
  and **Microsoft SQL Server 2017 to 2025 and Azure SQL**, new in 6.0.15 ([Databases](#databases)).
- **Clustering in one command**: `exp:cluster:enable` turns a site into a DFS cluster whose file metadata lives on the
  site's own database, with a metadata backend for every supported engine
  ([Cluster mode](#cluster-mode-on-every-platform)).
- **Exponential Velocity**, the application server that ships with Exponential, on Linux, macOS and Windows
  ([How Exponential is served](#how-exponential-is-served)).

Stuck on an old database? [Moving off an old database](help/moving-off-an-old-database.md) shows why and
how to move a site to a current engine.

## History of the project

Exponential is the latest chapter of a code base that started in 1999:

| Year | What happened |
|---|---|
| 1999 - 2002 | eZ Systems started eZ publish in Norway; 1.0 appeared in 2000 and the 2.x line followed. |
| 2002 - 2007 | The rewrite that became eZ publish 3 began on 2 September 2002, the first commit of this repository; 3.0 brought the kernel, module and template architecture this code still has. |
| 2007 - 2014 | eZ Publish 4 brought PHP 5; from version 5 a Symfony stack ran next to the old kernel, which was called the legacy kernel from then on. The last releases by eZ Systems came in 2014. |
| 2015 - 2021 | eZ Platform replaced the legacy kernel at eZ Systems (renamed Ibexa in 2020); the legacy kernel lived on in further releases of `ezsystems/ezpublish-legacy` and in a fork by Netgen. |
| 2023 | se7enxweb, the GitHub organization of 7x, forked the legacy kernel and took over its development. |
| 2024 | 6.0.0 became stable on 1 January 2024, with an SQLite driver. |
| 2025 | PHP 8.4 and 8.5 support; the product was renamed Exponential in August 2025 (6.0.10). |
| 2026 | MongoDB, Velocity, the admin4 design, the help center, the Exponential Foundation as copyright holder, and the 6.0.15 line. |

The old product name appears on this page only as history. The full account, with its sources, is
[History of Exponential (1999 - 2026)](HISTORY.md); the branches are in [Branch history](branch-overview.md).

### Exponential Project Notice : 2025.08.12

"Please Note: This project is not associated with the original eZ Publish software or its original developer, eZ Systems or Ibexa".

### Exponential Project Status

**Exponential has made it beyond its end of life in 2021 and survived. Current releases are primarily aimed at easing the requirements to support current versions of the PHP language like PHP 8.2, 8.3, 8.4, 8.5, 8.6 and beyond php9**

### Who is 7x

[7x](https://se7enx.com) is the North American corporation driving The Continued General Use, Support, Development, Hosting, Design of Exponential Enterprise Open Source Content Management System in 2025.

7x has been in business supporting Exponential Website Customers and Projects for over 24 years. 7x took over leadership of the project and its development, support, adoption and community growth in 2023.

7x represents a serious company leading the open source community based effort to improve Exponential and its available community resources to help users continue to adopt and use the platform to deliver the very best in web applications websites and headless applications in the cloud.

Previously before 2022, 7x was called Brookins Consulting who was the outspoken leader in the active Exponential Community and its portals for the past 24 years.

## Main Exponential features

- User defined content classes and objects
- Version control
- Advanced multi-lingual support
- Built in search engine
- Separation of content and presentation layer
- Fine grained role based permissions system
- Content approval and scheduled publication
- Multi-site support
- Multimedia support with automatic image conversion and scaling
- RSS feeds
- ATOM feeds
- iTunes RSS feeds
- OPML feeds
- Contact forms
- Advanced e-Commerce Stores (Built in)
- Flexible workflow management system
- Full support for Unicode
- Extendable Template engine
- A headless CRUD REST API
- Database abstraction layer supporting, in order of preference, SQLite 3 (the default), PostgreSQL, MongoDB, MariaDB, Oracle and MySQL
- MVC architecture
- Support for the latest Image and Video File Formats (webp, webm, png, jpeg, etc)
- Support for highly available and scalable configurations (multi-server clusters)
- XML handling and parsing library
- SOAP communication library
- Localization and internationalization libraries
- Several other reusable libraries
- SDK (software development kit)
  and full documentation
- A writing assistant for editors, Exponential Intelligence, that writes drafts only (see below)
- A visual page builder, Exponential Layouts, with rules that map layouts to content (see below)
- A tamper-evident audit trail with a console, alerts, exports and extension channels
- A content finder that finds content by id, remote id, URL alias, page address or file path
- Background content jobs and a job queue for large operations and queued work
- Content packages in the classic or a JSON format, validated on upload, installed in the background or as drafts
- An Internet / web application server of its own, Exponential Velocity, part of Exponential as of 6.0.15 and installed with every copy, next to Apache, Nginx, FrankenPHP and the others
- plugin API with thousands of open-source extensions available, including:
    - content rating and commenting
    - landing page management
    - advanced search engine
    - wysiwyg rich-text editor
    - in-site content editing
    - content geolocation

## Exponential Intelligence (new!)

**Exponential Intelligence is a writing assistant built into the administration interface.** Editors ask in plain
language for new content or for changes ("write three short articles about our spring events under this folder",
"rewrite the intro of this article, shorter"). The assistant looks up what it needs (class definitions, the current
content, the content tree around it) and writes **drafts**, as the signed-in editor and with that editor's own
permissions.

It is the extension [`se7enxweb/expai`](https://github.com/se7enxweb/expai) (release
[0.0.1.0](https://github.com/se7enxweb/expai/releases/tag/v0.0.1.0)), required in `composer.json` since 6.0.15, so
every installation has it in `extension/expai`. **A new installation activates it by default**: the installer switches
it on for the administration siteaccesses and creates its tables. It sends nothing anywhere until you add a provider
key (see [How to enable it](#how-to-enable-it)).

### What it does for editors

- **The Intelligence tab** on a node's full view: a conversation per user and node that shows each lookup and each
  draft as a step, and lists the drafts it wrote with links to edit, view and discard them.
- **In the edit form**: "Fill the fields" from a brief, actions per field (Write, Rewrite, Shorten, Translate,
  Suggest), one-click presets (title, summary, meta description, keywords), an **Improve** menu on every text field,
  and alt text for images from a vision model. Values go into the form for review; the online editors keep working.
- **Vector**, a workspace of threads: scope, plan and write modes, a plan with a cost estimate for bulk work, staged
  review of every change per field before anything is written, parallel runs of an approved plan, checkpoints to go
  back to, live progress streamed to the browser, and **What changed** with revert for drafts written directly.
- **Chains and translation sync** through the job queue `expqueue`: write, review, revise and translate in steps
  with a human checkpoint; translations brought up to date after the source language changed.
- **A dashboard** with cost, tokens, requests, drafts and limits, and the label "Exponential Intelligence" on every
  version it wrote (My drafts, version views, edit forms, approval items).

### Providers: hosted, in the EU, or on your own server

- **Anthropic** (Claude), proven live.
- **Any OpenAI-compatible service** through one adapter: Melious.ai (EU region, open-weight models, prices in EUR
  converted with the ECB reference rates), Hugging Face, OpenRouter, Mistral and others.
- **Local open-weight models** through Ollama on the loopback address, started, stopped and pulled from the
  administration through a root-owned helper; the data never leaves the server.

Only models that passed a live tool-calling **probe** (or are trusted by configuration) may write drafts.

### Safety

- **Drafts only.** It never publishes on its own. "Send for approval" runs the normal publish operation as the
  editor, so an approval workflow holds the version for the approver.
- **Permissions.** Every lookup and every draft runs with the editor's own content permissions; the assistant's
  features are separate policies (`expai/write`, `expai/vector`, ...), held only by the Administrator role in a new
  installation.
- **Audit.** Every request, draft and state change is an event of the audit channel `ai` (actions and metadata,
  never a prompt, an answer or a key), shown with its own panel and links in the audit console.
- **Data policy.** Each provider states its region (`us`, `eu`, `local`) and retention; rules per section and content
  class decide which content may go where, and every request records where it went. **EI: Summary** is one printable
  page for a data protection officer.
- **Costs you can cap.** A usage log with the estimated cost of every request, limits per user, day, month, site and
  provider, and budgets for queued work.
- **One switch.** `[AISettings] Enabled` turns it off everywhere at once, or per siteaccess, and a veto hook can
  refuse a request with a reason.

### How to enable it

**On a new installation** it is already active for the administration siteaccesses (admin, editor and adminui), its
tables exist and the Administrator role holds all its policies. Two things are left to you:

1. Put the provider key into `settings/override/expai.ini.append.php` (`[AISettings] Enabled=true`, `ApiKey=...`),
   never into a committed file. Without a key it stays idle and sends nothing.
2. Add the cron parts `expqueue` and `expai` (`php runcronjobs.php -q -s <admin siteaccess> expqueue`, every minute;
   `... expai`, every five minutes), and give editors the policy `expai/write` (and `ezjscore/call`) if they should
   use it.

Then open a folder in the administration, choose the **Intelligence** tab and ask for something.

**Upgrading an earlier installation** (one installed before Exponential Intelligence was part of the installers):

1. Activate it for the admin siteaccess(es): `ActiveAccessExtensions[]=expai` in each admin siteaccess's
   `site.ini.append.php` (or `ActiveExtensions[]=expai` for all).
2. Put the provider key into `settings/override/expai.ini.append.php` (`[AISettings] Enabled=true`, `ApiKey=...`),
   never into a committed file.
3. Create its tables: `php extension/expai/bin/php/expaischema.php --install -s <admin siteaccess>`.
4. Give editors the policy `expai/write` (and `ezjscore/call`), regenerate the autoloads, clear the caches, and add
   the cron parts `expqueue` and `expai`.
5. Open a folder in the administration, choose the **Intelligence** tab and ask for something.

Requirements: PHP 8.0 or later with `curl`, `dom`, `json` and `mbstring`; ezjscore and ezformtoken; expqueue for
queued work. Read the [installation guide](https://github.com/se7enxweb/expai/blob/main/INSTALL.md), the
[usage guide](https://github.com/se7enxweb/expai/blob/main/USAGE.md) and the
[full documentation](https://github.com/se7enxweb/expai/blob/main/doc/index.md) (providers, data policy, Vector,
security, configuration). A summary is in [doc/eng-us/features/6.0/extensions/expai.md](features/6.0/extensions/expai.md).

## Exponential Layouts (Revolutionary)

**Exponential Layouts is a visual page builder for Exponential.** It brings the concept of the upstream layouts packages to the
Exponential kernel: a **layout** is a saved arrangement of **blocks** in **zones**, and a **rule** decides which
pages get it, so editors rearrange pages without touching templates.

### What it is

- **Layouts, zones and blocks**, stored as drafts and published versions, so unfinished work is never visible to
  visitors. Layout types (one to four columns, hero, sidebars, featured, mosaic and more) are defined in
  `explayouts.ini`.
- **Block definitions and handlers**: text, title, HTML, Markdown, image, button, card, list, grid, gallery, carousel,
  tabs, accordion, map, video and more, with the standard blocks of `explayouts_standard`; a new block type is a
  small handler class and a template in your own extension.
- **Collections and queries**: a block gets its content by hand or from a query (children, subtree, siblings,
  latest, relation lists, tags and pluggable query types), with hand-picked items pinned among dynamic ones.
- **Rules** that map layouts to content: targets (a node, a subtree, a path or path prefix) and conditions
  (siteaccess, content class, query parameter, time), evaluated by priority.
- **Shared layouts with linked zones**: build a header, footer or prefooter once in a shared layout and link the
  zone of every page layout to it; change it once and every page follows.
- **The editor** at `/explayouts_ui_api/app`, a single-page application over a JSON API, and the **Layouts** tab of
  the administration: dashboard, layout list, shared layouts, layout mappings (rules), import and transfer, the
  template editor and setup. A "Layouts" tab on a node's view shows the layouts and rules that apply to it.

### Why it matters

- Editors build and change pages without template work.
- Each part of a site gets its own layout by rule, per subtree, content class, siteaccess or campaign period.
- Header, footer and other repeated parts are defined once and reused through shared layouts.
- Layouts move between installations by export and import.

### How to enable it

The suite is required in `composer.json`, so every installation has it in `extension/`. The 7x multi-site installer
packages set it up for the sites they install that use it. Otherwise follow the
[installation checklist](bc/6.0/LAYOUTS.md#installation-checklist): activate the extensions, create the
`explayouts_*` tables from the extension's `sql/<engine>/schema.sql`, regenerate the autoloads, clear the caches,
then create a layout and a rule. The README and INSTALL of each extension give its own settings and steps.

The guide: [doc/eng-us/bc/6.0/LAYOUTS.md](bc/6.0/LAYOUTS.md). The repositories:
[explayouts](https://github.com/se7enxweb/explayouts) (persistence, resolver, rendering, block handlers),
[explayouts_core](https://github.com/se7enxweb/explayouts_core) (services),
[explayouts_standard](https://github.com/se7enxweb/explayouts_standard) (standard blocks),
[explayouts_ui](https://github.com/se7enxweb/explayouts_ui) (the Layouts tab),
[explayouts_ui_api](https://github.com/se7enxweb/explayouts_ui_api) (the editor and its JSON API),
[explayouts_api](https://github.com/se7enxweb/explayouts_api),
[explayouts_site_api](https://github.com/se7enxweb/explayouts_site_api),
[explayouts_content_browser](https://github.com/se7enxweb/explayouts_content_browser),
[explayouts_content_browser_core](https://github.com/se7enxweb/explayouts_content_browser_core),
[explayouts_content_browser_ui](https://github.com/se7enxweb/explayouts_content_browser_ui),
[explayouts_relation_list_query](https://github.com/se7enxweb/explayouts_relation_list_query) and
[explayouts_tags_query](https://github.com/se7enxweb/explayouts_tags_query). Their Composer packages are
`se7enxweb/explayouts`, `se7enxweb/explayouts-core`, `se7enxweb/explayouts-ui` and so on.

## The ecosystem

Exponential is the kernel of a family of products and packages. Each one below is documented in this help:

| Product | What it is | Read more |
|---|---|---|
| **Exponential Velocity** | The application server of Exponential, part of it since 6.0.15 (`se7enxweb/exponential-velocity`). It keeps the application loaded between requests and serves HTTP and HTTPS itself; its engines are Qbix, FrankenPHP and PHP's built-in server. | [How Exponential is served](#how-exponential-is-served), [Velocity engines](bc/6.0/velocity-engines.md) |
| **Exponential Layouts** | The visual page builder: layouts, zones, blocks and rules, in the `explayouts` extensions. | [Exponential Layouts](#exponential-layouts-revolutionary), [guide](bc/6.0/LAYOUTS.md) |
| **Exponential Intelligence** | The writing assistant of the administration, the extension `se7enxweb/expai`. It writes drafts and never publishes on its own. | [Exponential Intelligence](#exponential-intelligence-new), [expai](features/6.0/extensions/expai.md) |
| **xne (Exponential Network)** | The upgrade tool: plan, verified backup, upgrade, health check and automatic rollback, for one installation or many (`se7enxweb/xne`). | [Upgrading with xne](guides/upgrading-with-xne.md) |
| **Exponential Tron** | The MCP server layer that lets AI agents work inside an installation within their permissions, stable since 0.0.0.25 and not activated by default. Its programs include **centre**, for tickets, cards and decisions on a board. | [Exponential Tron](features/6.0/exponential-tron-mcp-server.md) |
| **Request shield** | The extension `exp_request_shield`, which protects a new installation from its first request: it refuses scanners, floods and stray form posts before the kernel starts. | [Request shield guide](guides/request-shield.md) |
| **The job queue** | The extension `expqueue`, which runs the queued work of extensions. | [expqueue](features/6.0/extensions/expqueue.md) |
| **Exponential Components** | `se7enxweb/expcomponents-*`, Exponential's fork of the Zeta Components, the libraries the kernel is built on. | [Exponential Components](features/6.0/expcomponents.md) |
| **The platform line** | Symfony based distributions: Exponential Platform Legacy, Nexus and DXP. | [Editions and distributions](#editions-and-distributions) |

A map of the whole ecosystem, its people, organizations and packages starts at
[the ecosystem's start page](help/ecosystem/ecosystem-start-here.md); the products one by one are in
[the products of the ecosystem](help/ecosystem/products/README.md).

## Architecture overview

An installation is the Exponential kernel, the extensions listed in `composer.json`, a site package with its content
and design, and its settings. The main parts:

- **The content model.** Content classes define the kinds of content (a folder, an article, a product) and their
  fields. Every item is a content object with versions and translations, placed in the content tree as one or more
  nodes. Sections, object states, roles and policies decide who may see and change what. See
  [The content model and editing content](guides/content-model-and-editing.md) and [Roles and policies](guides/roles-and-policies.md).
- **Siteaccesses.** One installation serves several front ends, each a siteaccess with its own settings and design. A
  new installation has three: `site` for visitors, `admin` for administrators and `editor` for editors, told apart by
  URL path, host name or port.
- **Settings.** INI files in `settings/`, overridden per siteaccess in `settings/siteaccess/<name>/` and for the whole
  installation in `settings/override/`, and by extensions. Where each setting lives and which file wins is in
  [Configuring Exponential 6.0](CONFIGURING.md).
- **Modules, views and templates.** A request is routed to a module and a view (for example `content/view`), which
  renders templates of the active design; templates are overridden per design and siteaccess. Template engines and
  designs: [Templates and design](guides/templates-and-design.md), [Template engines](guides/template-engines.md).
- **Extensions.** Functionality beyond the kernel (modules, datatypes, template operators, workflow events, cronjob
  parts, console commands, designs) comes in extensions below `extension/`, installed with Composer:
  [Extending Exponential 6.0](EXTENDING.md).
- **The database layer.** One abstraction over SQLite, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL and SQL Server
  ([Databases](#databases)); a cluster keeps its file metadata in the database ([Cluster mode](#cluster-mode-on-every-platform)).
- **Caches, cronjobs and the console.** Content view, template and INI caches (`bin/php/ezcache.php`); scheduled work
  through `runcronjobs.php` or Velocity's scheduler; and one console, `bin/php/console`, for installing, upgrading,
  serving and operating a site ([Operating a site](guides/operating-a-site.md)).
- **Interfaces.** The administration, the public site, a headless REST API, GraphQL and the help center, all served by
  the same kernel: [Integrating With Exponential 6.0](INTEGRATING.md).

## How Exponential is served

Exponential is a PHP application, so something has to accept the request, find
the right file, and hand PHP the work. You have a choice, and since 6.0.15 that
choice includes a server built for this application specifically.

### The traditional options

Exponential runs behind any web server that can rewrite a URL — that is, turn a
readable address like `/recipes/summer-salad` into a request for `index.php`.
Every server below can do it, and Exponential ships or documents the rules for
each:

| Server | How it rewrites | Notes |
|---|---|---|
| **Apache HTTP Server** | `mod_rewrite`, `.htaccess` | The most widely used; `.htaccess` ships with Exponential |
| **Nginx** | `try_files` / `rewrite` | Very common; rules go in the server block, not `.htaccess` |
| **LiteSpeed** and **OpenLiteSpeed** | `.htaccess`-compatible rewrite engine | Reads Apache rules directly in most cases |
| **Caddy** | `rewrite` / `handle` / `try_files` | Automatic HTTPS out of the box |
| **Microsoft IIS** | URL Rewrite Module (`web.config`) | Windows hosting |
| **lighttpd** | `mod_rewrite` | Small footprint |
| **H2O** | `redirect` / `file.custom-handler` | HTTP/2 focused |
| **Traefik** | `ReplacePathRegex` middleware | Usually in front of another server |

And for development only:

| **PHP built-in server** | `php -S` with a router script | **Development only.** Single-threaded, no concurrency, not hardened. Never expose it to the internet. |

All of these work. Exponential does not require any particular one.

### Exponential Velocity — the fast option

**Velocity is a web server written in PHP, bundled with Exponential, that keeps
the application loaded between requests.**

#### Part of Exponential as of 6.0.15

As of 6.0.15 Velocity is part of Exponential itself. `composer.json` requires
`se7enxweb/exponential-velocity ~0.0.4.57`, so `composer install` installs the
server with the rest of the product, on PHP 8.0 and later, next to Apache with
PHP-FPM, nginx and FrankenPHP. It is the recommended engine for every stage;
FrankenPHP is the production-ready alternative; the traditional servers keep
working exactly as before.

This is a turning point, a cornerstone and a capstone for the project: the path
from a visitor's request to a rendered page now belongs to one product, with one
installer, one console and one set of documentation. With the server in the
core, Exponential is one working stack (server, RAD application platform, CMS,
digital experience and e-commerce) rather than a framework that needs other
software assembled around it, so it can be adopted anywhere without the usual
integration work. The whole story:
[Velocity is part of Exponential 6.0.15](help/velocity-is-part-of-exponential-6-0-15.md).

It is based on the Qbix server and is developed alongside Exponential, so the
two are tuned against each other rather than merely made compatible.

#### Why it is faster

A traditional setup starts PHP fresh for every request: load the framework,
read the settings, connect to the database, render, throw it all away, repeat.
That work is the majority of a page's cost, and it is identical every time.

Velocity loads the framework **once** into a parent process and forks workers
that share it. A request arrives and the application is already in memory. On
top of that it adds a response cache that answers a repeat request without
waking the application at all.

#### What that measures as

These are the figures currently documented for this stack:

> **0.36 ms per cached page, 8,941 requests per second sustained, and repeat
> visits never touch the network.**

Read honestly, they mean:

- **0.36 ms** is the server's own work to answer a cached page — measured as a
  median over hundreds of requests, not a best case.
- **8,941 req/s sustained** was measured on a 12-core machine serving a real
  page, with **zero errors** at every concurrency tried, up to 384 connections
  in flight.
- **Repeat visits never touch the network** refers to the optional navigation
  cache (a service worker): once a visitor has a page, a return visit is
  answered by their own browser with no round trip at all.

Every one of those is reproducible with scripts that ship with the project —
they are not marketing numbers, and the methodology is written down alongside
them.

#### The part that matters even if you never run Velocity

**Most of the speed came from fixing Exponential and the cache, not from the
server process model.** Those fixes apply wherever Exponential runs:

- a returning visitor's reload is answered with **202 bytes instead of the whole
  page**, because cached pages now answer conditional requests properly
- a page's identity is derived from **its content**, so rebuilding a cache entry
  that produced identical output no longer forces every visitor to download it
  again
- when a cached page expires, **one** request rebuilds it while everyone else is
  served the existing copy — instead of every visitor present rebuilding it at
  once
- a "not found" is remembered instead of being rebuilt from scratch every time
- pages are no longer shipped padded with template indentation

**Exponential 6.0.15+ is fast under load on Apache or Nginx too.** Velocity
raises the ceiling further; it is not what makes the application quick.

#### Using it

```bash
./console exp:velocity deploy          --allow-root-user   # after a change: autoloads, settings, caches, PHP-FPM, Velocity
./console exp:velocity cache clear --apply --allow-root-user   # empty Velocity's response cache
./bin/php/console exp:velocity start     --allow-root-user
./bin/php/console exp:velocity status    --allow-root-user
./bin/php/console exp:velocity restart   --allow-root-user
./bin/php/console exp:velocity graceful  --allow-root-user   # no dropped connections
./bin/php/console exp:velocity stop      --allow-root-user
```

`graceful` re-executes the server without releasing the listening socket, so a
deploy does not drop requests. `status --json` is there for monitoring.

#### Engines: FrankenPHP, PHP's built-in server or Qbix

The same commands drive three servers, chosen with `[ServerSettings] Engine` in
`velocity.ini`:

- **Qbix**: Velocity's own server, installed with the
  `se7enxweb/exponential-velocity` package. The recommended engine for every
  stage, from development to production, and the fastest. It serves HTTP and
  HTTPS itself, with its own certificates.
- **FrankenPHP**: Caddy with PHP built in, downloaded as one checksum-verified
  binary. The production-ready alternative.
- **PHP's built-in server**: nothing to install. For development, and the
  shipped default because it always works.

```bash
./bin/php/console exp:velocity config set --apply ServerSettings Engine qbix --allow-root-user   # every real site
./bin/php/console exp:velocity start   --allow-root-user
./bin/php/console exp:velocity config set --apply ServerSettings Engine frankenphp --allow-root-user   # the alternative
./bin/php/console exp:velocity install --allow-root-user   # fetch and verify the FrankenPHP binary
./bin/php/console exp:velocity start --all --allow-root-user   # all three side by side, for tests
```

What each engine supports, the ports, the settings they share and who may open
the views each server answers itself are in
[doc/eng-us/bc/6.0/velocity-engines.md](bc/6.0/velocity-engines.md).

Settings live in `settings/override/velocity.ini.append.php`. Every one of them
has a default that works, so a server that configures nothing still runs.

#### One thing to know before you rely on it

**Workers keep the application in memory between requests.** After changing a
template, a setting or a class, restart the server — clearing caches alone will
not dislodge what a worker already holds. The same applies if the engine is
being loaded from its archive: rebuild it first.

#### When a traditional server is still the right answer

- **You need per-site operating-system isolation.** If several customers must
  not be able to read each other's data, run one Velocity instance per site
  behind a proxy, each as its own operating-system user. A single server process
  serving several sites is a routing convenience, not a security boundary — the
  process that serves one site can read every file the others hold.
- **Your hosting will not let you run a long-lived process.** Shared hosting
  usually will not. Apache or LiteSpeed with `.htaccess` is the answer there.
- **You already have a tuned Nginx or Apache in front.** Keep it. Velocity is
  happy behind a reverse proxy. It does not need one for TLS: Velocity serves
  HTTPS itself, with a certificate you give it, a self-signed one it makes, or
  one it obtains and renews from Let's Encrypt, and swaps a renewed certificate
  in without a restart.

### In short

| | Traditional server | Exponential Velocity |
|---|---|---|
| Application load | every request | once, shared by all workers |
| Cached page | rendered or proxied | **0.36 ms**, no worker involved |
| Sustained throughput | depends on pool size | **8,941 req/s** measured |
| Repeat visit | a round trip | **no network at all** (optional) |
| Isolation between sites | per vhost/user, as configured | one instance per site |
| Shared hosting | yes | usually not |
| Setup | vhost plus rewrite rules | one console command |

## Requirements
- PHP
- (Optional) Web server. Used to deliver the website to the end user. Apache,
  Nginx, LiteSpeed, Caddy, IIS, lighttpd and others all work — or use the
  bundled **Exponential Velocity**, which needs nothing installed beyond PHP.
- (Optional) Database server. Used to store website content (and application information). SQLite needs none.
  **Supported databases (Exponential 6.0.x), in order of preference:** 1. SQLite 3 (the default) · 2. PostgreSQL ·
  3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server and Azure SQL. Details:
  [Databases](#databases) and [Database support](help/database-support.md).
- Operating system: Linux, macOS, Windows and almost any other that runs PHP 8.0 or later (PHP 7.4 usable without
  support); see [Platforms](#platforms) and [Operating system support](help/os-support.md).
- Composer. Used to download Exponential software packages for installation, also notably installs the required Zeta Components php libraries and the extensions listed in `composer.json`.
- (Optional) For Exponential Intelligence: an API key of a hosted AI provider, or a local open-weight model on the
  same server.
- Computer to run the PHP website application.

### What version of PHP is required

Supported: PHP 8.0 to 8.6. Usable without support: PHP 7.4 (Exponential 6.0.15 and later).

Please use the latest version of PHP available on your OS.

PHP 8.0 is supported so that the stock PHP of Red Hat Enterprise Linux 9 (and AlmaLinux / Rocky Linux 9) runs Exponential under Apache or PHP-FPM and under Exponential Velocity, the built-in application server, which runs on PHP 8.0 to 8.6 from its release 0.0.4.54 (until then it needed 8.1). See [PHP 8.0 support](bc/6.0/php-8.0-support.md) and the engine's [PHP 8.0 and Red Hat Enterprise Linux](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/rhel.md) page.

PHP 7.4 is usable again from 6.0.15, without support, as a bridge for organizations that cannot change the PHP of their servers yet. The kernel and the bundled extensions run on it; Velocity, Exponential Layouts and a few extensions that need PHP 8 are left out. Composer chooses the right packages for each PHP version through the metapackage [se7enxweb/exponential-php-floor](https://github.com/se7enxweb/exponential-php-floor). Why the project does this, what works on PHP 7.4, how security is kept and the end-of-life stance: [Why Exponential supports PHP 7.4](help/why-exponential-supports-php-7-4.md). PHP 7.4 itself has had no security fixes from the PHP project since November 2022, so run it only where your operating system vendor or host still patches it, and plan the move to PHP 8.

### Important Notice for New or First Time Users

**Exponential 6.0.x specifically requires the php package manager called Composer to be installed and run the command `composer install;` run before Exponential can be used.**

To install Exponential, first download the software (this repository) and run composer install inside of the root Exponential 6.0.x installation directory.
To do this, you must first:

1. Install Composer from [getcomposer.org](https://getcomposer.org/download/)
1. Download Exponential 6.0.x and then from within the web server root directory:
2. Run `composer install` in the root directory of the Exponential installation

Failure to perform these required steps will result in the software not running properly or at all.

Please install responsibly and install (via composer) the software's php libraries required before attempting to use the software.

## Platforms

Exponential is plain PHP and a database: no compiled code of its own and no tie to one operating system.

| Platform | How it runs | Details |
|---|---|---|
| **Linux** (Red Hat Enterprise Linux 9 and 10 and their rebuilds, Debian 12 and 13, Ubuntu 22.04 and 24.04, Alpine, Plesk hosts) | the reference platform; PHP from the distribution or its usual repositories; Velocity ships `.deb` and `.rpm` packages | [Operating system support](help/os-support.md) |
| **macOS** (Apple Silicon and Intel) | PHP from Homebrew; Velocity forks its workers as on Linux and publishes `macos-arm64` binaries | [macOS notes](help/os-support.md#macos) |
| **Windows** (Windows Server 2022 and 2025, Windows 10 and 11) | the official PHP for Windows behind IIS (FastCGI and URL Rewrite, a ready `web.config`), Apache, or Velocity with its portable worker pool; SQL Server and every other engine | [Exponential on Windows](help/exponential-on-windows.md) |
| **Containers** | Official images on `ghcr.io/se7enxweb/exponential` (Apache with PHP-FPM or Velocity, PHP 8.0 to 8.6) and Velocity's own on `ghcr.io/se7enxweb/exponential-velocity`, for amd64 and arm64 | [Containers](#containers) |

**What the CI proves.** The kernel's test suites run on every push on PHP 8.1 to 8.6, with syntax and boot checks on
PHP 8.0 and 7.4, against MySQL, PostgreSQL 13 to 19, MongoDB, Oracle and SQL Server 2017 to 2025; the SQL Server
driver also runs on Windows against LocalDB. Velocity's own CI runs its portable pool on Windows Server 2022 and 2025
(x64 and x86) on every push.

### Web servers

| Server | Configuration |
|---|---|
| Apache (Linux, Windows) | [virtual host](examples/web-servers/apache-virtual-host.md) |
| nginx | [example](examples/web-servers/nginx.md) |
| LiteSpeed, OpenLiteSpeed | [example](examples/web-servers/litespeed.md), [page cache](guides/litespeed-page-cache.md) |
| Caddy | [example](examples/web-servers/caddy.md) |
| Microsoft IIS | [example with `web.config`](examples/web-servers/iis.md) |
| Exponential Velocity (built in; engines Qbix, FrankenPHP or PHP's built-in server) | [Velocity](examples/web-servers/velocity.md), [engines](bc/6.0/velocity-engines.md) |

### Cluster mode on every platform

One command makes a site a DFS cluster: the shared files live on a share every web server mounts, and their metadata
lives in a database, by default the site's own.

```bash
./console exp:cluster:enable --share=/mnt/exp-dfs/example.com            # the plan
./console exp:cluster:enable --share=/mnt/exp-dfs/example.com --apply    # do it
```

The metadata backends are all in the kernel: MySQL and MariaDB, PostgreSQL 13 to 19, Oracle 12.1 and later, SQL Server
2017 and later and Azure SQL, MongoDB 5.0 and later (also a replica set), and SQLite for one machine. Cluster mode is
plain PHP with no code tied to one operating system; it runs on Linux, macOS and the BSDs, every backend passes its
tests in CI on every push, and Windows shares (drive letters and UNC paths) are being added to the setup commands.
Read replicas carry the anonymous reads on PostgreSQL, MariaDB, MySQL, Oracle and SQL Server.
[Clustering in Exponential 6.0](features/6.0/clustering-overview.md) covers every part.

## Databases

| Engine | Versions | Installers | Cluster metadata backend | Status |
|---|---|---|---|---|
| SQLite 3 | 3.33 and later | setup wizard (default), kickstarter, `exp:install` (default) | one machine | supported, the default |
| PostgreSQL | 13 to 19 | setup wizard, kickstarter, `exp:install` | yes, with read replicas | supported, the recommended server |
| MongoDB | 6.0 and later | setup wizard, kickstarter, `exp:install` | yes, also a replica set | supported |
| MariaDB | releases your vendor supports | setup wizard, kickstarter, `exp:install` | yes, with read replicas | supported |
| Oracle | 19c and later | setup wizard, kickstarter, `exp:install` | yes, with read replicas | supported |
| MySQL | releases your vendor supports | setup wizard, kickstarter, `exp:install` | yes, with read replicas | supported |
| Microsoft SQL Server, Azure SQL | 2017, 2019, 2022, 2025; Azure SQL Database and Managed Instance | kickstarter, `exp:install --db=sqlserver` | yes, with Always On read replicas | supported, new in 6.0.15 |

Drivers for Microsoft Access and for databases reached through a generic ODBC connection are in development.

- [Database support](help/database-support.md): the full support matrix, versions, PHP extensions,
  settings, installers and test coverage of every engine.
- [Moving off an old database](help/moving-off-an-old-database.md): why and how to move an existing site
  off an old MySQL, an unsupported server or a one-machine SQLite onto a current engine, and the commands for each
  step.
- [Microsoft SQL Server driver](features/6.0/sqlserver-database-driver.md),
  [PostgreSQL 18 and 19](features/6.0/postgresql-18-and-19.md),
  [MongoDB as the database](features/6.0/mongodb-database-support.md),
  [SQLite database support](features/6.0/sqlite-database.md).

## Installation

The first hour, from the requirements to the first content and the first upgrade, is in
[Getting Started](GETTING_STARTED.md).

Read [doc/eng-us/INSTALL.md](INSTALL.md) or go to [exponential.doc.exponential.earth/Exponential/Technical-manual/6.x/Installation.html](https://exponential.doc.exponential.earth/Exponential/Technical-manual/6.x/Installation.html)

The shortest path needs only PHP and Composer (SQLite, no database server):

```bash
composer create-project se7enxweb/exponential exponential
cd exponential
php bin/php/console exp:install --apply --random-password --url=http://localhost:8087
php bin/php/console exp:velocity start --engine=php
```

On Windows the same commands run in PowerShell or the command prompt (`php bin\php\console ...`); IIS, Apache and
Velocity on Windows are covered in [Exponential on Windows](help/exponential-on-windows.md).

Building websites with Exponential? The recommended way is to get the kernel and every se7enxweb extension as Git
clones with their full history, so you can follow development, keep your changes on a branch and send fixes back as
pull requests:

```bash
composer config --global 'preferred-install.se7enxweb/*' source
git clone https://github.com/se7enxweb/exponential.git
cd exponential
git switch -c my-site
composer install
```

[Develop with Git](help/develop-with-git.md) explains each step, and how to turn an existing site into clones.

Optional extensions that `composer.json` brings but leaves inactive, such as Exponential Intelligence and the job
queue, are switched on afterwards; [doc/eng-us/INSTALL.md](INSTALL.md#10-after-installing) says how.

### Containers

Official images for amd64 and arm64 are published on the GitHub Container Registry as
`ghcr.io/se7enxweb/exponential`, built from [`docker/`](../../docker/Dockerfile) on the official PHP images (PHP 8.0 to 8.6,
8.6 by default). Each image runs as `www-data`, listens on port 8080, installs a site on its first start and keeps
nothing secret inside:

```bash
docker run -d --name exponential -p 8080:8080 \
  -v exp-var:/var/www/exponential/var \
  -v exp-override:/var/www/exponential/settings/override \
  -v exp-siteaccess:/var/www/exponential/settings/siteaccess \
  ghcr.io/se7enxweb/exponential:edge
docker exec exponential cat var/log/initial-admin-password    # the administrator's password
```

That is a single-container site on SQLite, served by Apache with PHP-FPM. `-velocity` tags serve the same
installation with Velocity, and [`docker/compose.mariadb.yml`](../../docker/compose.mariadb.yml) and
[`docker/compose.postgresql.yml`](../../docker/compose.postgresql.yml) run it with a database server. `edge` follows the
main branch; each release gets fixed tags (`<version>-php<php>-apache`, `<version>-php<php>-velocity`). Tags,
variables, volumes and secrets: [Containers: Docker and Podman](help/hosting/models/containers-docker-and-podman.md).

## Editions and distributions

Exponential 6 is this repository: the kernel with its extensions, installed with Composer, with site packages for
content and design. It is free software without license fees; the Professional License of the old product is no longer available. The same kernel is
also part of the Symfony based distributions, and the improvements of other distributions of the old kernel have been
brought into it. Which distribution to choose, with their PHP versions, databases and newest releases, is in
[Distributions of Exponential](DISTRIBUTIONS.md).

### Exponential Distribution Integration: LoveStack (2026.10)

**LoveStack**, Mugo Web's fork of the legacy kernel ([`mugoweb/ezpublish-legacy`](https://github.com/mugoweb/ezpublish-legacy)),
carries valuable improvements that Mugo Web built over many years. At the time of this port (12 October 2026), the
LoveStack repository had not been updated in over seven months (last commit 23 February 2026, last release
v2025.03.1 on 1 March 2025, supporting PHP up to 8.3), which has left many users wondering about the future of the
distribution and its unique features. Those features have been carefully documented and rebuilt in the Exponential
6.0.15 distribution (this GitHub main repository), so everyone can use the modern Exponential features and the
LoveStack improvements together, as one stack, on PHP 8.1 to 8.6. Bringing them into Exponential keeps them
available and maintained for everyone, with full credit to Mugo Web.

#### What you gain

- **Safer by default**: logging out really ends the session and its cookie; uploaded images and package thumbnails
  are checked by their content; node data calls (`ezjscnode`) and registration can require a policy; one account
  per login, with a report of duplicates before the unique index is added.
- **For editors**: a Copy button on the admin full view, required alternative text for image fields, trimmed text
  line fields, a Locations window that keeps hidden locations hidden, hidden custom tags and custom tag controls in
  the rich text editor.
- **For administrators**: audit records for location changes, site data in **Setup > Site data**, extra headers per
  error page, PHP deprecations in their own log, log file size as a setting, a warning when a change clears every
  view cache, two optional URL settings.
- **For developers**: `eZURI::build()`, a mail transport per message, the `rawurlencode` and `rawurldecode`
  template operators, `[Include …]` inside settings files, names made by your own PHP class, database errors with
  the driver's error number, and the PHP 8 fixes LoveStack made, reproduced and fixed where still needed.

36 features in all (L01 to L36), each with its tests.

#### How to switch the opt-in ones on

Nothing changes on an existing site unless you switch it on, except plain bug fixes, the new log settings and
warnings, the Copy button and the security checks for logging out and image uploads. New installations also start
with the policies for node data and registration, the unique login index and the custom tag controls. The rest is
one setting each, in an override file, for example:

```ini
# settings/override/ezjscore.ini.append.php: node data calls need ezjscore/call with ezjscnode
[ezjscServer_ezjscnode]
RequirePolicy=enabled

# settings/override/site.ini.append.php: registration needs the User / Register policy
[RoleSettings]
PolicyOmitListExclude[]=user/register

# settings/override/ezoe.ini.append.php: custom tag controls in the rich text editor
[EditorSettings]
CustomTagControls=enabled
```

then `php bin/php/ezcache.php --clear-tag=ini`. Alternative text and trimming are options per class attribute on
the class edit page. Every feature's setting, default and test is in the overview.

#### Coming from LoveStack

```sh
./console exp:lovestack check            # read only: what the installation brings along
./console exp:lovestack migrate          # dry run; add --apply to record the database as Exponential's
./console exp:user-login-check           # duplicate logins; --fix-index adds the unique index
```

Step by step: [Moving a site from LoveStack](bc/6.0/love/MIGRATION.md) and the upgrade guide's
[Coming from LoveStack](guides/upgrading.md#coming-from-lovestack).

#### Documentation and credits

The overview, feature by feature: [doc/eng-us/bc/6.0/lovestack.md](bc/6.0/lovestack.md), with the detailed pages in
[doc/eng-us/bc/6.0/love/](bc/6.0/love/README.md). LoveStack itself: <https://github.com/mugoweb/ezpublish-legacy>.

Thank you to **Mugo Web**, who built these improvements and published them as open source under the GNU GPL. Every
rebuilt feature keeps their copyright notice and names the LoveStack commit it comes from. "LoveStack" is Mugo Web's
name for their distribution; Exponential uses it only to say where these features come from, and nothing here
implies an endorsement by Mugo Web. They are friends of this project, and we are grateful for their work.

### What was eZ Platform?

eZ Platform was eZ Publish's technological successor before being abandoned by Ibexa. eZ Platform was a highly extensible, pure Content Management Platform built upon the ideals core to Symfony. It provides the same flexible content model at its core like Exponential, and has a growing amount of additional features outside the traditional CMS scope provided by means of "Bundles" extending it.

It is built on top of the full Symfony Framework, giving developers access to "standard" tools for rapid web & application development.

eZ Platform in some users view suffered a slow road to a stable datatype compatibility with existing custom implementations of Exponential. Today all of these concerns are now gone with a solid choice left leaving both Exponential Platform and eZ Platform as serious contenders to be carefully considered. [Netgen's Media Website Core software](https://github.com/netgen/media-site) represents a much more modern eZ Platform core powered by Ibexa OSS. If you are going to choose; Choose wisely.

Further reading on the archived: [https://ezplatform.com/](http://web.archive.org/web/20200328165348/https://ezplatform.com/)

Note: Ibexa has discontinued support for the eZ Platform Product Line favoring instead to support only the Ibexa DXP / OSS Product line going forward.

eZ Platform is survived in part by Exponential Platform Project by 7x who has forked, mirrored, updated its last free release eZ Platform stack of software and rebranded it as Exponential Platform 3.2.9 and Exponential Platform Legacy 2.5.0.1 (with legacy support) which provided much needed updates to provide for required php 8.3+ support allowing this software to continue to serve the users who fell in love with it from the start. Exponential Platform is just one of the many Symfony based PHP CMS + Ecommerce Solutions available under free / open source licenses.

Since the release of Exponential Platform; 7x has released the next generation Exponential Platform Nexus which represents the future of modern Symfony based CMS Development.

### What is Exponential Platform?

In short Exponential Platform is the direct continuation of the software stack known as eZ Platform created by eZ Systems and discontinued by Ibexa. This software represents the latest product line before the move to rebrand the stack to Ibexa DXP/OSS upgraded to support PHP 8.3+ and rebranded to avoid any trademark issues with the continued use of the software by users with a need or desire to build smarter, faster and with greater ease of maintenance within a Symfony based PHP CMS.

Exponential Platform currently comes in nine different distributions that are very powerful and very stable.

- **Exponential Platform Legacy 5.0.x** Dual Kernel Symfony CMS which also includes a full copy of Exponential 6

- Exponential Platform Legacy 4.6.x Dual Kernel Symfony CMS which also includes a full copy of Exponential 6

- Exponential Platform Legacy 3.3.x Dual Kernel Symfony CMS which also includes a full copy of Exponential 6

- Exponential Platform Legacy 2.5.x Dual Kernel Symfony CMS which also includes a full copy of Exponential 6

- Exponential Platform 3.2.9 Symfony only CMS

- **Exponential Platform Nexus 1.3.0.x** is Platform v5.x Dual Kernel Symfony 7.4+ CMS which also includes a full copy of Exponential 6.x+

- Exponential Platform Nexus 1.2.0.x is Platform v4.x Dual Kernel Symfony 6+ CMS which also includes a full copy of Exponential 6.x+

- Exponential Platform Nexus 1.1.0.x is Platform v3.x Dual Kernel Symfony 5.4+ 3.4+ CMS which also includes a full copy of Exponential 6.x+

- Exponential Platform Nexus 1.0.0.x is Platform v2.5.x Dual Kernel Symfony 3.4+ CMS which also includes a full copy of Exponential 6.x+

Learn more at https://platform.exponential.earth

Start a discussion at Share @ https://share.exponential.earth/forums/exponential-platform

### What is Ibexa DXP OSS?

Ibexa DXP OSS, the rebranded and evolved successor of eZ Platform, is a modern and highly extensible Digital Experience Platform built on the robust Symfony framework. Staying true to the foundational principles of Exponential, it retains the flexible content model at its core while expanding its capabilities to include a broad spectrum of features that go beyond traditional CMS functionality. These features are delivered through "Bundles," providing developers with powerful tools for creating advanced web and digital solutions.

Built on top of Symfony, Ibexa DXP OSS offers developers access to standardized tools for efficient and scalable web and application development. Its architecture supports rapid innovation while ensuring compatibility with modern development standards.

Ibexa DXP OSS has matured into a robust and versatile platform, serving as a serious option for organizations seeking a cutting-edge CMS solution. For those looking to build modern web experiences, tools like Netgen's Media Website Core further enhance Ibexa OSS, showcasing its potential as a flexible and future-ready platform.

If you're making a choice, choose with care—and consider the power and flexibility of Ibexa DXP OSS.

Ibexa DXP OSS is Dual Licensed with the non-free ibexa licenses or at your option the GNU GPLv2.

Further reading: [ibexa.co](https://ibexa.co/)

Documentation for Ibexa DXP: [doc.ibexa.co/en/latest/](https://doc.ibexa.co/en/latest/)

Ibexa DXP Developer Portal: [developers.ibexa.co](https://developers.ibexa.co/)

### What is Exponential Platform DXP?

**Exponential Platform DXP** is a free, open-source Digital Experience Platform built on the Symfony framework, the community continuation of the eZ Platform and Ibexa OSS line maintained by 7x.

Exponential Platform DXP gives organizations one place to create, manage and deliver content across websites, apps and channels. Editors work with structured content types they define themselves, in many languages and across several sites from one installation, with drafts, version history and fine-grained permissions for every role, while developers build on standard Symfony tools, Twig templates and REST and GraphQL APIs to run a classic website, a headless content hub, or both. Because it keeps the proven content model of its predecessors and runs on current PHP, it suits teams who want an enterprise-grade, vendor-independent CMS without license fees, whether they are starting fresh or moving an existing eZ Publish or Exponential site forward.

#### Who it is for

- **Organizations with a lot of structured content**: publishers, associations, universities, public bodies and companies that run several sites, brands or languages from one content repository.
- **Teams leaving eZ Platform or Ibexa OSS** who want to stay on the same content model, the same APIs and the same way of working, on a maintained stack with current PHP and Symfony.
- **Exponential and eZ Publish users** who want a modern Symfony stack: the DXP itself is Symfony only, and the dual-kernel distributions Exponential Platform Legacy and Exponential Platform Nexus (see the list above) include a full copy of Exponential 6 next to it.
- **Developers and agencies** who prefer standard Symfony bundles, Composer and Twig over a proprietary framework, and an open license over a vendor contract.

#### What it does for editors

- **Structured content you define**: content types with typed fields (text, rich text, images, files, relations, dates, prices, locations and more), so the same content can appear on a page, in a feed, in an app or in a newsletter without copying it.
- **Many sites and languages from one installation**: translations side by side, a site per domain, path or language, and content shared between sites where it belongs.
- **A safe editorial process**: drafts, a full version history you can go back to, and permissions down to the section, subtree, content type and language.
- **An administration interface and content forms**: editors create and edit content in the browser, and content forms let signed-in users create and edit content on the site itself, within their permissions.
- **Media and assets**: images with automatic variations for every screen, files and embedded media, managed next to the content that uses them.

#### What it does for developers

- **Standard Symfony**: bundles, dependency injection, events, the console, Twig and Composer, so any Symfony developer can work on it from day one.
- **Headless or full site, or both**: REST and GraphQL APIs for apps and front-end frameworks, and server-side Twig rendering for classic websites, on the same content repository.
- **Extensible at every level**: field types, content views, query types, search and the administration interface can be extended with your own bundles instead of patching the core.
- **Search and performance**: the built-in search or Solr behind one API, and HTTP caching designed for reverse proxies and CDNs.
- **Batteries included**: rich text, matrix and query field types, notifications, background jobs through Symfony Messenger and cron, JWT authentication for APIs, and a GraphiQL console to explore the GraphQL schema.

#### What Exponential Platform DXP adds

Exponential Platform DXP features improvements not found in Ibexa DXP OSS, for example:

- **The SQLite database driver and framework support**, which lets you host a site, including a read-only site, without a dedicated database server: one file holds the whole repository, which makes small sites, demos, staging copies and archives simple to run and to move.
- **Current PHP**: the stack is kept up to date for PHP 8.3 and later, with the fixes that this requires across the bundles it ships.
- **A path from Exponential 6**: the DXP is the Symfony-only distribution; when an existing Exponential or eZ Publish site has to move forward step by step instead of in one rewrite, the dual-kernel distributions Exponential Platform Legacy and Exponential Platform Nexus run Exponential 6 next to it.
- **A name of its own**: the stack is rebranded to avoid trademark issues, so you can keep using, changing and redistributing it freely.

#### An open community

The Exponential Project and the Exponential Foundation support the open source community directly, as part of our daily routine and work ethic, and put the support needs of community users first. Ibexa, by contrast, centers Ibexa DXP on a closed, commercial business relationship with its customers rather than on an open source community.

Exponential Platform DXP is free software under the GNU GPLv2 (or any later version), with no license fees and no edition that holds features back.

#### Getting started

- Learn more and download a distribution at [platform.exponential.earth](https://platform.exponential.earth).
- Ask questions and share your experience in the forums at [share.exponential.earth/forums/exponential-platform](https://share.exponential.earth/forums/exponential-platform).

## Exponential Documentation

**[doc.exponential.earth](https://doc.exponential.earth/)** is the documentation portal for Exponential: the user
manual for editors, the technical manual for developers and administrators, the extensions catalog and answers to
the questions people ask most. It is itself an Exponential site, and it is free to read.

### How it saves you time and money

- **Answers before you build.** Most of what a project needs (multiple languages, access control, workflows,
  scheduled jobs, a shop, clustering) is already in Exponential. The manuals show how to configure what is there,
  so you do not pay to develop, test and maintain your own version of it.
- **Shorter onboarding.** Editors learn their daily tasks from step-by-step pages with screenshots of the real
  administration interface, instead of from your developers' time.
- **Fewer support hours.** Installation requirements, virtual host setup and troubleshooting are written down, so
  a broken setup is usually a page away rather than a support ticket.
- **Better estimates.** Concepts such as the content tree, classes, sections and the design and template system
  explain how a site is put together, which makes it easier to plan a project and to judge what an extension or a
  change will cost.
- **The right extension, not a new one.** The extensions pages list what exists, who maintains it and how it is
  supported, before you commission custom code.

### Where to start

| You want to... | Start here |
|---|---|
| See everything in one place | [Exponential documentation home](https://doc.exponential.earth/exponential) |
| Get quick answers about licensing, support and upgrades | [Frequently asked questions](https://doc.exponential.earth/exponential/frequently-asked-questions) |
| Learn to edit and publish content | [User manual](https://doc.exponential.earth/exponential/6/user-manual), and its [daily tasks](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks) such as [adding content](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/adding-content), [images and files](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/images-and-files) and [translating content](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/translating-content) |
| Build pages visually | [Building pages with layouts](https://doc.exponential.earth/exponential/6/user-manual/building-pages-with-layouts) |
| Manage people and what they may do | [Managing users](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/managing-users) and [access control](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/access-control) |
| Install Exponential | [Installation](https://doc.exponential.earth/exponential/6/technical-manual/installation): [requirements](https://doc.exponential.earth/exponential/6/technical-manual/installation/requirements), [virtual host setup](https://doc.exponential.earth/exponential/6/technical-manual/installation/virtual-host-setup) and [troubleshooting](https://doc.exponential.earth/exponential/6/technical-manual/installation/troubleshooting) |
| Understand how Exponential works | [Concepts and basics](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics), including [content management](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/content-management) and [multiple languages](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/content-management/multiple-languages) |
| Configure one or several sites | [Configuration](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/configuration) and [site management](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/configuration/site-management) |
| Design and theme a site | [Templates](https://doc.exponential.earth/exponential/6/technical-manual/templates), starting with [how templates work](https://doc.exponential.earth/exponential/6/technical-manual/templates/how-templates-work) and [the pagelayout](https://doc.exponential.earth/exponential/6/technical-manual/templates/the-pagelayout) |
| Use built-in features | [Features](https://doc.exponential.earth/exponential/6/technical-manual/features), for example [cronjobs](https://doc.exponential.earth/exponential/6/technical-manual/features/cronjobs) and [clustering](https://doc.exponential.earth/exponential/6/technical-manual/features/clustering2) |
| Look up settings, operators and functions | [Reference](https://doc.exponential.earth/exponential/6/technical-manual/reference) |
| Extend Exponential | [Exponential extensions](https://doc.exponential.earth/exponential/extensions/exponential-extensions) and the [list of extensions and their support options](https://doc.exponential.earth/exponential/extensions/list-of-exponential-extensions-and-their-support-options) |
| Read the built-in help center online | [Help center](https://doc.exponential.earth/exphelp/dashboard) |

The documentation is published under the [GNU Free Documentation License, version 1.3 or any later
version](https://doc.exponential.earth/documentation-license). The same help center also ships with every
installation under [doc/](../) and in the administration interface.

## Community

Exponential is built in the open by a community and led by 7x, with the nonprofit Exponential Foundation as the
steward of the project ([Who is 7x?](help/who-is-7x.md), [Who is the Exponential Foundation?](help/who-is-the-exponential-foundation.md),
[Our goals](goals.md)). Every channel and public website of the project is listed in
[Exponential Community](COMMUNITY.md), and every way to get help in [Getting Support](SUPPORT.md).

### Issue tracker

#### Exponential (6.x) Issue tracker

Submitting bugs, improvements and stories is possible on [Exponential Project Issue Tracker](https://issues.exponential.earth)
If you discover a [security issue](../../SECURITY.md), please responsibly report such issues via email to security@se7enx.com

#### Exponential Community Project Issue tracker

Submit bugs, stories and issues in general about almost anything Exponential Project / Community / Ecosystem / Website Software related to the [https://github.com/se7enxweb/exponential-community/issues](https://github.com/se7enxweb/exponential-community/issues)

### Where to get more help

The help center's book [Exponential Community](COMMUNITY.md) lists every channel and every public website
of the project.

Exponential documentation: [exponential.doc.exponential.earth/Exponential](https://exponential.doc.exponential.earth/Exponential)

Exponential Community forums: [share.exponential.earth/forums](https://share.exponential.earth/forums)

Exponential Project Website: [exponential.earth](https://exponential.earth)

Support Exponential! Project extension support Website: [support.exponential.earth](https://support.exponential.earth)

Share Exponential! Telegram Community Support Chat
[https://t.me/exponentialcms](https://t.me/exponentialcms)

### How to contribute new features and bugfixes into Exponential

Everyone is encouraged to [contribute](../../CONTRIBUTING.md) to the development of new features and bugfixes for Exponential 6.

Code contributions to the core kernel (this repository), whether by pull request, patch, issue or mail, are merged
only once the author has signed the Exponential Foundation and 7x Contributor Licensing Agreement (version 1.1.0). **By signing and submitting, you assign the copyright in your contribution to the Exponential Foundation and 7x, which become its owners, and give up control over it:** The Exponential Foundation and 7x may use, change, relicense and distribute it in any way, including commercially
and under other licenses, without asking or paying you, and you cannot withdraw it or set conditions. See
[Copyright assignment (CLA)](../../CONTRIBUTING.md#copyright-assignment-cla). Your own custom extensions are not affected.

### Donate and make a support subscription.
#### Help fund Exponential!

You can support this project and its community by making a donation of whatever size of donation you feel willing to give to the project.

If we have helped you and you would like to support the project with a subscription of financial support you may. This is what helps us deliver more new features and improvements to the software. Support Exponential with a subscription today!

A wide range of donation options available at [sponsor.se7enx.com](https://sponsor.se7enx.com), [paypal.com/paypalme/7xweb](https://www.paypal.com/paypalme/7xweb) and [github.com/sponsors/se7enxweb](https://github.com/sponsors/se7enxweb)

## License

Exponential is GNU GPLv2 licensed. You can no longer choose between the GNU GPLv2-or-later and the eZ Systems' eZ Publish Professional Licenses. The GNU GPLv2 gives you the right to use, modify and redistribute Exponential under certain conditions. The GNU GPLv2 license is distributed with the software, see the file LICENSE. It is also available at [https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt](https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt)


Using Exponential under the terms of the GNU GPL is free of charge.

The Professional License is no longer available. 

This effectively makes Exponential GNU GPLv2-or-later ONLY.

## Copyright

Exponential Copyright © 1998-2026 Exponential Foundation and 7x

In source files: `Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.`
Originally developed by eZ Systems AS as eZ Publish: Copyright (C) 1999 - 2014 eZ Systems AS. All rights reserved.

On 29 October 2026 the copyright of Exponential moved from 7x alone to the Exponential Foundation and 7x together,
and the project replaced every notice it had with this one. The Foundation is named first on purpose: the nonprofit
steward of the project, so that the software's rights, its license and its history do not depend on any one company
over the twenty-year support window of a release line. 7x leads the development and is a full holder. The notice is
never translated. See [COPYRIGHT.md](../../COPYRIGHT.md) and
[Copyright and copyleft](help/copyright-and-copyleft.md) for the history, what the GPL means for you, the
third-party notices that stay and how to write the notice in new files and extensions.

## Related pages

- [Getting Started](GETTING_STARTED.md): the first hour with an installation
- [Installing Exponential 6.0](INSTALL.md), [Configuring Exponential 6.0](CONFIGURING.md), [Updating Exponential 6.0](UPDATE.md)
- [Distributions of Exponential](DISTRIBUTIONS.md)
- [History of Exponential (1999 - 2026)](HISTORY.md)
- [Exponential Community](COMMUNITY.md) and [Getting Support](SUPPORT.md)
- [Glossary](glossary.md)
