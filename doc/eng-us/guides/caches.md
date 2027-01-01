# Caches: what each one holds and how to clear it

This guide explains the administration page **Setup > Caches** (`/setup/cache`): the caches of an installation in
groups, what each holds, how big it is, when it was last cleared, what clearing it reaches on Apache with PHP-FPM
and on Exponential Velocity, and the commands that do the same from a shell.

It is written for administrators. Everything below was checked against the code (`kernel/classes/expcachecatalogue.php`,
`kernel/classes/expcachemanager.php`, `kernel/private/classes/views/setup/cache.php`) and tried on the
demonstration server on 6 October 2026, clearing only the template block cache and the image
aliases.

[Guides](README.md) · Related guides: [System information](system-information.md),
[Operating a site](operating-a-site.md), [Preloading caches](preloading-caches.md), [Deploying](deploying.md)

## In short

- **Setup > Caches** needs the `setup/managecache` policy. Every button posts the form with its form token; a post
  without it is refused.
- The page lists every cache in six groups: **Content and views**, **Templates**, **INI and settings**, **Images**,
  **Pages, queries and the server**, **Other** (caches of extensions that fit no other group).
- For each cache: its name and what it holds, its id and tags, its directory (relative to the installation), its
  size and number of files (**Measure sizes**, `/setup/cache/(sizes)/1`, at most three seconds), when and by whom it was last
  cleared where the installation records it, and badges: **restart Velocity after clearing**, **also in Velocity's
  response cache**, **disabled in the settings**.
- Clear **selected** caches (tick them, **Clear selected**, confirm the list), a **group** (**Clear this group…**),
  by **tag** (**Clear content / template / INI caches…**) or **all** (**Clear all caches…**). Every clear names
  what goes first, in place, and ends with a notice: what was cleared, how many milliseconds it took, what to do
  next, and the command.
- **Search** narrows the list by name, id, tag or directory; the **Groups** buttons show one group.
- The cache files are in `var/`, which Apache with PHP-FPM and Velocity share: clearing a cache here reaches both.
  Two things do not: Velocity keeps settings in memory (restart it after clearing the INI caches) and answers pages
  from its own response cache for a few seconds (clear it in the last group or with `./console exp:velocity cache clear --apply`).

## 1. The overview

The figures at the top count the caches, the enabled ones and the groups, show the total size and files once
sizes are measured, and the latest time content views, template blocks or user information were expired.

## 2. The groups

| Group | Caches (ids) |
|---|---|
| Content and views | `content`, `classid`, `sortkey`, `urlalias`, `rss_cache`, `user_info_cache`, `content_tree_menu`, `state_limitations`, `content_language`, `rest` |
| Templates | `template`, `template-block`, `template-override`, `texttoimage`, `design_base`, `ezjscore-packer` |
| INI and settings | `global_ini`, `ini`, `codepage`, `chartrans`, `active_extensions`, `translation`, `sslzones`, `rest-routes` |
| Images | `imagealias` |
| Pages, queries and the server | `exphttpcache`, `querycache`, and the server's own caches below |
| Other | caches of extensions, grouped here unless their tag is content, template, ini, i18n or image |

**Pages, queries and the server** also holds, as rows with their own buttons:

- **Whole pages (HTTP cache)**: Clear HTTP cache, Remove dead entries, Reset counters;
- **Database query results (SQL query cache)**: Clear query cache, Reset the counters;
- **SQL profile of every request**: on or off;
- **Velocity response cache**: its files and size, when it was last cleared, and **Clear Velocity's response cache**;
- **OPcache** and **APCu** of the server process that answered the page: Reset OPcache, Empty APCu.

The HTTP cache, query cache and SQL profile buttons are the same as on Setup > System information: both pages
post the same fields to `expCacheManager::sharedActionFromPost()`.

## 3. Last cleared

The column says when each cache was last cleared and, from the audit trail, by whom: "just now",
"12 minutes ago", "3 hours ago", else the date, with "by admin" or "from a shell, os:root" below.

- **The audit trail** (`system.cache.clear`) records every clear: through this page, Setup > System information,
  `./console exp:cache` and `bin/php/ezcache.php` (one record per run, so also the clears of
  `exp:velocity deploy`). A shell is named by its operating system user (`os:root`, `os:www-data`). A run that clears
  nothing (`--list-ids`, `--list-tags`, an unknown id) writes no record; if the record cannot be written, the
  caches are cleared anyway and a warning goes to stderr.
- The page reads it once per view: one query of the audit index (the newest 200 clears) and the end of the newest
  system file of each audit directory (at most 3000 lines each), for clears the indexer has not reached yet.
  Records are split between `var/log/audit` (commands without a siteaccess) and `var/<site>/log/audit`; both are
  read. Who cleared is shown to users who may read the system channel of the audit (`audit/read`).
- The kernel also records an expiry time for content views, template blocks, user information, translations,
  image aliases and the content tree menu. The newer of the two wins; an audit record up to five seconds before
  the expiry is the same clear and names who made it. The page that shows the result of a clear already names you,
  before your own record is written.
- A cache cleared neither way says "not recorded".

## 4. Velocity

- **INI and settings** (`global_ini`, `ini`, `active_extensions`, `sslzones`): a running Velocity has read the
  settings into memory. After clearing them, run `./console exp:velocity restart --allow-root-user`.
- **Content, templates and the HTTP cache**: Velocity's response cache can still answer a page made before the
  clear, for its lifetime (a few seconds on the demonstration server). Clear it with the button or `./console exp:velocity cache clear --apply`.
- **OPcache and APCu** belong to the server process that answered; the other server keeps its own.

## 5. From a shell

```
php bin/php/ezcache.php --clear-id=template-block,content --allow-root-user   one cache or several, by id
php bin/php/ezcache.php --clear-tag=template --allow-root-user                 by tag
php bin/php/ezcache.php --clear-all --allow-root-user                          everything
./console exp:cache clear --id=content --dry-run --allow-root-user             what would be cleared, with sizes
./console exp:velocity cache clear --apply                                            Velocity's response cache
./console exp:velocity restart --allow-root-user                               Velocity, after settings changed
```

Each group and each result notice shows the command for exactly the caches it clears.

## 6. Usual questions

**Clearing the image aliases makes the next pages slow.** Since 6.0.15 it does not: the aliases are made on demand,
when the browser asks for each image, and a placeholder is shown while one is being made. To make the aliases of
part of the site again, or ahead of the visitors, use **Setup > Image aliases** (bulk runs) or
`./console exp:image:alias regenerate` instead of clearing them all
([Image aliases made on demand](../features/6.0/image-aliases-on-demand.md)).

**A page still shows the old version after clearing.** Clear Velocity's response cache, or wait a few seconds. If
it is a settings change, restart Velocity.

**The site runs on LiteSpeed or OpenLiteSpeed and anonymous visitors still see the old page.** The server's own page
cache (switched on with the block of `.htaccess_root`) is not cleared from this page: it keeps a page for its
`max-age` (120 seconds as shipped). Wait, or purge it as
[Page caching with LiteSpeed and OpenLiteSpeed](litespeed-page-cache.md#purging) describes. A response header
`X-LiteSpeed-Cache: hit` says the page came from there.

**A page that changes at a known time (the next events, "open now") is late.** Clearing caches fixes it once. For
good, the template says until when its output is true, `{cache_until( 'tomorrow' )}` or
`{cache_until( $event_start )}`, and every cache keeps the page no longer: the view cache, cache-blocks, the HTTP
cache, Velocity's response cache and the headers for a CDN and the browser (not the static cache). The header
`X-Exp-Cache-Until` shows the time ([Caching time-dependent content](caching-time-dependent-content.md),
[Pages that expire on time](../features/6.0/cache-until.md)).

**The log says "Expiring all view cache".** A change touched so many pages that clearing each one would take
longer than clearing them all: when the view caches of `site.ini [ContentSettings] CacheThreshold` nodes or more
(default 250) are to be cleared, every view cache of the site is expired instead, and the next visits to every page
render it again. The debug output then has one warning with the number of nodes, also in `var/log/warning.log`
while debug output is on, or always with `[DebugSettings] AlwaysLog[]=warning`:

```
Expiring all view cache: the view cache of 312 nodes was to be cleared, which reaches site.ini [ContentSettings] CacheThreshold=250
```

A warning now and then after moving a large subtree or publishing an object many pages relate to is expected. If
it appears for ordinary edits, look at the object's relations and at `viewcache.ini` (which nodes are cleared
with it), or raise `CacheThreshold` in an override. Upgrading changes nothing but the level of the message (it was
a debug message); thanks to Mugo Web for LoveStack commit f9691221a3, which made it a warning.

**A cache is greyed out.** It is disabled in the settings (for example the SSL zones cache), so there is nothing to
clear.

**Measure sizes says "≥".** The three-second budget ran out before every file was counted.

## An Exponential Platform on the same database

An Exponential Platform and a separate Exponential can use one database. Each has stored pages of its own, so after an
edit made in the Platform, Exponential goes on showing the page it has stored. With this setting it notices the edit:

```ini
# settings/override/site.ini.append.php
[ContentSettings]
SharedWithPlatform=enabled
```

- **Both sides have to take part.** The Platform writes a mark into the table `ezsite_data` after every change, once it
  is set to do so (`ibexa.shared_database.announce_changes: true`). Exponential only reads it.
- **Which Platforms have the setting.** Line 6, from the core version whose release notes name it. Lines 4.6 and 5 do
  not have it. Do not set it in a Platform without it: that Platform then stops with an error about an unknown setting
  (`Unrecognized option "announce_changes"`). Without the mark, `SharedWithPlatform` does no harm and has no effect.
- **When.** At the start of a request, at most once in two seconds on each server. An edit shows after about two seconds
  on a page that Exponential answers itself.
- **What.** Every cache that shows content expires: pages, template blocks, menus, classes, languages, states,
  addresses, permissions and, where they are on, the SQL query cache, the HTTP cache and the GraphQL answers. Pages
  are made again on their next visit, so a site with many edits in the Platform makes its pages more often.
- **What answers in front of Exponential** is cleared by a cronjob part: static pages, Velocity's response cache and
  the proxies. It is in the group `frequent`; to clear them sooner, run it alone every minute, for each site with a var
  directory of its own: `php runcronjobs.php -s <siteaccess> platformchanges`. Static pages are removed and the
  site answers them itself until they are made again.
- **Read replicas.** With `[DatabaseSettings] UseSlaveServer` a page can be made from a replica that is still behind and
  is then stored with the old content. Do not combine the two where edits have to show at once.
- **After switching it on or off**, clear the INI cache and restart Velocity.

Switched off, as shipped, Exponential runs no query for this and opens no file. A Platform with Exponential built in
(Exponential Platform Legacy) clears Exponential's caches itself and does not need the setting.

## In front of the caches: the request shield

The request shield (`exp_request_shield`) decides every request before the kernel and before the HTTP cache's early
exit. It keeps the caches clean (an address with an unknown query parameter is answered but never stored), refuses
scanners before they cost a page rendering, and limits the expensive uncached pages (the search, downloads) per
visitor. Image aliases made on demand have a budget of their own, so a page of hundreds of new images is not slowed
down. The settings: [configuration reference](../help/request-shield/configuration-reference.md); tuning the budgets
for image-heavy pages and busy intranets: [cookbook](../help/request-shield/cookbook.md#image-heavy-pages-and-busy-intranets).

## Smarty templates

Pages made of Smarty templates (`.stpl`) use the same caches, plus Smarty's compiled templates in
`<cache directory>/smarty/` (cleared with `--clear-id=smarty` and with the template caches). How the caches work for
them, the whole page kept in one cache block with the visitor's own parts fresh, and what was measured:
[Smarty templates: caching and performance](smarty-templates-caching.md) and
[Smarty templates: performance (Speed)](smarty-templates-performance.md).

## Twig templates

Pages made of Twig templates (`.twig`) use the same caches, plus Twig's compiled templates in
`<cache directory>/twig/` (cleared with `--clear-id=twig` and with the template caches). A cached page never reaches
the template engine. The cache layers for `.twig`, `{% expcacheblock %}` and the whole page in one block with a fresh
user menu: [Twig templates: caching](twig-templates-caching.md); the measurements:
[Twig templates: performance (Speed)](twig-templates-performance.md).

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../help/partners/partners-start-here.md) and [How to apply](../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
