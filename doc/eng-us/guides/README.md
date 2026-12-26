# Guides: the learning path

This page is the table of contents of the guides. Read it if you are new to Exponential, or if you know the system
and want the shortest way to one result.

> **Warning**
> **`.htaccess` slows down every request.** When `.htaccess` files are enabled (`AllowOverride` anything but `None`), let alone
> used, Apache looks for them and reads and evaluates them on every request, in every directory of the path, and
> page loading times go up drastically ([measured](setup-files-from-the-console.md#measured-htaccess-against-rules-in-the-virtual-host)). The only real fix is to switch the feature off for
> the virtual host: `AllowOverride None` in the HTTPS virtual host, and the rules in the virtual host's own
> configuration as mod_rewrite rules. That is far faster in production speed tests and well worth the time it takes
> to optimize a production configuration. Switch over right away: copy the rules of the
> [example HTTPS virtual host](../examples/web-servers/apache-virtual-host.md) into your virtual host (with the static cache, also
> [`staticcache_offload.conf`](../examples/staticcache_offload.conf)), set `AllowOverride None`, run `apachectl configtest`, reload Apache and
> test the site. The same rules for other servers: [nginx](../examples/web-servers/nginx.md), [LiteSpeed](../examples/web-servers/litespeed.md),
> [Caddy](../examples/web-servers/caddy.md), [IIS](../examples/web-servers/iis.md), [Velocity](../examples/web-servers/velocity.md) (built in); where virtual host rules go in a control
> panel: [Plesk](../help/hosting/panels/plesk.md), [cPanel](../help/hosting/panels/cpanel.md), [DirectAdmin](../help/hosting/panels/directadmin.md), [ISPConfig](../help/hosting/panels/ispconfig.md).
> **On LiteSpeed or OpenLiteSpeed,** the server's own page cache can also answer anonymous visitors and crawlers without PHP: [Page caching with LiteSpeed and OpenLiteSpeed](litespeed-page-cache.md).
>
> **With Varnish in front,** start from the shipped reference configuration [`share/varnish/default.vcl`](../../../share/varnish/default.vcl) and the guide [Varnish in front of Exponential](varnish/README.md).
>
> **Without servers to maintain:** AWS Lambda, Google Cloud Run and other platforms with stored files in S3, caches in Valkey and read-only code: [Running serverless](serverless/README.md).

> **LiteSpeed instead of Varnish:** OpenLiteSpeed or LiteSpeed Enterprise keep pages by the kernel's own headers and are purged by `exp_proxy_purge`: [LiteSpeed Cache in front of Exponential](litespeed/README.md).

> **Behind Cloudflare:** DNS and TLS, edge caching without Varnish, purging on publish with `exp_proxy_purge`, WAF and rate limits, R2, Workers and Pages, load balancing: [Cloudflare with Exponential](cloudflare/README.md).
>
> **Behind HAProxy:** one node or a weighted cluster, TLS passthrough or termination, the PROXY protocol and the visitor's address, health checks, draining and zero-downtime deploys, HTTP/3, complete example configurations for Exponential and Exponential Platform: [HAProxy in front of Exponential](haproxy/README.md).
>
> **Other applications next to the platform:** WordPress, Laravel, Drupal, Joomla, Symfony apps, CodeIgniter, other Exponential installations, Python and Ruby applications in one Exponential Platform project (DXP 2.5 to 6.x), in-process or proxied, with one router, a signed identity, isolated cookies and one purge: [Exponential Platform Multi-Kernel Bridge](platform-multi-kernel/README.md).

A guide is a tutorial. You follow it from top to bottom and need no prior knowledge. At the end you have a working
result: an installed site, a published page, a changed template, a site behind a real web server, a cache cleared on
purpose. Every step is a command or a click path, with the output to expect. Where a topic needs more depth, the
guide links to the feature page, the specification or the upgrade note.

## In short

- Start with [Getting started](getting-started.md). Ten to fifteen minutes gives you an installed site, a login and a first template change.
- Then pick your road below: **editors**, **site builders**, **developers** or **operators**.
- Stuck on a word? [The glossary](../glossary.md) explains every term in one line and links to the page that teaches it.
- Want to know why something is the way it is? [The history](../history/README.md) tells the story month by month.

## Check your setup in two minutes

These commands only read. Run them from the root of the installation (the directory with `console`, `index.php` and
`settings/`). Add `--allow-root-user` to a command that refuses to run as root.

```bash
./console --version
```

Expected: the first line reads `console (Exponential) 6.0.15stable`. Below it are the version, the build, the
number of extensions, the web server and the PHP version, and at the end the line
`Written by the Exponential Foundation and 7x (se7enx.com).`

```bash
./console list exp
```

Expected: the list of commands of the `exp:` family, one line each (`exp:cache`, `exp:install`, `exp:ini`,
`exp:maintenance`, `exp:velocity` and many more). `./console help <command>` explains any one of them.

```bash
./console exp:cache clear --all --dry-run --allow-root-user
```

Expected: the list of caches that a real clear would empty, ending in a line that starts with
`DRY RUN PASS` and names the number of caches. Nothing is cleared.

```bash
./console exp:maintenance status --allow-root-user
```

Expected: the line `Maintenance is off.` on a normal site.

If the first command fails, you are not in the installation root, or PHP is missing.
[Getting started](getting-started.md#1-what-you-need) says what is needed.

## The guides

Read them in this order the first time. Each one also stands on its own.

| Guide | You finish with | Time |
|---|---|---|
| [Getting started](getting-started.md) | An installed site, the administrator login, a first page, a first template change | 10 to 15 minutes |
| [The content model and editing content](content-model-and-editing.md) | A content class, an object, the sub-items table, the trash, a content job | 30 minutes |
| [Templates and design](templates-and-design.md) | The design you use, the template that wrote a piece of a page, an override you can undo, the admin4 design | 15 minutes |
| [Converting templates between template engines](template-conversion.md) | One template or a whole design converted between Exponential templates (`.tpl`) and Smarty templates (`.stpl`) with `exp:template:convert`: every option, the output and exit codes, the marker that keeps hand edits, the override settings, the same from PHP | 15 minutes, plus the reference |
| [The three template engines compared](template-engines.md) | `.tpl`, `.stpl` and `.twig` side by side: what each is, which to choose, mixing them in one design, converting between them | 10 minutes |
| [Twig templates: a first .twig, step by step](twig-templates-tutorial.md) | An override rule that points at a `.twig`, the node's attributes, operators, a translation, a fetch, a loop, a condition and an include | 30 minutes |
| [Twig templates](twig-templates.md) | How a `.twig` is found and rendered, setup, variables and write-back, operators, fetch, loops, functions and includes, translations, caching, errors, Velocity and the limits | 15 minutes, plus the reference |
| [Twig templates: operators and fetch functions](twig-templates-operators.md) | Filter or function, the prefix `exp_`, the operators that run in PHP, `fetch()`, settings and translations, the helpers the converter writes | 15 minutes |
| [Twig templates: operator reference](twig-templates-operator-reference.md) | The operators of the kernel, the template library and the standard extensions with their filter and function forms and input | reference |
| [Twig templates: template functions and tags](twig-templates-functions.md) | The `*_view_gui` functions, block functions as tags, the `exp` tags, includes between engines, Twig's own tags | reference |
| [Twig templates: caching](twig-templates-caching.md) | The cache layers, `{% expcacheblock %}` and its parameters, the whole page in one block with a fresh user menu, compiled templates | 15 minutes |
| [Twig templates: performance (Speed)](twig-templates-performance.md) | What makes `.twig` fast, cached and uncached pages measured on Apache and Velocity with their load, the performance guard, measuring your own pages | 20 minutes |
| [Twig templates: the converter and porting a design](twig-templates-converter.md) | `tpl-to-twig` and `twig-to-tpl` with real output, what each construct becomes, files changed by hand, notes, checking | 20 minutes |
| [Twig templates: migrating a design](twig-templates-migrating.md) | A design moved to `.twig`: a siteaccess of its own, converted, checked, compared page by page, kept in step | 1 hour plus the checks |
| [Twig templates: troubleshooting and FAQ](twig-templates-troubleshooting.md) | The messages with their cause and fix, a change that does not show, Twig not found, the questions asked most | reference |
| [Twig templates: writing operators and functions](twig-templates-plugins.md) | An operator and a template function of your own that work in `.tpl`, `.stpl` and `.twig` | 20 minutes |
| [Twig templates: security and escaping](twig-templates-security.md) | The sandbox and its lists, what it refuses, escaping with `wash`, autoescape, what a template can reach | 15 minutes |
| [Writing Twig-native templates for Exponential](twig-templates-native.md) | Template inheritance together with override rules, `include`, `embed` and `expinclude`, macros, filters, functions and tests, autoescape and `\|raw`, whitespace control, the sandbox, the variables each template sees | 30 minutes |
| [Twig templates: recipes](twig-templates-recipes.md) | A page layout, a line view, a layouts block, a mail template, cache blocks per role and per user, a form with the form token, texts with a count, images in an alias | reference |
| [Debugging Twig templates](twig-templates-debugging.md) | Errors found before a page does, the message in the page read line by line, template path comments, the debug bar, the Twig profile, Twig's debug mode, a change that does not show | 20 minutes |
| [Twig templates in your editor](twig-templates-editors.md) | Syntax highlighting and file endings, what an editor's Twig checks cannot know, `exp:template:check` in the editor, formatting, snippets | 15 minutes |
| [Twig templates: versions, upgrades and compatibility](twig-templates-compatibility.md) | Which Twig runs on which PHP and what Composer installs, Twig missing, upgrading Twig, PHP and Exponential, Velocity | 15 minutes |
| [Speed of the three template engines](template-engines-speed.md) | Twig, Smarty and Exponential templates measured cached, uncached and with the debug output, with the conditions of every run, where a request spends its time, what is in progress, and how to repeat it | 20 minutes |
| [Checking template syntax](template-syntax-check.md) | `exp:template:check` for `.tpl`, `.stpl` and `.twig`: targets, levels, output formats, baselines, CI and hooks, every rule ([reference](../reference/template-check-rules.md)) | 15 minutes, plus the reference |
| [Smarty templates: a first .stpl, step by step](smarty-templates-tutorial.md) | A siteaccess of your own, a folder page rendered by Smarty through an override rule, with variables, operators, a fetch with paging, a loop, a `.stpl` and a `.tpl` include and a value handed to the pagelayout | 40 minutes |
| [Smarty templates](smarty-templates.md) | Smarty 5 checked, a first `.stpl` on a page through an override rule, variables, objects, includes, loops, template functions and blocks understood, the caches and the errors read; with [operators and fetch functions](smarty-templates-operators.md) and [the converter and porting a design](smarty-templates-converter.md) | 15 minutes, plus the reference |
| [Smarty templates: operator reference](smarty-templates-operator-reference.md) | Every operator of the installation and its extensions with its `.stpl` form, whether it needs `exp_`, how it takes its input and an example | reference |
| [Smarty templates: template functions and blocks](smarty-templates-functions.md) | Every bridged function and block, the `exp*` tags and blocks with their parameters and namespaces, Smarty's own tags that matter | reference |
| [Smarty templates: caching and performance](smarty-templates-caching.md) | Every cache a `.stpl` page meets, `{expcacheblock}` keys and expiry, a whole page cached with the visitor's parts kept fresh, what expires what, pages measured | 20 minutes |
| [Smarty templates: performance (Speed)](smarty-templates-performance.md) | Why `.stpl` pages are faster than `.tpl` and how they got there: the first slow version profiled, every fix with its reason, the numbers on Apache and Velocity, the whole page in one cache block with per-visitor placeholders, honest measuring, a checklist and the pitfalls | 30 minutes |
| [Smarty templates: migrating a design](smarty-templates-migrating.md) | A design moved from `.tpl` to `.stpl`: planned, converted, its notes read, every page compared with the original, the differences fixed, the two kept in step | 1 hour plus the checks |
| [Smarty templates: troubleshooting and FAQ](smarty-templates-troubleshooting.md) | Every message of the bridge and of Smarty with its cause and fix, the problems without a message, the questions asked most | reference |
| [Smarty templates: writing operators and functions](smarty-templates-plugins.md) | An input operator, a param operator and a template function of your own that work in `.tpl` and `.stpl`, registered and tested | 30 minutes |
| [Smarty templates: security and escaping](smarty-templates-security.md) | `wash` against Smarty's `escape` and `raw`, values from visitors printed safely, what Smarty can reach, the form token, what never goes into a cache block, a review checklist | 15 minutes |
| [Extensions](extensions.md) | An extension found, installed, switched on and configured; one of your own built and released | 45 minutes |
| [The Extensions page](extensions-page.md) | Extensions activated, deactivated and put in order in one list, the changes reviewed with their risks and applied, the written and the real loading order told apart | 10 minutes |
| [Documenting an extension](documenting-an-extension.md) | README.md and INSTALL.md on top of the extension, every other page as Markdown (.md) in its doc/, in English; the pages in the help center with order, titles and context help; an old plain-text document turned into Markdown | 20 minutes |
| [Deploying](deploying.md) | The site served by Apache with PHP-FPM, by Velocity or by FrankenPHP, with HTTPS | 30 minutes |
| [Setting up .htaccess and config.php from the console](setup-files-from-the-console.md) | `.htaccess` and `config.php` copied from their templates with a backup and no silent overwrite, a `config.php` setting read, set and removed without an editor, the files compared with the new templates after an upgrade | 10 minutes |
| [Operating a site](operating-a-site.md) | The right caches cleared, cronjobs running, static cache and preload on, a backup, a checklist | 30 minutes |
| [System information](system-information.md) | Which server answered and how it runs PHP, the health checks read and acted on, the overview cards understood, a masked report downloaded for support, the same from the command line | 15 minutes |
| [Caches](caches.md) | Every cache read in its group with what it holds, its size and when it was last cleared, one cache, a group or all cleared with the confirmation that names what goes, Velocity's response cache and restart understood, the same from a shell | 15 minutes |
| [Caching time-dependent content](caching-time-dependent-content.md) | Upcoming events, an entry of the day, opening hours, countdowns, a holiday notice, layout blocks and publication windows kept in every cache exactly until they change, with `cache_until`; a live ticker kept out; `cache_ttl` migrated; the expiry seen in the headers and the debug bar | 30 minutes |
| [Page anchors](page-anchors.md) | Every heading and section of a siteaccess's pages linkable (`page#section`), the jump stopping below the header on every width with and without JavaScript, every setting of `[PageAnchorSettings]` set, the optional list of sections decided, tested per domain ([testing and troubleshooting](page-anchors-testing-and-troubleshooting.md), [older kernels](page-anchors-backport.md)) | 30 minutes |
| [Benchmarking](benchmarking.md) | Pages measured cached and rendered, Apache against Velocity, a code change and a deploy checked for regressions, the CI performance check understood | 30 minutes |
| [Content node lists](content-node-lists.md) | Which node lists the database reads with `SELECT DISTINCT` and which without, why the lists stay the same, what it gained on big sites, `NodeListDistinct=always` to go back, a stable order for lists that page through ties | 10 minutes |
| [Cronjobs](cronjobs.md) | Every part and script seen, a part and one script run and followed from the browser, the crontab lines installed, the logs read, the usual problems solved | 30 minutes |
| [Notifications for your extension](user-notifications-developer.md) | A notification type written and registered, `expUserNotificationService::notify` called with the options that matter, the naming rule, feature detection and the rule that the source decides when to notify | 20 minutes |
| [Preloading caches](preloading-caches.md) | A site warmed from Setup > Preload and from the shell, a dry run read, a run followed and its broken links and image aliases read, the cron line installed, the address of a siteaccess checked | 15 minutes |
| [The request shield](request-shield.md) | request-shield on an existing site: the site's own rules, check, test and trace, monitor or enforce, an exception, a pause, the library updated; then the [cookbook](../help/request-shield/cookbook.md) of recipes and the [configuration reference](../help/request-shield/configuration-reference.md) | 20 minutes |
| [Host static sites on GitHub Pages with Exponential 6.0.15+](host-static-sites-on-github-pages.md) | A free public copy of a site: a target set up, a build, a dry run, a preview below the repository's path, the link check, the push to a Pages branch, the commands in CI | 20 minutes |
| [Static publishing: repositories and credentials](static-publishing-targets-and-credentials.md) | The target's folder as its git repository, one commit and tag per publish, a token or deploy key that never reaches a command line or log, waiting pushes sent again | 20 minutes |
| [Static publishing: history and rollback](static-publishing-history-and-rollback.md) | The publishes of a target, and an earlier one back online as a new commit and tag, the history kept | 10 minutes |
| [Static publishing: dynamic features](static-publishing-dynamic-features.md) | What a static copy cannot do and its fallbacks, the search index and page, the form endpoint, redirect pages, publishing on content publish and on a schedule | 20 minutes |
| [Static publishing: SSH deploy keys](static-publishing-deploy-keys.md) | A key for one repository made by Exponential, its private half in the secret store, its public half on the git host | 10 minutes |
| [Encryption: protecting stored content](encryption/README.md) | An attribute stored encrypted and readable by policy only, the site key in the secret store and backed up, search, sorting and caches without the values, the existing values encrypted, the self-test passing | 20 minutes |
| [Static publishing: an overview for administrators](static-publishing.md) | Targets, builds, publishes, history and triggers; what an installation needs; a checklist for switching it on | 10 minutes |
| [Static publishing: custom domains and DNS](static-publishing-custom-domains-and-dns.md) | A copy at your own domain: `CNAME`, the DNS records, the DNS check, HTTPS | 15 minutes |
| [Static publishing: CI and GitHub Actions](static-publishing-ci-and-github-actions.md) | The commands in a CI job, the Pages workflow explained line by line, the starter template | 20 minutes |
| [Static publishing: troubleshooting](static-publishing-troubleshooting.md) | Symptoms of settings, builds, pushes and GitHub Pages, with cause and fix | 10 minutes |
| [Static publishing: limits and GitHub terms](static-publishing-limits-and-github-terms.md) | The size limits checked before each push, a smaller build, which sites belong on GitHub Pages | 10 minutes |
| [Static publishing for multisite installations](static-publishing-for-multisite-installations.md) | One target per siteaccess and language, shared credentials, policies per target | 15 minutes |
| [Static publishing on Windows and clusters](static-publishing-on-windows-and-clusters.md) | git, paths and line endings on Windows, building on one cluster node, Velocity | 10 minutes |
| [From static cache to static publishing](from-static-cache-to-static-publishing.md) | The two features compared, which to use, moving a site over | 15 minutes |
| [Develop in public, publish free](develop-in-public-publish-free.md) | Tutorial: the code in a public repository, content in Exponential, the copy on GitHub Pages, publishing by itself | 30 minutes |
| [A static blog with Exponential](a-static-blog-with-exponential.md) | Tutorial: posts, paging, search and new posts published by themselves | 30 minutes |
| [A static documentation site](a-static-documentation-site.md) | Tutorial: search, sitemap, redirects from old addresses, a link check, publishing with every release | 30 minutes |
| [From an existing static HTML site to Exponential and back to static](from-static-html-to-exponential-and-back.md) | Tutorial: design and content moved in, old `.html` addresses redirected, the same address kept | 60 minutes |
| [User management from the console](user-management-from-the-console.md) | Accounts listed, inspected, created, changed, disabled, enabled and removed with `exp:user`; passwords reset without one on a command line; registrations approved; the same in scripts with `--format=json` | 20 minutes |
| [Page caching with LiteSpeed and OpenLiteSpeed](litespeed-page-cache.md) | The page cache of a LiteSpeed or OpenLiteSpeed server switched on for anonymous visitors and crawlers without a plugin, from `.htaccess`, the virtual host or a control panel; a hit seen in the headers, a signed-in request seen never to be one, pages purged, the usual problems solved | 20 minutes |
| [Varnish in front of Exponential](varnish/README.md) | Varnish 7 with xkey set up from the shipped reference VCL, the kernel's HTTP cache sending its purge tags (`TagHeader=xkey`), purges from `exp_proxy_purge`, signed-in visitors passed, hits and purges proved with curl and varnishlog; with 19 pages on the VCL, settings, purging, security, troubleshooting, Velocity, nginx, Cloudflare, Platform/DXP and migration | 30 minutes, plus the reference |
| [LiteSpeed Cache in front of Exponential](litespeed/README.md) | LSCache of OpenLiteSpeed or LiteSpeed Enterprise driven by the kernel's headers (`X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag`), signed-in users in the private cache, purges from `exp_proxy_purge`'s `litespeed` driver, the kill switch, hits and purges proved with curl; 8 pages | 30 minutes, plus the reference |
| [Cloudflare with Exponential](cloudflare/README.md) | The site behind Cloudflare with Full (strict) TLS and the visitor's real address, anonymous pages cached at the edge with a Cache Rule that bypasses signed-in visitors, purges on publish from `exp_proxy_purge` (`Type=cloudflare`), WAF and rate limiting rules, Access and Tunnel for the administration, R2 as the file store, Workers and Pages front ends, Load Balancing and a go-live checklist | 20 minutes per page |
| [HAProxy in front of Exponential](haproxy/README.md) | One or several Exponential nodes behind HAProxy: topologies from a single node to a weighted cluster behind Cloudflare with an HTTP/3 front, SNI passthrough or TLS termination, the PROXY protocol and `TrustedProxies[]` for the visitor's real address, health checks that prove PHP answers with a floor of last-resort servers, weights, draining and zero-downtime deploys, shared sessions, files and caches, rate limits, logging, the stats socket, three complete example configurations (including Exponential Platform), troubleshooting and a go-live checklist; 11 pages | 20 minutes per page |
| [Exponential Platform Multi-Kernel Bridge](platform-multi-kernel/README.md) | WordPress, Laravel, Drupal, Joomla, Symfony apps, CodeIgniter, other Exponential installations and any HTTP, Python or Ruby application next to an Exponential Platform project on DXP 2.5 to 6.x: installing per platform line, the `exponential:kernel:*` console commands, one page per bridge with in-process or proxy mode per line, the signed identity and OpenID Connect through the kernel, role maps, one purge for every cache layer, trusted headers and cookie isolation, profiles and conformance, the compatibility matrix and troubleshooting, and the two paths first: migrating an existing site (unchanged behind the platform, content imports in stages, pure Exponential) and a new site installation; 19 pages | 15 minutes per page |
| [Workflows](workflows.md) | An approval before publishing set up with its trigger, every waiting process read in words on Setup > Workflow processes, the workflow cronjob checked, a stuck process cancelled safely, the triggers and workflow groups read and a group removed knowing what goes with it | 30 minutes |
| [Maintenance mode](maintenance-mode.md) | The site taken offline for a window with a message, an expected end and testers let through, the preview checked, the site brought back from the page and from a shell, the usual lock-outs solved | 20 minutes |
| [Security and audit](security-and-audit.md) | The hardening checked, roles that give only what is needed, the audit trail read, debug output for your address only | 30 minutes |
| [Two-step sign-in](two-factor-login.md) | A code from an authenticator app or by e-mail after the password: set up by a user, turned on or required by the owner, a lost phone handled, social login buttons | 15 minutes |
| [Passkeys](passkeys.md) | A passkey added, named and removed on My account, a sign-in with the button or the browser's autofill, a lost device handled; the settings, the table and how a passkey is checked | 15 minutes |
| [Verify it's you](verify-its-you.md) | The question before sensitive actions: the five groups and their rules, content switched on under Setup, a rule added for an extension's view, what happens to the request, where it is never asked | 15 minutes |
| [The settings page](settings-page.md) | Where every INI value comes from read on Setup > Ini settings with its override chain, a setting found in every file, two siteaccesses compared, a value changed and seen in effect on PHP-FPM and Velocity, secrets kept masked | 20 minutes |
| [RSS feeds](rss-feeds.md) | Every export and import read on the redesigned RSS page with its address, sources, items and last run, the import cronjob checked, a feed removed knowing what it means for its readers | 20 minutes |
| [View count statistics](view-count-statistics.md) | Page views counted from the access logs for one site, for siteaccesses with logs of their own and for many siteaccesses in one log; why the cronjob was rebuilt for multi-site use, a dry run read, rotation, robots and the upgrade from the earlier cronjob | 20 minutes |
| [View counts in a cluster](view-count-in-a-cluster.md) | The page views of every node behind a load balancer, of every host and of a web server in front: how the counting node copies every log and counts each copy once, every setting, the commands, Plesk tasks and systemd timers, rotation, troubleshooting, and moving over from the single-log counter or a site's own scripts | 25 minutes |
| [Moving caches out of the DFS cluster into Valkey](moving-caches-out-of-the-dfs-cluster-into-valkey.md) | The caches of a DFS cluster site in Valkey while images and uploads stay in the cluster: the requirements on every node, the dispatching handler and shared expiry settings, switching several nodes, checking that no cache rows are written, removing the old rows and files, going back | 20 minutes |
| [Class groups](class-groups.md) | Every class group read with its classes and objects, what removing a group would remove known before it is ticked, a group removed safely | 15 minutes |
| [Datatypes](datatypes.md) | Every datatype of the kernel and the extensions read with its provider, class and flags, how much of the content uses it, one datatype with its templates, classes and nodes, and content whose datatype nothing registers found and repaired | 15 minutes |
| [Sections](sections.md) | Sections understood and seen on the redesigned pages, one created, content assigned to it, a role limited to it, a template overridden for it, an unused one removed, the usual problems solved | 30 minutes |
| [Roles, policies and unactivated users](roles-and-policies.md) | Every role read with what it gives and to whom, its policies as sentences, a role built with limited policies and put in order by drag and drop, assigned to a group, and unfinished registrations activated, mailed again or removed | 25 minutes |
| [Approving new editor accounts](approving-new-editor-accounts.md) | The approval of new editor accounts set up or checked with `adduserapproval.php`, an editor's new account followed from the request to the mail with its link, approved and denied in the administration, the refused move and the audit records read, who approves what changed in the workflow event | 15 minutes |
| [The administration design switch](ui-switch-design.md) | The designs a user may choose for their own session set up, an installed or extension design added with its fallback chain, the switch tool in every offered design, `uiswitch/design` given to a role, the switch tested and the usual problems solved | 20 minutes |
| [Packages](packages.md) | Every repository and package read on Setup > Packages with its install state, size and dependencies, the installer's own packages recognised, a package downloaded in the classic or the JSON format, an upload validated before it is accepted, a package installed in the background or as drafts, a package removed knowing what goes | 20 minutes |
| [Classic menus](classic-menu-settings.md) | Whether Design > Menus (classic) matters for your siteaccess or Layouts does, the four arrangements and what each lists, five recipes with their exact lines, classic menus drawn from templates of your own | 20 minutes |
| [Sessions](sessions.md) | Who signed in recently and who is signed in now, the session handler understood, sessions searched, sorted and removed safely without signing yourself out | 15 minutes |
| [Your devices and sessions](your-devices-and-sessions.md) | Every device signed in to an account read with its browser, place and sign-in method, one device or all others signed out for good, the e-mail about a new device turned off or on, a user signed out everywhere by an administrator | 10 minutes |
| [Bookmarks](bookmarks.md) | Your bookmarks read grouped by folder with their state, found, ordered and paged, moved between folders by selecting or dragging, a folder renamed and removed knowing what happens to what is inside, the usual problems solved | 15 minutes |
| [Versions of an object](content-history.md) | The versions of an item read by status, translation and creator, two compared, a new draft made from an old one in the translation chosen, versions removed knowing what stays, who sees what | 15 minutes |
| [My drafts and my pending items](drafts-and-pending.md) | Your drafts found by translation, class and age and removed one by one, by selection or when old, your pending versions read with what holds them, the versions waiting for your approval opened | 10 minutes |
| [Collected information](collected-information.md) | The forms that collected found and sorted, their collections read and exported as CSV, collections removed after an export, the usual problems solved | 15 minutes |
| [PDF exports](pdf-exports.md) | A PDF made of a part of the content tree, generated once or on the fly, downloaded and regenerated from the list, its form filled in without errors, an export removed knowing which file goes with it | 15 minutes |
| [Links, URL aliases, wildcards and search statistics](urls-and-aliases.md) | Broken and unchecked links found with the objects that use them, links marked by hand, a global alias and a wildcard created and tried, the search phrases that find nothing read, the usual problems solved | 30 minutes |
| [Layout sets: one page, other shapes](layout-sets.md) | A page opened in the print layout and as an OPML outline, every setting of `layout.ini` read, a design given its own print page and an override for one layout, a layout set of your own made, the caching understood | 30 minutes |
| [URL maps: import, export and undo](url-maps.md) | A file of old addresses previewed row by row and imported as one batch, an import undone from the history, the URL map exported, the redirects with a query listed and removed | 15 minutes |
| [Object states](object-states.md) | A state group with its states, ordered and translated, content moved between states one by one and by subtree, roles that read, edit and set states by stage, a review workflow, the usual problems solved | 30 minutes |
| [Changing owners](changing-owners.md) | The owner of one object and of a subtree changed from the administration after a preview, the same on the command line with --dry-run, the extension's guides found | 10 minutes |
| [Notifications: running them and fixing problems](notifications-administrator.md) | The notification cronjob set up, the status page read, a run tried without sending mail, the usual problems solved | 30 minutes |
| [Notifications: architecture, extending and testing](notifications-developer.md) | A custom event type and handler that mail an address, a test that keeps mail in files | 45 minutes |
| [E-mail preferences: setting them up and running them](mail-preferences-administrator.md) | The footer and links set up, the status page read, a request to stop mail, an export and an erasure handled, the gate tested without sending | 30 minutes |
| [E-mail preferences: categories, the mail gate and testing](mail-preferences-developer.md) | A category of your own with a handler for older data, mail through the gate, a test that keeps mail in files | 30 minutes |
| [Content languages](content-languages.md) | A language added with the searchable picker, shown by a siteaccess through SiteLanguageList, content translated into it, content moved out of a wrong language, a language removed without losing anything | 30 minutes |
| [Remote services and apps](remote-services-and-apps.md) | Services called from the shell and from Python, a personal API token, a portal front end | 20 minutes |
| [Personal API keys](api-keys.md) | A key made on the site with only the scopes it needs, REST called with it from curl and Python, a key rotated and revoked; as an administrator: keys allowed for a role, every key seen and revoked, the audit read | 20 minutes |
| [A front end on the GraphQL API, step by step](graphql-walkthrough.md) | The GraphQL API switched on in one command, a key for a front end, a Next.js, Nuxt, Astro, HTML or Expo project generated from the site's schema, its queries stored and cached, the mutations switched on | 20 minutes |
| [GraphQL recipes](graphql-recipes.md) | A blog or news front end, a mobile app, a static build and an AI agent on the GraphQL API, with queries proven on the demo content | 15 minutes |
| [REST API v1 and v2: one extension](rest-api-v1-and-v2.md) | Which URL answers at v1 and v2 from the one `ezprestapi` extension, a client authenticated with OAuth2 or a key, the API called with curl, `rest.ini` read, an installation moved off the deprecated `ezprestapiprovider` | 20 minutes |
| [Custom tags: the developer guide](custom-tags-developer.md) | A library custom tag with typed attributes, nesting rules and a template per output, a kernel tag changed for a site, a consent facade kind, the tag as data in the APIs | 20 minutes |
| [Custom tags on Exponential Platform](custom-tags-platform-library.md) | The Platform custom tag library next to the kernel library: the manifest (exp:customtag:export), drafts and the parity check on both sides, how the types are stored on Platform | 10 minutes |
| [Writing content from PHP with expContentWriter](writing-content-from-php.md) | Content created, updated, translated and removed from a script in a few lines each, the answer read, an import that can run again, content in a migration, an integration, permissions checked in your own code | 30 minutes |
| [Upgrading](upgrading.md) | An installation of 4.x, 5.x or an earlier 6.0.x moved to the current 6.0 line, and checked | 20 minutes for a small site |
| [Upgrading with xne](upgrading-with-xne.md) | An installation detected, its traps read, the upgrade planned, run with a verified backup and an automatic rollback, and rolled back by hand; on Linux, macOS and Windows | 20 minutes |
| [Upgrading with the console](upgrading-with-the-console.md) | The state of every upgrade step read, a dry run, the upgrade applied with a backup in one call, a failure resumed, drift found, the same from a pipeline | 15 minutes |
| [Contributing to Exponential Components](contributing-to-expcomponents.md) | A fix to one of the kernel's libraries (the fork of the Zeta Components) cloned, tested on every supported PHP version, committed with its ChangeLog entry and offered as a pull request; how releases, versions and upstream syncs work | 30 minutes, then the fix |
| [Forking the official Exponential repositories with fork-exponential](fork-exponential.md) | The official repositories, or only those a working installation needs, forked into your own organization or account on GitHub, GitLab, Gitea or Forgejo, kept in sync with upstream and compared with it; the token it needs and what the license asks of you | 15 minutes |
| [Upgrade steps for extensions](upgrade-steps-for-extensions.md) | A table, a column and a default row of an extension made upgrade steps, registered, tested fresh, old, twice and half applied | 30 minutes |
| [The upgrade check](upgrade-check.md) | The files and the database compared with the release on Setup > Upgrade check, every kind of finding read and dealt with, the report downloaded, the same check run from a shell | 15 minutes |
| [Migrations](migrations.md) | What a migration is and when to use one, the life cycle from writing to pushing, where files live, order, environments, the record, transactions, the lock, every default and switch | 15 minutes |
| [Migrations: a first PHP migration, step by step](migrations-tutorial.md) | Two PHP migrations generated, filled in, checked, simulated, run, recorded, one taken back with its down(), a failure restored from its caption | 20 minutes |
| [PHP migrations](migrations-php.md) | The class, plan(), up(), down() and detect(), the context, references, transactions, failure, maintenance mode, events, extensions, tests | reference |
| [YAML migration steps](migrations-yaml-steps.md) | The kernel's step types: content in several languages, locations, versions; identifiers, workflows, which steps undo themselves, a step type of your own | reference |
| [Migrations: SQL and settings](migrations-sql-and-settings.md) | Tables, columns, indexes and rows on every engine, SQL files per engine and for MongoDB, what is not transactional, INI migrations and settings steps with their backups | reference |
| [Migrations: rollback and captions](migrations-rollback-and-captions.md) | The captions of a run, their reuse, the automatic restore after a failure, a run, one migration or any caption taken back by hand | 15 minutes |
| [Migrations: the migrations repository](migrations-repositories.md) | The status file and run log, the site or a separate repository, one run one commit and tag, failed pushes and the cronjob part migrationpush | 10 minutes |
| [Migrations: generators and recording changes](migrations-generators-and-recording.md) | Your own changes or every change of the site recorded as the steps of a migration, at the kernel's operation level and without personal data; the commands, Setup > Migrations > Recording, the events and the steps they become | 15 minutes |
| [Migrations: packages, deploys and long runs](migrations-packages-deploy-and-long-runs.md) | The migrations a package ships and when they run, the kickstarter's run, `exp:velocity deploy --migrate`, runs in parts and paced, PHP migrations in batches with a checkpoint, runs in the queue of expqueue | 15 minutes |
| [Migrations: deploying to remote installations](migrations-remote-deploy.md) | `exp:migration:deploy` to one or many remotes at once and in sync: remotes and credentials by name, ssh, sftp, rsync, FTP, preflight and verification on all, all-or-nothing switch and rollback, status and history | 15 minutes |
| [Migrations: engines and performance](migrations-engines-and-performance.md) | On which engines every family of the migration engine is tested (SQLite, MySQL/MariaDB, PostgreSQL, MongoDB), how to run the matrix and how CI does, the time and memory of 1,000 migrations, a large data step and a long run with checkpoints | 10 minutes |
| [Migrations: troubleshooting](migrations-troubleshooting.md) | Every message of the migration commands, what it means and what to do | reference |
| [Migrations in the help center](../help/migrations/README.md) | The hub: 25 recipes (tables, classes, content in bulk, roles, settings, testing, CI and deploy), pages per audience, the FAQ and troubleshooting by symptom | reference |
| [Missing files and image aliases](missing-files.md) | Files missing from the storage and stale image aliases found below a node with the target "Missing files" of the broken relations, each row read and resolved after a preview (regenerated, restored, uploaded again, its reference removed or marked for review), the same from a shell with a dry run first | 15 minutes |
| [Finding an error by its reference](finding-an-error-by-its-reference.md) | The log lines of a failed request found from the ERR- reference its error page showed, the rest of the request and the audit of that minute read, the same from a shell, without exposing personal data | 10 minutes |

## Road 1: editors

You write and manage content in the administration interface.

1. [Getting started](getting-started.md): sections 4 to 6 (see the site, first login, first content).
2. [The content model and editing content](content-model-and-editing.md): classes, objects, the online editor, the sub-items table, multi-node edit, the trash, content jobs.
3. Depth, when you need it:
   - [The sub-items table: options and columns](../features/6.0/subitems-table-options.md) and [list paging](../features/6.0/admin-list-paging.md)
   - [Editing several items at once](../bc/6.0/multi-node-edit.md)
   - [Online editor: TinyMCE 8](../features/6.0/online-editor-tinymce8.md)
   - [The trash: who deleted it and where it was](../features/6.0/trash-who-and-where.md)
   - [Large operations as content jobs](../features/6.0/content-jobs.md)
   - [Exponential Intelligence](../features/6.0/extensions/expai.md): the writing assistant that writes drafts in the Intelligence tab, the edit form and Vector
   - [Exponential Layouts](../bc/6.0/LAYOUTS.md): arranging pages from layouts, zones and blocks in the layout editor
   - [Object states](object-states.md): setting a stage such as In review or Approved on content
   - [PDF export](../features/6.0/pdf-export.md), [Translations and languages](../features/6.0/translations-and-languages.md), [Content languages](content-languages.md) (the guide)
   - [Your e-mail preferences](../features/6.0/mail-preferences.md): which e-mail you get, one-click unsubscribe, your data
   - [Store dashboard](../features/6.0/store-dashboard.md) and [order receipts](../features/6.0/order-receipts.md) if you run a shop

## Road 2: site builders

You shape how the site looks and which extensions it uses.

1. [Getting started](getting-started.md): section 7 (first template change, by click path and by file).
2. [The content model and editing content](content-model-and-editing.md): the model your templates render.
3. [Templates and design](templates-and-design.md): find the template, override it, check it, switch the admin design.
   Depth:
   - [Template path comments](../features/6.0/template-path-comments.md): see which file wrote which markup
   - [Template editor](../features/6.0/template-editor-overrides.md) and [override order](../features/6.0/template-override-ordering.md)
   - [Smarty templates](smarty-templates.md): `.stpl` templates in Smarty 5 next to `.tpl`, [their operators](smarty-templates-operators.md) and [a whole design converted](smarty-templates-converter.md); start with [the tutorial](smarty-templates-tutorial.md); look things up in [the operator reference](smarty-templates-operator-reference.md), [functions and blocks](smarty-templates-functions.md) and [troubleshooting](smarty-templates-troubleshooting.md); keep pages fast with [caching and performance](smarty-templates-caching.md) and [performance (Speed)](smarty-templates-performance.md), safe with [security and escaping](smarty-templates-security.md); move a design with [migrating](smarty-templates-migrating.md)
   - [The Exp Debug bar](../features/6.0/exp-debug-bar.md)
   - [Exponential Admin UI](../features/6.0/exp-adminui.md): the Admin UI look for the administration, as its own `adminui` siteaccess
   - [Choosing the administration design](../features/6.0/ui-switch-design.md): admin4l, admin4, AdminUI or the classic design per user and session, and [its guide](ui-switch-design.md)
   - [Exponential Layouts](../bc/6.0/LAYOUTS.md): blocks, zones and rules built in the browser
4. [Extensions](extensions.md): find, install, switch on and configure an extension. Depth:
   - [What a new installation comes with](../features/6.0/default-extension-distribution.md), [the extension list](../features/6.0/extension-list-and-downloads.md), [loading order](../features/6.0/extension-loading-order.md)
   - [Changing settings from the command line](../features/6.0/exp-ini-command.md), [multi-site INI overrides](../features/6.0/multi-site-ini-overrides.md)
   - [Request rules](../features/6.0/request-rules.md), [robots.txt](../features/6.0/robots-txt.md)
   - [Roles and policies in order](../features/6.0/role-policy-order.md), [hidden admin tabs](../features/6.0/hidden-admin-tabs.md), [object states](object-states.md) (stages such as draft, in review and approved that roles respect)
   - One page per extension: [extension index](../features/6.0/extensions/README.md)

## Road 3: developers

You write extensions, templates with logic, commands and integrations.

1. [Getting started](getting-started.md), then the settings tool: [exp:ini](../features/6.0/exp-ini-command.md).
2. [Extensions](extensions.md), section 6 and 7: build an extension by hand or with the RAD wizards, and release it.
   Its documentation: [Documenting an extension](documenting-an-extension.md) (README.md and INSTALL.md on top, the rest as Markdown in `doc/`).
   Extension points (RAD): [RAD tools](../features/6.0/rad-tools.md), [the extension points](../bc/6.0/rad-extension-points.md), [the extension surface](../bc/6.0/rad-extension-surface.md), [RAD security](../bc/6.0/rad-security.md).
3. Commands, cronjobs and module views as classes: [Commands, cronjob parts and module views](../bc/6.0/cli_cronjob_view_abstractions.md) and the [specification](../specifications/6.0/runnable-commands-cronjobs-views.md); [Console](../bc/6.0/console.md).
4. Metadata and services: [Remote services and apps](remote-services-and-apps.md) (the guide), [Personal API keys](api-keys.md) (REST with a key), [Extension metadata](../specifications/6.0/extension-metadata.md), [Backend services over ezjscore](../bc/6.0/backend_ezjscore_services.md).
5. Notifications: [architecture, extending and testing](notifications-developer.md), [the specification](../specifications/6.0/notifications.md), [the INI reference](../specifications/6.0/notifications-ini.md), [the commands](../specifications/6.0/notifications-cli.md).
   E-mail preferences: [categories, the mail gate and testing](mail-preferences-developer.md), [the specification](../specifications/6.0/mail-preferences.md), [the commands](../specifications/6.0/mail-preferences-cli.md), [the law checklist](../specifications/6.0/mail-preferences-compliance.md).
6. Tests and compatibility: [Continuous integration](../specifications/6.0/continuous-integration.md), [PHP 8 support](../bc/6.0/php8.md).
   The kernel's libraries (`ezc*` classes): [Exponential Components](../features/6.0/expcomponents.md) and
   [Contributing to Exponential Components](contributing-to-expcomponents.md).
   Your own copies of the official repositories, kept in sync with upstream: [Forking the official Exponential repositories with fork-exponential](fork-exponential.md).
   Content from your own PHP code (scripts, imports, integrations): [Writing content from PHP with expContentWriter](writing-content-from-php.md).
   Changes to a site's database and content in code: [Migrations](migrations.md), starting with [the tutorial](migrations-tutorial.md), then [PHP migrations](migrations-php.md) and [the file format](../specifications/6.0/migration-file-format.md).
7. Bridges to the Symfony platform: [Legacy bridge](../features/6.0/legacy-bridge.md), [the platform repositories](../history/ecosystem.md).

## Road 4: operators

You run the installation: servers, caches, backups, upgrades, security.

1. [Getting started](getting-started.md), then [Deploying](deploying.md) and [Operating a site](operating-a-site.md).
2. Install on purpose: [Install in one command](../features/6.0/install-in-one-command.md), [Kickstarter](../features/6.0/kickstarter-cli.md) for repeatable installs, [.htaccess and config.php from the console](setup-files-from-the-console.md), [SQLite](../features/6.0/sqlite-database.md), [MongoDB](../features/6.0/mongodb-database-support.md).
3. The web server: [Velocity web server](../features/6.0/velocity-web-server.md), [its control panel](../features/6.0/velocity-control-panel.md), [HTTPS certificates](../features/6.0/velocity-https-certificates.md), [engines compared](../bc/6.0/velocity-engines.md), [FrankenPHP](../bc/6.0/frankenphp.md).
4. Caches and speed: [cache control](../bc/6.0/cache-console.md), [HTTP caching](../bc/6.0/http-caching.md), [SQL query cache](../bc/6.0/sql-query-cache.md), [static cache](../features/6.0/static-cache-generator.md), [preload](../features/6.0/preload-sites-view.md), [pages that expire on time](caching-time-dependent-content.md), [benchmark](../features/6.0/benchmark.md), the guide [Benchmarking](benchmarking.md) and, on LiteSpeed or OpenLiteSpeed, [Page caching with LiteSpeed and OpenLiteSpeed](litespeed-page-cache.md); behind Varnish, [Varnish in front of Exponential](varnish/README.md).
5. Keep it healthy: [notifications](notifications-administrator.md) (the cronjob, the status page, troubleshooting), [e-mail preferences](mail-preferences-administrator.md) (the footer, consent, suppression, retention), [maintenance mode](../features/6.0/maintenance-mode.md), [repair from the browser](../features/6.0/repair-from-the-browser.md), [file consistency check](../features/6.0/file-consistency-check.md), [missing files and image aliases](missing-files.md), [cronjobs](../features/6.0/cronjobs-console.md), [the log viewer](../features/6.0/log-viewer.md) and [finding an error by its reference](finding-an-error-by-its-reference.md), [workflows and their waiting processes](workflows.md), [audit trail](../features/6.0/audit-trail.md).
6. Security: [Security and audit](security-and-audit.md) (the guide), [User management from the console](user-management-from-the-console.md), [Two-step sign-in](two-factor-login.md), [Passkeys](passkeys.md), [Verify it's you](verify-its-you.md), [Security defaults of September 2026](../specifications/6.0/security-defaults-2026-09.md), [the August 2026 patches](../specifications/6.0/security-hardening-2026-08.md), [the 6.0.13 hardening](../specifications/6.0/security-hardening-6.0.13.md).
7. Upgrading: follow [Upgrading](upgrading.md); read the [6.0.15 changelog](../../changelogs/6.0/6.0.15.md), then the behaviour changes of [July and August](../bc/6.0/behaviour-changes-2026-07-08.md), [16 to 30 September](../bc/6.0/behaviour-changes-2026-09b.md) and [October](../bc/6.0/behaviour-changes-2026-10.md), in that order.
   A site's own changes arrive as migrations: [Migrations](migrations.md), [rollback and captions](migrations-rollback-and-captions.md), [the migrations repository](migrations-repositories.md).

## Related pages

- A word you do not know: [Glossary](../glossary.md).
- What changed and why: [History](../history/README.md); proof that nothing is missing: [Coverage](../history/coverage.md).
- Release notes: [changelogs of 6.0](../../changelogs/6.0/6.0.15.md) and [of the extensions](../../changelogs/extensions/README.md).
- The installation text in one place: [INSTALL](../INSTALL.md).

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../help/partners/partners-start-here.md) and [How to apply](../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
