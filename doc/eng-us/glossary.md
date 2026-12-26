---
title: Glossary
order: 9999
---
# Glossary

Every term the documentation uses, in one line, with a link to the page that teaches it. Terms are in alphabetical
order. A term in **bold** inside a definition has its own entry. For a first walk through the product, use
[the guides](guides/README.md); for the story behind a term, use [the history](history/README.md).

## In short

- One line per term; follow the link for the how-to, the settings and the examples.
- Names that start with `exp` or `sevenx` are extensions or classes from 7x (`exp` marks work 7x assigns to the Exponential project and the Exponential Foundation); names that start with `ez` are older extensions and kernel identifiers that keep their names. [Naming prefixes: sevenx and exp](standards/naming-prefixes-sevenx-and-exp.md).
- Commands are shown as you type them in the installation root: `./console exp:<name>` is the same program as `php bin/php/<name>.php`.

## Contents

[A](#a) · [B](#b) · [C](#c) · [D](#d) · [E](#e) · [F](#f) · [G](#g) · [H](#h) · [I](#i) · [J](#j) · [K](#k) · [L](#l) · [M](#m) · [N](#n) · [O](#o) · [P](#p) · [Q](#q) · [R](#r) · [S](#s) · [T](#t) · [U](#u) · [V](#v) · [W](#w) · [X](#x) · [Y](#y) · [Z](#z)

## A

- **admin, admin2, admin3, admin4, classic**: the administration designs. `admin3` works on phones and wide screens; `admin4` is a complete design with a light and a dark mode; `classic` is the grey interface without YUI. See [admin3](features/6.0/admin3-responsive-admin.md), [admin4](features/6.0/admin4-design.md), [admin4l](features/6.0/admin4l.md) (admin4 built from layouts), [admin classic theme](features/6.0/extensions/sevenx_themes_admin_classic.md).
- **AdminAid**: an extension with a debugging helper for administrators. [AdminAid](features/6.0/extensions/AdminAid.md).
- **adminneo**: a database manager (a fork of Adminer), embedded in the admin by the DSE extension. [AdminNeo](features/6.0/adminneo-database-manager.md).
- **Apache**: the web server that can run the installation together with **PHP-FPM**. [Deploying](guides/deploying.md).
- **attribute**: one field of a **content class**, typed by a **datatype**. [Content model](guides/content-model-and-editing.md).
- **audit channel**: one of the five hash-chained streams of the **audit trail** (`content`, `access`, `system`, `commerce`, `read`). [Audit event model](specifications/6.0/audit-event-model.md).
- **audit source**: a class an extension registers in `audit.ini [AuditSourceSettings] Sources[]` to show its own channel in the audit console (panel, links, charts, CSV columns). [Audit guide](bc/6.0/audit.md).
- **audit trail**: a tamper-evident log of security-relevant events (sign-ins, content changes, settings writes, cache clears). [Audit trail](features/6.0/audit-trail.md), [event model](specifications/6.0/audit-event-model.md).
- **autoload**: the generated class maps (`var/autoload`) that tell PHP where each class lives; regenerate with `php bin/php/ezpgenerateautoloads.php`. [Operating a site](guides/operating-a-site.md).

## B

- **background run (migration)**: a migration run, resume or rollback started in Setup > Migrations, which runs as a console process of its own as the signed-in user and goes on when the page is closed; its files are in `var/<site>/migration/jobs/`. [In the administration](help/migrations/in-the-administration.md#runs-started-here).
- **bc note** (behaviour change note): a page that says what changed in behaviour and what to check when you upgrade. [Behaviour changes, July and August 2026](bc/6.0/behaviour-changes-2026-07-08.md).
- **bcgooglesitemaps**: an extension that generates search engine **sitemaps** as a **cronjob**. [bcgooglesitemaps](features/6.0/extensions/bcgooglesitemaps.md).
- **bcwebsitestatistics**: an extension that sends page views and shop purchases to an analytics service. [bcwebsitestatistics](features/6.0/extensions/bcwebsitestatistics.md).
- **benchmark**: measuring an installation: page timings over HTTP, two servers back to back, the kernel in-process, and a comparison with a saved run (`exp:benchmark`). [Benchmark](features/6.0/benchmark.md).
- **block (layout)**: a unit of content placed in a **zone** of a **layout**. [Exponential Layouts](bc/6.0/LAYOUTS.md).
- **bridge**: see **legacy bridge**.
- **browser check**: a short task a browser solves by itself in a fraction of a second, without a puzzle, before the **request shield** lets a suspicious client, the login or the administration through; the browser then holds a pass cookie. [The request shield](features/6.0/request-shield.md#what-it-decides), [the library's explanation](https://github.com/cjw-network/request-shield/blob/main/docs/explained/browser-check.md).

## C

- **cache**: stored results that make pages faster; Exponential has many (content view, template, INI, HTTP, static, SQL query, response). [Cache control](bc/6.0/cache-console.md), [Operating a site](guides/operating-a-site.md).
- **cache block**: a template tag that caches the markup inside it; the Valkey variant is `{valkey-block}`. [Redis and Valkey caches](features/6.0/extensions/sevenx_valkey_cache.md).
- **cache_until**: the template operator (6.0.15) that says until when a page's output is true, `{cache_until( 'tomorrow' )}`, `{cache_until( $event_start )}`, `{cache_until( 0 )}` for "not at all"; the view cache, cache-blocks, the HTTP cache, the response headers, Velocity, a CDN and LiteSpeed keep the page no longer, the earliest call wins; `seconds_until` gives the seconds until such a time. [Pages that expire on time](features/6.0/cache-until.md), [Caching time-dependent content](guides/caching-time-dependent-content.md).
- **cache variant key (UI switch)**: the short key (`language-ger-DE`) that keeps caches built with a user's **UI switch** choice apart: `{cache-block}`, the content view cache and compiled templates; empty when nothing is chosen, so no cache name changes. [UI switch provider API](bc/6.0/ui-switch.md#the-cache-variant-key).
- **caption**: a safe point of an installation (the database dump, the `var/` storage, `settings/override`, the commits of the code) that `exp:upgrade` and every **migration** run take, and that a rollback restores. [Rollback and captions](guides/migrations-rollback-and-captions.md), [Upgrading with the console](guides/upgrading-with-the-console.md#captions).
- **changelog**: the release notes of a version, in Added, Updated, Removed and Renamed lines. [6.0.15](../changelogs/6.0/6.0.15.md), [extensions](../changelogs/extensions/README.md).
- **checksum guard**: the refusal of a **migration** recorded as done whose file has changed since; `--force --reason=<text>` accepts the change. [Migrations](guides/migrations.md#the-record).
- **chronicle**: the month by month story of the history. [History](history/README.md).
- **CI (continuous integration)**: the GitHub Actions workflows: `phpunit.yml` runs the PHPUnit suites on PHP 8.1 to 8.6, `quality.yml` checks syntax (also on PHP 8.0), the file manifest, commit messages, code style and PHPStan for every change. [Quality checks](features/6.0/quality-checks.md), [Continuous integration](specifications/6.0/continuous-integration.md).
- **cjw_newsletter**: a complete newsletter system. [cjw_newsletter](features/6.0/extensions/cjw_newsletter.md).
- **CLA (Contributor Licensing Agreement)**: the agreement with the Exponential Foundation and 7x that they require, signed once, before a code contribution to the core kernel (`se7enxweb/exponential`) is merged, however it is submitted (pull request, patch, issue, mail). By signing and submitting, the contributor assigns the copyright in the contribution to the Exponential Foundation and 7x, which become its owners, and gives up control over it: the Exponential Foundation and 7x may use, change, relicense and distribute it in any way, also under other licenses and in commercial products, without asking or paying the contributor, who cannot withdraw it or set conditions on it. Users' own custom extensions are not affected. [Copyright assignment (CLA)](../../CONTRIBUTING.md#copyright-assignment-cla).
- **class**: see **content class**.
- **classic**: see **admin**.
- **cluster (file cluster)**: file storage in the database or a shared store so several servers see the same files. [Operating a site](guides/operating-a-site.md).
- **collected information**: answers visitors submit through forms (contact, polls), stored per object and exportable. [bccie](features/6.0/extensions/bccie.md).
- **Composer**: the PHP package manager; the installation's `composer.json` decides which extensions arrive. [Default extension distribution](features/6.0/default-extension-distribution.md).
- **console**: the command `./console`, which finds and runs every command of an installation (`exp:`, `bin:`, `cron:`, `ext:`). [Console](bc/6.0/console.md).
- **consent log**: the record of every change of a person's e-mail preferences, with the time, the source, the exact text the person saw and the IP address; anonymised on erasure. [E-mail preferences](features/6.0/mail-preferences.md), [specification](specifications/6.0/mail-preferences.md).
- **content checks**: Setup > Unreferenced objects and Broken relations: the assets (images, files, media) below a node that nothing uses (to move to the trash), and visible content that refers to deleted, trashed, hidden or unpublished content. [The content checks](features/6.0/content-checks.md).
- **content class**: the definition of a kind of content (for example Article) as a list of **attributes**. [Content model](guides/content-model-and-editing.md).
- **content finder**: Setup > Content finder and a box below the content structure: find the content behind an id, a remote id, a URL alias, a page address or a file path, and act on it within your rights. [Content finder](features/6.0/content-finder.md).
- **content job**: a large remove, copy or move run in the background instead of one web request. [Content jobs](features/6.0/content-jobs.md).
- **content object**: one piece of content, an instance of a **content class**, with versions and translations; it appears in the tree through one or more **nodes**. [Content model](guides/content-model-and-editing.md).
- **content tree**: the hierarchy of **nodes** shown in the admin; node 1 is its root. [Content model](guides/content-model-and-editing.md).
- **content view cache**: the stored result of rendering a node's view; cleared by `exp:cache`. [Cache control](bc/6.0/cache-console.md).
- **coverage**: the generated proof that every change is accounted for in the documentation. [Coverage](history/coverage.md).
- **custom tag library**: the custom tags of rich text whose `content.ini` section has a `Label` (6.0.15): typed and validated attributes, nesting rules, aliases for old ids, a template per output (web, e-mail, print, feeds, APIs), schema.org data, search text, a consent facade for third-party content. [The custom tag library](features/6.0/custom-tag-library.md), [developer guide](guides/custom-tags-developer.md).
- **cron / cronjob part**: a scheduled maintenance task (`cron:<name>`, run by `runcronjobs.php`). [Cronjobs in the console](features/6.0/cronjobs-console.md), [Operating a site](guides/operating-a-site.md).

## D

- **database drivers**: MySQL and MariaDB, PostgreSQL, SQLite, MongoDB and Oracle. [SQLite](features/6.0/sqlite-database.md), [MongoDB](features/6.0/mongodb-database-support.md), [Oracle and SQLite](specifications/6.0/database-drivers-sqlite-oracle.md).
- **datatype**: the code that stores, validates, edits and shows one kind of **attribute** (text, image, relation, tags). [Datatype and input hardening](specifications/6.0/datatype-input-hardening.md).
- **deferred (upgrade step)**: the action a migration run reports for a kernel upgrade step of the stage `code`, `libraries` or `finish`, which it leaves to `exp:upgrade`. [Upgrade step or migration?](help/migrations/recipes/upgrade-step-or-migration.md).
- **design**: a set of templates, styles and images; the **siteaccess** chooses which designs are used. [Getting started](guides/getting-started.md).
- **design.ini**: the settings file that lists designs, stylesheets and scripts. [Multi-site INI overrides](features/6.0/multi-site-ini-overrides.md).
- **detect() (migration)**: the method of a PHP **migration** that asks the installation itself whether the change is in place (`done`, `pending`, `not-needed`), instead of the record. [PHP migrations](guides/migrations-php.md).
- **DFS**: the database file system flavour of the **cluster** handler. [Operating a site](guides/operating-a-site.md).
- **digest (notification)**: one e-mail that collects the notification messages of a day, a week or a month instead of one mail per change. [Notifications](features/6.0/notifications.md), [specification](specifications/6.0/notifications.md).
- **double opt-in**: switching a kind of e-mail on (newsletters, offers) or using a new address only after the link sent to the address is confirmed. [E-mail preferences](features/6.0/mail-preferences.md).
- **down() (migration)**: the method of a PHP **migration** that undoes its `up()`, run by `exp:migration:rollback <migration-id>`; a migration without one is taken back by its run's **caption**. [Writing a reversible down()](help/migrations/recipes/writing-a-reversible-down.md).
- **dry run (console)**: a run of a changing `exp:user` command without `--apply`: it lists what it would change and which checks fail, and changes nothing; `--dry-run` means the same. [User management from the console](help/user-management-from-the-console/README.md#three-rules-every-command-follows).
- **dry run (migration)**: `exp:migration:migrate` without `--apply`: every pending **migration** with what its `plan()` says it would change, nothing written. [Migrations](help/migrations/README.md).
- **DSE** (`sevenx_dse`): the Database Source Editor, which embeds **adminneo** in the admin. [sevenx_dse](features/6.0/extensions/sevenx_dse.md).
- **DXP skeleton**: a starter project for the Symfony based platform. [Platform DXP skeleton](features/6.0/platform-dxp-skeleton.md).

## E

- **e-mail preferences**: the page where each person turns each optional kind of e-mail on or off, sees the history and downloads the data (`/mailpreferences/settings`). [User's guide](features/6.0/mail-preferences.md), [administrator's guide](guides/mail-preferences-administrator.md), [law checklist](specifications/6.0/mail-preferences-compliance.md).
- **enforce mode**: the mode in which the **request shield** carries out its decisions (refuse, browser check); the shipped rules enforce as installed. See also **monitor mode**. [Monitor and enforce](help/request-shield/monitor-and-enforce.md).
- **engine (web server engine)**: the program that serves the site: `php` (built-in server), `qbix` (**Velocity**) or `frankenphp`. [Velocity engines](bc/6.0/velocity-engines.md).
- **engine.phar**: the archive of `kernel/`, `lib/` and `autoload/` that Velocity can load. [Engine archive](bc/6.0/phar.md).
- **environment (migration)**: the name of an installation's stage (`development`, `test`, `staging`, `production`) from `site.ini [AdminEnvironment] Level` or `EXP_ENV`; a **migration**'s header line `environments:` limits it to some. [Per-environment migrations](help/migrations/recipes/per-environment-migrations.md).
- **Exp Debug bar**: a bar on pages that shows queries, time and template information to administrators. [Exp Debug bar](features/6.0/exp-debug-bar.md).
- **exp (prefix)**: a code prefix 7x uses strategically, with intent, to build the Exponential brand and to assign ownership of an extension or solution to the Exponential project and the Exponential Foundation (`explayouts`, `expai`, `expHelpAudience`); new kernel code uses it. [Naming prefixes: sevenx and exp](standards/naming-prefixes-sevenx-and-exp.md).
- **exp-user/1**: the schema of the JSON output (`--format=json`) of the `exp:user` commands; keys are only ever added. [exp:user JSON output](specifications/6.0/exp-user-json-output.md).
- **exp:** the prefix of the console commands that run `bin/php/*.php` scripts. [Console](bc/6.0/console.md).
- **exp:about**: the **system card** plus the project: what Exponential is, the license, links, how to contribute. [The system card](features/6.0/system-card.md#expabout-the-card-and-the-project).
- **exp:expfetch**: the console command that draws the **system card**: the Exponential "e" next to the facts of the installation, its engine and its machine, with health hints. [The system card](features/6.0/system-card.md).
- **exp:info**: the **system card** plus an inventory: extensions and versions, siteaccesses, settings, cronjobs, caches, help coverage. [The system card](features/6.0/system-card.md#expinfo-the-card-and-an-inventory).
- **exp:ini**: the command that reads and writes **INI** settings in every scope. [exp:ini](features/6.0/exp-ini-command.md).
- **exp:user**: the console commands that manage user accounts, groups, roles, sessions and two-step sign-in, as the administration does. [User management from the console](help/user-management-from-the-console/README.md).
- **exp_enhanced_link**: the extension that provides the enhanced link field type. [exp_enhanced_link](features/6.0/extensions/exp_enhanced_link.md).
- **Exponential Components**: Exponential's fork of the **Zeta Components**, the PHP libraries the kernel is built on (`ezcMail`, `ezcArchive`, `ezcWebdavServer` ...), one Composer package each (`se7enxweb/expcomponents-<name>`), Apache License 2.0, required by the kernel since 6.0.15; each fork replaces its `zetacomponents/<name>` package and keeps the class names. [Exponential Components](features/6.0/expcomponents.md), [upgrade notes](bc/6.0/expcomponents.md), [packages](specifications/6.0/expcomponents-packages.md), [contributing](guides/contributing-to-expcomponents.md).
- **expContentWriter**: the kernel class (6.0.15) that creates, updates and removes content from plain values (rich text as HTML, files as public web addresses, everything else as text) and publishes through the content/publish operation; the REST API writes through it. [expContentWriter](features/6.0/content-writer.md), [Writing content from PHP](guides/writing-content-from-php.md).
- **explayouts**: the extensions that bring layouts, blocks, zones and rules to the admin. [Exponential Layouts](bc/6.0/LAYOUTS.md), [explayouts_ui](features/6.0/extensions/explayouts_ui.md), [API specification](specifications/6.0/explayouts-ui-api.md).
- **Exponential Intelligence** (expai): the writing assistant of the administration interface; it writes drafts as the editor, with the editor's permissions, and never publishes on its own. [expai](features/6.0/extensions/expai.md), [README](../README.md#exponential-intelligence-new).
- **Exponential Platform**: the Symfony based product line (`bin/console`, `exponential:*` commands) that can run Exponential 6 through the **legacy bridge**. [Platform package map](specifications/6.0/platform-package-map.md), [command names](specifications/6.0/platform-console-commands.md).
- **expqueue**: the job queue extension: priority classes, fair scheduling, retries and a dead letter, run by cron or a systemd worker, Setup > Job queue. [expqueue](features/6.0/extensions/expqueue.md).
- **expservices**: the library of remote services built from **ezjscore** server functions. [Remote services](features/6.0/remote-services-expservices.md), [specification](specifications/6.0/expservices.md).
- **expui** (Exponential UI): the JavaScript component layer (`exp::*`) that replaced YUI in the admin. [jQuery 4 and YUI removal](features/6.0/jquery4-and-yui-removal.md).
- **extension**: a folder under `extension/` that adds settings, classes, modules, templates or designs; activated in `ActiveExtensions`. [Extension list](features/6.0/extension-list-and-downloads.md), [loading order](features/6.0/extension-loading-order.md).
- **extension metadata**: version, license and website of an extension, read by the about page. [Extension metadata](specifications/6.0/extension-metadata.md).
- **eZ Components**: the original name of the PHP libraries with `ezc` class names, developed by eZ Systems from 2005 under the New BSD license and needed beside the code by eZ Publish 4.x, the discontinued product Exponential grew from; continued as the **Zeta Components** and, since 6.0.15, as **Exponential Components**. [Exponential Components history](features/6.0/expcomponents.md#history-ez-components-zeta-components-exponential-components), [migrating from 4.x](install/14-migrating-from-4x.md).
- **ezautosave**: automatic saving of the draft in the edit form. [ezautosave](features/6.0/extensions/ezautosave.md).
- **ezdemo**: the demo website of Exponential. [ezdemo](features/6.0/extensions/ezdemo.md).
- **ezflow**: the page builder of the classic design (a page datatype with zones and blocks). [ezflow](features/6.0/extensions/ezflow.md).
- **ezformtoken**: the kernel extension that protects forms with a token; see **form token**. [Form expired page](features/6.0/form-expired-page.md).
- **ezgmaplocation**: a datatype for latitude and longitude. [ezgmaplocation](features/6.0/extensions/ezgmaplocation.md).
- **ezie**: the image editor inside the edit form. [ezie](features/6.0/extensions/ezie.md).
- **ezjscore**: the JavaScript foundation: packs scripts and styles, loads jQuery, hosts server functions. [ezjscore](features/6.0/extensions/ezjscore.md).
- **ezmbpaex**: password expiry rules. [ezmbpaex](features/6.0/extensions/ezmbpaex.md).
- **ezmultiupload**: upload many files at once into folders and galleries. [ezmultiupload](features/6.0/extensions/ezmultiupload.md).
- **ezodf**: import and export of OpenDocument text. [ezodf](features/6.0/extensions/ezodf.md).
- **ezoe**: the online rich text editor (TinyMCE 3 and TinyMCE 8). [ezoe](features/6.0/extensions/ezoe.md), [TinyMCE 8](features/6.0/online-editor-tinymce8.md).
- **ezpaypal**: the PayPal payment gateway. [ezpaypal](features/6.0/extensions/ezpaypal.md).
- **ezpkg**: the package archive format (`.ezpkg`) holding content, classes, templates and files. [ezpm](features/6.0/ezpm-package-manager-cli.md), [Package compare and import](features/6.0/package-compare-and-import.md).
- **ezpm** (command): the package manager on the command line (`ezpm.php`). [ezpm](features/6.0/ezpm-package-manager-cli.md). Not to be confused with the **ezpm extension**, which provides private messages: [ezpm extension](features/6.0/extensions/ezpm.md).
- **ezprestapi**: the REST API extension that serves REST API v1 and v2 (reads at both; create, update and delete at v2, through the kernel's **expContentWriter** since 1.2.9) for remote content updates; it replaces the deprecated **ezprestapiprovider**. [ezprestapi](features/6.0/extensions/ezprestapi.md), [REST API v1 and v2](guides/rest-api-v1-and-v2.md).
- **ezstarrating**: a star rating datatype. [ezstarrating](features/6.0/extensions/ezstarrating.md).
- **eztags**: a tag datatype with a managed tag tree. [eztags](features/6.0/extensions/eztags.md).
- **ezupdate**: the package and update checker of an installation. [ezupdate](features/6.0/extensions/ezupdate.md).
- **ezwebin**: the classic ready-made website. [ezwebin](features/6.0/extensions/ezwebin.md).
- **ezwt**: the website toolbar editors see on the public site. [ezwt](features/6.0/extensions/ezwt.md).
- **ezxmlexport**: scheduled XML export with FTP delivery. [ezxmlexport](features/6.0/extensions/ezxmlexport.md).

## F

- **feature page**: a how-to page for one user-facing feature, with settings, examples and limits. [Features](features/6.0/extensions/README.md).
- **fetch function**: a template function that reads content or system data (`fetch('content','list',...)`). [Content model](guides/content-model-and-editing.md).
- **file consistency check**: Setup > Upgrade check, which compares installed files with the shipped checksums. [File consistency check](features/6.0/file-consistency-check.md).
- **form token**: the hidden value that protects a form against cross-site request forgery. [Form expired page](features/6.0/form-expired-page.md).
- **FrankenPHP**: a production-ready web engine (Caddy with PHP built in), selectable beside **Velocity**. [FrankenPHP](bc/6.0/frankenphp.md).

## G

- **git_manager**: web admin tools for the Git side of an installation. [git_manager](features/6.0/extensions/git_manager.md).
- **GraphQL**: a query language for APIs in which the client names exactly the fields it wants; the kernel answers it at `/api/graphql`, with a schema generated from the content classes and the user's policies always applied. [The GraphQL API](features/6.0/graphql.md).
- **guide**: a tutorial that gets you a working result in minutes. [Guides](guides/README.md).

## H

- **hCaptcha**: a captcha datatype. [hcaptcha](features/6.0/extensions/hcaptcha.md).
- **hook**: a point where the kernel calls an extension if its class exists, for example the Valkey cache hooks. [Redis and Valkey caches](features/6.0/extensions/sevenx_valkey_cache.md).
- **HTTP cache (role-aware)**: whole rendered pages kept per permission context and served before the kernel starts. [Role-aware HTTP cache](bc/6.0/httpcache.md), [HTTP caching](bc/6.0/http-caching.md).
- **HTTP/2**: the protocol Velocity speaks over TLS. [HTTP/2 and cache warming](bc/6.0/http2-and-cache-warming.md), [specification](specifications/6.0/velocity-http2-and-security.md).

## I

- **image alias made on demand**: since 6.0.15 a template only computes a missing image alias (address, size), and the alias is made when the browser asks for it, by `content/image` or `index_image.php`, with a placeholder meanwhile; `image.ini [AliasSettings] AliasGeneration=render` goes back to converting while the page renders. [Image aliases made on demand](features/6.0/image-aliases-on-demand.md)
- **INI file**: a settings file (`site.ini`, `content.ini`, ...) in blocks of `Key=Value`; read in order, a later file winning: defaults, siteaccess, extensions, override. [INI override placements](specifications/6.0/ini-override-placements.md), [exp:ini](features/6.0/exp-ini-command.md).
- **install type**: a named installer of **Exponential Platform** (`exponential-oss`, `ibexa-oss`, `exponential-media`, `exponential-cjw`) run by `exponential:install <type>`. [Platform SQLite installer](specifications/6.0/platform-sqlite-installer.md).
- **installation name**: the name shown on non-production pages so staging is never taken for production. [Installation name](features/6.0/installation-name-in-pages.md).
- **installer / install**: `./console exp:install --apply` installs a whole site in one command. [Install in one command](features/6.0/install-in-one-command.md).
- **interface language**: the language the administration itself is shown in, chosen per user in the right toolbar (policy `uiswitch/language`); it sets the locale for that user's requests and never changes the content languages. [Interface language](features/6.0/ui-switch.md), [settings](guides/ui-switch-settings.md).

## J

- **job queue**: see **expqueue**; for large content operations see **content job**.
- **jQuery 4**: the JavaScript library of the admin since October 2026; admin4 and admin4l load it only on the pages that request it (23 October 2026). [jQuery 4 and YUI removal](features/6.0/jquery4-and-yui-removal.md).

## K

- **kernel**: the core code in `kernel/` and `lib/` that every installation runs. [Rebranding to Exponential](features/6.0/rebranding-to-exponential.md).
- **Kickstarter**: the installer that answers the setup wizard from `kickstart.ini`. [Kickstarter](features/6.0/kickstarter-cli.md), [reference](bc/6.0/kickstartercli.md).

## L

- **layout (Exponential Layouts)**: a page structure made of **zones** that hold **blocks**, chosen by **rules**. [Exponential Layouts](bc/6.0/LAYOUTS.md).
- **ledger**: the complete record of every commit of every repository. [Ledger](history/ledger/README.md).
- **legacy bridge**: the package that runs Exponential 6 inside the Symfony platform. [Legacy bridge](features/6.0/legacy-bridge.md), [specification](specifications/6.0/legacy-bridge-bundle.md).
- **loading order**: the order in which active **extensions** are read; later wins. [Extension loading order](features/6.0/extension-loading-order.md).
- **location**: another word for a **node**. [Content model](guides/content-model-and-editing.md).
- **log viewer**: Setup > Log files (`setup/logs`) and `./console exp:logs`: the log files followed live, searched with their rotations, masked by default, cross-referenced by request and error reference. [The log viewer](features/6.0/log-viewer.md).

## M

- **mail category**: the kind a mail belongs to (`content`, `newsletter`, `security`, ...), declared with `eZMail::setCategory()`; essential categories are always sent, optional ones only to people who turned them on. [Developer's guide](guides/mail-preferences-developer.md).
- **mail gate**: the check in `eZMailTransport::send()` that every mail passes: it blocks optional mail people did not ask for and adds the footer and the unsubscribe headers. [Specification](specifications/6.0/mail-preferences.md).
- **maintenance mode**: takes the site offline with a notice (`exp:maintenance on|off|status`). [Maintenance mode](features/6.0/maintenance-mode.md).
- **migrating a site**: moving a whole installation to another server, engine or release, or bringing content in from another system; not the same as a **migration**. [Migrations versus migrating a site](help/migrations/migrations-versus-migrating-a-site.md), [Migrating to and from Exponential](install/migration/README.md).
- **migration**: a change to an installation (a table, content, a role, a setting) in a file `YYYYMMDDHHMMSS_name.php` under version control, applied once to every installation of a site in the same order (`exp:migration:migrate`); not the same as **migrating a site**. [Migrations](help/migrations/README.md), [the guide](guides/migrations.md), [the tutorial](guides/migrations-tutorial.md).
- **migration source**: where a **migration** comes from: `site` (`migrations/`), `extension:<name>` (an active extension's `migrations/`), `package:<name>` (an installed package) or `kernel` (the upgrade steps of `exp:upgrade`). [Migrations in an extension or a package](help/migrations/recipes/migrations-in-an-extension-or-package.md).
- **migrations repository**: the git repository (the site's own, or a separate one) a **migration run** commits its status file and run log to, tags and pushes. [The migrations repository](guides/migrations-repositories.md).
- **module**: a set of **views** behind a URL such as `content/view`; extensions can add or override modules. [Extension module override](features/6.0/extension-module-override.md).
- **MongoDB**: a supported database. [MongoDB](features/6.0/mongodb-database-support.md).
- **monitor mode**: the mode in which the **request shield** logs every decision as it would be taken (`monitor-reject`, `monitor-challenge`) and refuses nobody; for watching a site with unusual addresses before **enforce mode**. [Monitor and enforce](help/request-shield/monitor-and-enforce.md).
- **multi-node edit**: editing several items in one form. [Editing several items at once](bc/6.0/multi-node-edit.md).
- **multisite package**: the site package that `exp:install` installs by default (`sevenx_multisite`). [Install in one command](features/6.0/install-in-one-command.md).

## N

- **Nexus**: the starter projects of the Symfony based platform. [Platform Nexus starter](features/6.0/platform-nexus-starter.md).
- **ngclasslist**: a datatype that stores a list of content classes. [ngclasslist](features/6.0/extensions/ngclasslist.md).
- **ngsymfonytools**: lets legacy templates include Twig templates and run Symfony code. [ngsymfonytools](features/6.0/extensions/ngsymfonytools.md).
- **node**: one place of a **content object** in the **content tree**; has an id, a parent, a sort order and a visibility. [Content model](guides/content-model-and-editing.md).
- **notification**: an e-mail that tells a user that followed content changed or that a collaboration item needs attention; made from an event by a handler when the notification cronjob runs. [Notifications](features/6.0/notifications.md), [administrator's guide](guides/notifications-administrator.md), [specification](specifications/6.0/notifications.md).
- **nxc_powercontent**: an extension that extends how code creates, updates and removes content; the REST API no longer needs it since ezprestapi 1.2.9, the kernel's **expContentWriter** does these writes. [nxc_powercontent](features/6.0/extensions/nxc_powercontent.md), [upgrade notes](bc/6.0/content-writer-and-rest-writes.md).

## O

- **one-click unsubscribe**: the link at the end of optional mail and the `List-Unsubscribe` and `List-Unsubscribe-Post` headers of RFC 8058, which let a mail program unsubscribe without a page. [E-mail preferences](features/6.0/mail-preferences.md).
- **OPcache**: PHP's compiled code cache; Velocity keeps rewritten cache files in it. [Opcode cache and profile](features/6.0/velocity-opcode-cache-and-profile.md).
- **operator (template)**: a function applied with a pipe (`$text|wash`). [String template operators](features/6.0/string-template-operators.md), [role and policy operators](features/6.0/role-and-policy-template-operators.md), [owsimpleoperator](features/6.0/extensions/owsimpleoperator.md), [swark](features/6.0/extensions/swark.md).
- **OPML**: a list of feeds, exportable from the RSS module. [OPML exports](bc/6.0/opml.md).
- **Oracle**: a supported database, through the `ezoracle` extension; install with `./console exp:install --apply --db=oracle`. [Database drivers and installers](specifications/6.0/database-drivers-2026-09.md#oracle).
- **orphan (migration)**: a **migration** the record calls done whose file is gone (deleted or renamed); listed by the status, harmless. [When a migration fails](help/migrations/when-a-migration-fails.md).
- **override**: a rule that says "for this class, node or section use this template instead of the default", kept in `override.ini`. [Template editor](features/6.0/template-editor-overrides.md), [override order](features/6.0/template-override-ordering.md).

## P

- **package**: a set of content, classes and design that can be exported and installed, in the classic XML or the JSON format, validated on upload and installable in the background or as drafts; also a Composer package. [Packages](guides/packages.md), [JSON package format](bc/6.0/package-json-format.md), [ezpm](features/6.0/ezpm-package-manager-cli.md), [Platform package map](specifications/6.0/platform-package-map.md).
- **page layout** (`pagelayout.tpl`): the outer template that wraps every page. [Templates and design](guides/templates-and-design.md).
- **pending registration**: an account whose registration is not finished: it waits for the e-mail address to be confirmed, for an administrator, or for an approval item (`exp:user:pending`). [Approve registrations](help/user-management-from-the-console/approve-registrations.md).
- **phar**: see **engine.phar**.
- **PHP-FPM**: the PHP process manager that serves the site behind **Apache**. Reload the one that serves your site after a PHP change. [Deploying](guides/deploying.md).
- **placement (INI)**: the name of the place a setting's value came from (`default`, `override`, `extension:<ext>`, `siteaccess`, ...). [INI override placements](specifications/6.0/ini-override-placements.md).
- **policy**: one permission (module, function, limitation) inside a **role**. [Roles and policies in order](features/6.0/role-policy-order.md).
- **PostgreSQL**: a supported database. [Install in one command](features/6.0/install-in-one-command.md).
- **preload**: requesting every published page so no visitor pays for a render (`exp:preload`, `exp:warm`, Setup > Preload). [Preload view](features/6.0/preload-sites-view.md), [Preloader](bc/6.0/preload.md).
- **protected account**: an account the `exp:user` commands never disable or remove: the anonymous user, the `UserCreatorID` user, the administrator account (id 14 or the login `admin`), the user who acts and the last enabled administrator. [Protected accounts](help/user-management-from-the-console/disable-enable-and-remove-accounts.md#protected-accounts).

## Q

- **Q settings**: the Velocity engine's own settings, JSON under the `Q` key; from Exponential they are normally set through `settings/velocity.ini`. [Velocity engine settings](specifications/6.0/velocity-engine-settings.md).
- **Q shell**: the drop-down console in the Velocity control panel. [Q shell](features/6.0/velocity-q-shell.md).
- **qbix**: the engine name of **Velocity** inside Exponential's settings and the upstream project it is based on. [Velocity engines](bc/6.0/velocity-engines.md).
- **query cache (SQL)**: answers repeated `SELECT` queries without asking the database until a write makes them stale. [SQL query cache](bc/6.0/sql-query-cache.md).
- **query-string redirect**: a redirect of an old address with a query, such as `/index.php?id=12`, matched on the path and the query (in any order of its parameters) before the URL aliases and wildcards; made by importing a **URL map**. [Importing and exporting URL maps](features/6.0/url-map-import-export.md#query-string-redirects).

## R

- **RAD** (rapid application development): the extension points that let code add operators, views, commands and datatypes without editing the kernel. [RAD tools](features/6.0/rad-tools.md), [extension points](bc/6.0/rad-extension-points.md), [extension surface](bc/6.0/rad-extension-surface.md).
- **reCAPTCHA**: a captcha datatype. [recaptcha](features/6.0/extensions/recaptcha.md).
- **recipe**: a Symfony Flex recipe that configures a package when it is installed. [sevenx-recipes](features/6.0/extensions/sevenx-recipes.md).
- **Redis / Valkey**: servers that can hold the content view and INI caches. [Redis and Valkey caches](features/6.0/extensions/sevenx_valkey_cache.md).
- **registry (rad.ini)**: a list an extension reads from its own settings or code (event listeners, cronjob parts, audit sources, editor engines), declared in `rad.ini` so Setup > RAD counts and checks its entries. [RAD extension surface](bc/6.0/rad-extension-surface.md).
- **repair page**: the page that explains missing libraries and lets an administrator repair them. [Repair from the browser](features/6.0/repair-from-the-browser.md), [Repair](bc/6.0/repair.md).
- **request rule**: a rule in `requestrules.ini` that allows or refuses a request by module, view and URL. [Request rules](features/6.0/request-rules.md), [securing content/view/full](bc/6.0/view_full_security.md).
- **request shield** (exp_request_shield): a small web application firewall in front of the site that decides every request before the kernel starts, under PHP-FPM and Velocity alike: it refuses scanners, floods, stray form posts and system URLs and asks for a **browser check**; Setup > Request shield shows it. The library request-shield 0.4.0 (MIT) bundled in an extension under GPL-2.0-or-later. [The request shield](features/6.0/request-shield.md), [guide](guides/request-shield.md).
- **requires (migration)**: the header line of a **migration** that names the migrations, upgrade steps or `extension:<name>` it must run after. [Team workflow with git](help/migrations/recipes/team-workflow-with-git.md), [the file format](specifications/6.0/migration-file-format.md#the-header).
- **response cache (Velocity)**: the server's cache of rendered pages. [Response cache](features/6.0/velocity-response-cache.md).
- **role**: a named set of **policies** assigned to users and groups. [Roles and policies in order](features/6.0/role-policy-order.md); its users and groups: [role assignment paging](features/6.0/role-assignment-paging.md).
- **rollback (migration)**: taking migrations back: a run by restoring its pre **caption**, one migration with its `down()`, or any caption for experts (`exp:migration:rollback`). [Rollback and captions](guides/migrations-rollback-and-captions.md).
- **RSS**: feeds exported and imported by the RSS module; see also **syndication**. [RSS, podcast and feed list](features/6.0/rss-podcast-and-feed-list.md).
- **rule file**: a plain text file that configures the **request shield**: rules with IDs, settings (`set mode`, `set log`), host names and `expect` examples; the site's main file is `settings/request-shield/request-shield.rules`. [The rules](help/request-shield/the-rules.md), [the library's reference](https://github.com/cjw-network/request-shield/blob/main/docs/reference/rule-files.md).
- **run log (migration)**: `migrations/runs/<run-id>.log`, one line per event of a **migration run**, cleaned of secrets and e-mail addresses, committed to the **migrations repository**. [The audit trail of runs](help/migrations/recipes/the-audit-trail-of-runs.md).
- **run (migration run)**: one call of `exp:migration:migrate --apply`, with its own run id (`YYYYMMDD-HHMMSS-<6 hex>`), captions, log, commit and tag; recorded in `exp_migration_run`. [Migrations](guides/migrations.md#the-record).
- **run lock**: the installation lock `var/<site>/upgrade.lock` that `exp:upgrade` and every **migration run** hold while they write, so only one writes at a time. [Migrations](guides/migrations.md#the-run-lock-and-the-user).
- **runnable**: the class behind a command, cronjob part or module view (`Exponential\Runnable\*`); can be replaced or listened to through `[RunnableSettings]`. [Commands, cronjob parts and views as classes](specifications/6.0/runnable-commands-cronjobs-views.md).

## S

- **section**: a label on content that selects a design and permissions. [Content model](guides/content-model-and-editing.md).
- **security defaults**: the settings that make a default installation safe without extra work (security headers, session cookie, login, served files, caching). [Security defaults](specifications/6.0/security-defaults-2026-09.md), [datatype and input hardening](specifications/6.0/datatype-input-hardening.md).
- **seed data**: the tables and content a new installation starts with. [Installer logs and seed data](specifications/6.0/installer-logs-and-seed-data.md).
- **setup wizard**: the browser installer. [Setup wizard](features/6.0/setup-wizard-and-editor-siteaccess.md).
- **sevenx**: 7x's official public PHP code prefix (`sevenx_dse`, `sevenx_valkey_cache`). "7x" itself cannot be a prefix because a class or identifier cannot start with a digit; extensions and classes from 7x use `sevenx` or `exp`, as 7x needs. **7x** is the company that leads Exponential. [Naming prefixes: sevenx and exp](standards/naming-prefixes-sevenx-and-exp.md).
- **shared layout**: a **layout** that exists to be borrowed: a zone of another layout is linked to one of its zones and renders its blocks, so a header or footer is built once. [Shared layouts and linked zones](bc/6.0/LAYOUTS.md#shared-layouts-and-linked-zones).
- **simulation (migration)**: `exp:migration:dry-run --simulate`: the pending **migrations** run for real in a transaction that is rolled back, with `--diff` showing what changed; PostgreSQL and SQLite only. [Testing migrations](help/migrations/recipes/testing-migrations.md).
- **site package**: the content and design set installed at setup. [Clean install defaults](features/6.0/clean-install-defaults.md).
- **siteaccess**: one way of reaching the site (by URL, host or port) with its own settings and design, such as `site` and `admin`. [Getting started](guides/getting-started.md), [Multi-site INI overrides](features/6.0/multi-site-ini-overrides.md).
- **Smaller changes**: the section of a chronicle page that lists changes without a story of their own. [History](history/README.md).
- **Smarty templates**: templates in Smarty 5 (`.stpl`), rendered by the kernel next to `.tpl` and `.twig`. [Smarty templates](features/6.0/smarty-templates.md).
- **Solr**: the search server controlled by `exp:solr`. [Web server and Solr commands](features/6.0/web-server-and-solr-commands.md).
- **specification**: a reference page for a subsystem: data model, classes, settings, APIs. [Specifications](specifications/6.0/README.md).
- **SQLite**: the database in one file; the default of `exp:install`. [SQLite](features/6.0/sqlite-database.md), [driver specification](specifications/6.0/sqlite3-database-driver.md).
- **state (object state)**: a label from an object state group, for example the lock state "Not locked", that policies can test; not the same as the status of a **version** (draft, published). [Installer seed data](specifications/6.0/installer-logs-and-seed-data.md).
- **static cache**: pages written to files and served without PHP. [Static cache generator](features/6.0/static-cache-generator.md), [defaults](bc/6.0/static-cache-defaults.md).
- **static publishing**: a site built as a folder of plain files and published to a repository, for GitHub Pages or any other static host; set up and run in Setup > Static publishing or with `exp:static:*`. Each place is a **target**, each publish a tag `static/<target>/<n>`. [Static publishing](help/static-publishing/README.md), [feature](features/6.0/static-publishing.md).
- **status file (migrations)**: `migrations/status/<environment>.json`, the record of one environment's **migrations** mirrored into git after every run. [Pushing tags](help/migrations/recipes/pushing-tags.md), [the file format](specifications/6.0/migration-file-format.md#the-status-file).
- **suppression list**: the addresses that get no optional e-mail (bounces, complaints, requests), stored only as salted hashes (`exp:mail:suppression`). [Administrator's guide](guides/mail-preferences-administrator.md).
- **swark**: an extension with many template operators and workflow events. [swark](features/6.0/extensions/swark.md).
- **syndication**: the extension for export and import feeds. [syndication](features/6.0/extensions/syndication.md), [specification](specifications/6.0/syndication.md).
- **system card**: what `exp:expfetch`, `exp:info` and `exp:about` show, and the name of their code (`expSysCard*`, `syscard.ini`): facts from **providers**, health hints, themes and logos. [The system card](features/6.0/system-card.md).

## T

- **template**: a `.tpl` file in Exponential's template language; resolved by design and **overrides**. [Template path comments](features/6.0/template-path-comments.md).
- **template engine**: one of the three languages a template can be written in: Exponential templates (`.tpl`), Smarty (`.stpl`) or Twig (`.twig`); chosen by the file ending, mixed freely in one design. [The three template engines compared](guides/template-engines.md), [Templates side by side](help/template-language/tpl-twig-smarty-side-by-side.md).
- **template path comments**: `START` and `STOP` comments naming each template in the page source. [Template path comments](features/6.0/template-path-comments.md).
- **temporary redirect**: a redirect that answers 302, 303 or 307, so search engines keep the old address; the kinds `redirect-temporary` and `wildcard-forward-temporary` of a **URL map**. [Importing and exporting URL maps](features/6.0/url-map-import-export.md#kinds-and-statuses).
- **test suite**: the PHPUnit suites of `phpunit.xml`, run with `php vendor/bin/phpunit`. [Continuous integration and the test suite](specifications/6.0/continuous-integration.md).
- **TinyMCE**: the editor engine behind **ezoe**, in versions 3 and 8. [TinyMCE 8](features/6.0/online-editor-tinymce8.md).
- **translation**: a language version of a content object, or a language file of the interface. [Translations and languages](features/6.0/translations-and-languages.md).
- **trash**: where removed objects wait to be restored or purged. [Trash](features/6.0/trash-who-and-where.md).
- **Twig templates**: templates in Twig 3 (`.twig`, `.html.twig`), rendered by the kernel next to `.tpl` and `.stpl` with every operator, fetch function and template function, in a sandbox that is on by default. [Twig templates](features/6.0/twig-templates.md), [Writing Twig-native templates](guides/twig-templates-native.md), [Speed of the three template engines](guides/template-engines-speed.md).
- **two-factor authentication**: a second proof at sign-in, with OAuth social login. [sevenx_authentication_2fa](features/6.0/extensions/sevenx_authentication_2fa.md).

## U

- **UI switch**: the framework behind the *Interface* box of the administration's right toolbar: a signed-in user's choices for the interface itself (the **interface language** first), kept in the session per siteaccess and applied early in every request. [Interface language](features/6.0/ui-switch.md), [settings](guides/ui-switch-settings.md).
- **UI switch provider**: a class that offers one choice of the **UI switch** (`expUISwitchProviderInterface`, usually extending `expUISwitchProvider`), named in `uiswitch.ini [UISwitchSettings] ProviderList[]` and guarded by the policy `uiswitch/<identifier>`. [UI switch provider API](bc/6.0/ui-switch.md).
- **URL alias**: a readable address mapped to a node; `exp:updateniceurls` rebuilds them. [Content model](guides/content-model-and-editing.md).
- **URL map**: a file (CSV, JSON, `.xlsx`, `.ods`, Apache or nginx rules) that lists old addresses and where each one goes; imported into the URL translator, the wildcards and the redirects as one batch that can be undone, and exported again. [Importing and exporting URL maps](features/6.0/url-map-import-export.md), [Migrating URLs](help/migrating-urls.md).
- **uwebserver**: a small C web server shipped with Velocity, used for static files and benchmarks. [uwebserver](features/6.0/velocity-uwebserver.md).

## V

- **Valkey**: see **Redis / Valkey**.
- **Vector**: the workspace of threads of **Exponential Intelligence** (`expai/vector`): scope, plan and write modes, staged review, parallel runs and checkpoints. [expai](features/6.0/extensions/expai.md).
- **Velocity**: the PHP application server bundled with Exponential, run with `exp:velocity`, recommended for every stage. [Velocity web server](features/6.0/velocity-web-server.md), [persistent workers](features/6.0/velocity-persistent-worker-server.md), [control panel](features/6.0/velocity-control-panel.md), [engine settings](specifications/6.0/velocity-engine-settings.md), [chronicle](history/velocity/README.md).
- **version (content)**: one saved state of a content object (draft, published, archived). [Content model](guides/content-model-and-editing.md).
- **view**: a function of a **module** reached by a URL; also the way a node is rendered (full, line, embed). [Module views as classes](specifications/6.0/runnable-commands-cronjobs-views.md), [Templates and design](guides/templates-and-design.md).

## W

- **warm-up**: preparing the Velocity parent process before it forks its workers; also the same word for **preload**. [Velocity worker pool](specifications/6.0/velocity-worker-pool.md).
- **WebSocket**: a long-lived connection between browser and server, supported by Velocity. [WebSockets and events](features/6.0/velocity-websockets-and-events.md).
- **worker**: one long-lived PHP process of Velocity that answers many requests. [Velocity worker pool](specifications/6.0/velocity-worker-pool.md).

## X

- **xrowextract**: an extension that exports and packages content on schedules. [xrowextract](features/6.0/extensions/xrowextract.md), [specification](specifications/6.0/xrowextract.md).
- **xrowmetadata**: a meta data attribute for page title and keywords. [xrowmetadata](features/6.0/extensions/xrowmetadata.md).

## Y

- **YUI**: the old JavaScript library, removed in October 2026. [YUI removal](bc/6.0/yui-removal.md).

## Z

- **Zeta Components**: the continuation of the **eZ Components** under the Apache License 2.0, first in the Apache Software Foundation's incubator (Apache Zeta Components), then as an independent project (`zetacomponents/*` on Packagist); the kernel's libraries up to 6.0.14, forked as **Exponential Components** since 6.0.15. [Exponential Components](features/6.0/expcomponents.md).
- **zygote**: a helper process of **Velocity** that forks new **workers** so they inherit no visitor connections. [Velocity worker pool](specifications/6.0/velocity-worker-pool.md).

**Demo mode** - The state of an installation whose processes have the environment variable `EXP_DEMO_MODE=1`: a public demo. Administrator passwords cannot be changed or reset, the installers accept the published demo password, and the administration shows a banner. Never on a real site. [Demo mode](bc/6.0/demo-mode.md).

## Related pages

- [Guides: the learning path](guides/README.md)
- [History](history/README.md) and [coverage](history/coverage.md)
- [Install in one command](features/6.0/install-in-one-command.md)
- [Specifications](specifications/6.0/README.md): the reference pages
