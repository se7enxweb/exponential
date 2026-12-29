# Exponential 6.0 features

This page lists every feature page of the Exponential 6.0 line, so you can find the one you need without searching.
Each page says who it is for, what the feature does and how to use it. The legacy extensions, themes and packages have
an index of their own: [Extensions, themes and packages](extensions/README.md). Every change, with its date, is in the
[6.0.15 changelog](../../../changelogs/6.0/6.0.15.md).

> **Warning**
> **`.htaccess` slows down every request.** When `.htaccess` files are enabled (`AllowOverride` anything but `None`), let alone
> used, Apache looks for them and reads and evaluates them on every request, in every directory of the path, and
> page loading times go up drastically ([measured](../../guides/setup-files-from-the-console.md#measured-htaccess-against-rules-in-the-virtual-host)). The only real fix is to switch the feature off for
> the virtual host: `AllowOverride None` in the HTTPS virtual host, and the rules in the virtual host's own
> configuration as mod_rewrite rules. That is far faster in production speed tests and well worth the time it takes
> to optimize a production configuration. Switch over right away: copy the rules of the
> [example HTTPS virtual host](../../examples/web-servers/apache-virtual-host.md) into your virtual host (with the static cache, also
> [`staticcache_offload.conf`](../../examples/staticcache_offload.conf)), set `AllowOverride None`, run `apachectl configtest`, reload Apache and
> test the site. The same rules for other servers: [nginx](../../examples/web-servers/nginx.md), [LiteSpeed](../../examples/web-servers/litespeed.md),
> [Caddy](../../examples/web-servers/caddy.md), [IIS](../../examples/web-servers/iis.md), [Velocity](../../examples/web-servers/velocity.md) (built in); where virtual host rules go in a control
> panel: [Plesk](../../help/hosting/panels/plesk.md), [cPanel](../../help/hosting/panels/cpanel.md), [DirectAdmin](../../help/hosting/panels/directadmin.md), [ISPConfig](../../help/hosting/panels/ispconfig.md).
> **On LiteSpeed or OpenLiteSpeed,** the server's own page cache can also answer anonymous visitors and crawlers without PHP: [Page caching with LiteSpeed and OpenLiteSpeed](../../guides/litespeed-page-cache.md).

## Start here: Velocity is part of Exponential 6.0.15

As of 6.0.15 the Velocity Internet / Web Application Server is part of Exponential: the root `composer.json` requires
`se7enxweb/exponential-velocity ~0.0.4.57` (through `se7enxweb/exponential-php-floor`, on PHP 8.0 and later), so every installation has it, on PHP 8.0 and later. It marks a turning
point, a cornerstone and a capstone for the project: a new level of application system integration, with even greater
features out of the box in the core product, by default. Exponential is one working stack (server, rapid application
development platform, CMS, digital experience and e-commerce), not just a framework. Read
**[Velocity is part of Exponential 6.0.15](../../help/velocity-is-part-of-exponential-6-0-15.md)** first.

Velocity is the recommended engine for every stage, FrankenPHP is the production-ready alternative, and Apache or
nginx with PHP-FPM keep working as before.

## Exponential Velocity, the Internet and web application server

- [Velocity web server](velocity-web-server.md): the overview
- [Velocity: running Exponential in a persistent-worker web server](velocity-persistent-worker-server.md)
- [Velocity response cache](velocity-response-cache.md)
- [Velocity HTTPS and certificates](velocity-https-certificates.md)
- [Velocity static files and image processing](velocity-static-files-and-images.md)
- [Velocity WebSockets, Server-Sent Events and rooms](velocity-websockets-and-events.md)
- [Velocity control panel and dashboard](velocity-control-panel.md)
- [Password protection with Velocity](velocity-password-protection.md)
- [Moving .htaccess rules to Velocity](velocity-htaccess-rules.md)
- [Velocity's own pages: who may open them](velocity-own-pages-and-sign-ins.md)
- [Velocity Q shell](velocity-q-shell.md)
- [Velocity scheduler](velocity-scheduler.md)
- [Velocity discovery, federation and deploy](velocity-discovery-federation-and-deploy.md)
- [Velocity packages, Docker images and binaries](velocity-packages-and-binaries.md)
- [Velocity and the opcode cache: why a page costs what it does, and how to measure it](velocity-opcode-cache-and-profile.md)
- [uwebserver](velocity-uwebserver.md)
- [Server control commands: exp:webserver, exp:frankenphp and exp:solr](web-server-and-solr-commands.md)

## Installing, deploying and operating

- [Installing Exponential in one command](install-in-one-command.md)
- [Kickstarter: install a whole site from one file](kickstarter-cli.md)
- [Console commands for .htaccess and config.php](setup-files-and-config-php-commands.md)
- [What a new installation comes with: the default extension distribution](default-extension-distribution.md)
- [Extensions of a new installation (6.0.15)](extensions-of-a-new-installation.md): bundled, installed, activated by default, their tables
- [A clean installation that fits shared hosting and says Exponential](clean-install-defaults.md)
- [The setup wizard's new look, and the editor siteaccess](setup-wizard-and-editor-siteaccess.md)
- [Settings per environment (EXP_ENV)](environment-settings.md)
- [Configuration managed by the deployment (ManagedByDeployment)](managed-by-deployment.md)
- [Installation name: never confuse staging with production again](installation-name-in-pages.md)
- [Change settings from the command line: exp:ini](exp-ini-command.md)
- [The system card: exp:expfetch, exp:info and exp:about](system-card.md)
- [Benchmark: `exp:benchmark`](benchmark.md)
- [Maintenance mode](maintenance-mode.md)
- [Migrations in the kernel](migrations.md) (recipes, audience pages and FAQ: [Migrations](../../help/migrations/README.md))
- [Repair a broken installation from the browser](repair-from-the-browser.md)
- [File consistency check and the release file list](file-consistency-check.md)
- [Quality checks: git hooks, file manifest, code style and PHPStan](quality-checks.md)
- [Exponential Components: the kernel's libraries, forked from Zeta Components](expcomponents.md):
  `se7enxweb/expcomponents-*` under Apache 2.0, the same `ezc` classes, the package map and the history
- [Exponential Components on PHP 8.6](expcomponents-php86.md): what was tested, what changed in each package,
  where problems could still appear and how to find and report them
- [Cache clears that move directories aside](cache-clear-rename-aside.md)
- [Keep the content and INI caches in Redis or Valkey](valkey-cache-hooks.md)
- [Static cache generator](static-cache-generator.md)
- [Static publishing: a static copy of a site for GitHub Pages and any static host](static-publishing.md)
- [Request shield: a web application firewall in front of every request](request-shield.md)
- [Image aliases made on demand](image-aliases-on-demand.md): computed while a page renders, made when the browser
  asks; WebP/AVIF, pre-generation, staging from production, Setup > Image aliases and `exp:image:alias`
- [Pages that expire on time: cache_until](cache-until.md): a template says until when its output is true
  (`{cache_until( 'tomorrow' )}`), and the view cache, cache-blocks, the HTTP cache, the response headers, Velocity, a
  CDN and LiteSpeed keep the page no longer; the time zone of new installations
- [The outline browser: /layout/set/outline/](outline-browser.md): any page as an outline that opens and closes,
  every page under it opening into its own outline, loaded on demand; keyboard, no-JS, light and dark, OPML data
- [Direct links to headings and sections: page anchors](page-anchors.md): ids and `#` links for every heading,
  section and card, an "On this page" list, scrolling below the header; one setting per siteaccess
- [Hover preloading: speculation rules](speculation-rules.md): the browser loads a link of the site while the pointer
  rests on it, so the click shows a page that is already there; anonymous visitors only, sign-in, edit, action and
  download links never; one setting per siteaccess
- [Cronjobs console](cronjobs-console.md), [Pausing cronjob parts](cronjob-pause.md),
  [Leaving out a cronjob part](cronjob-part-filter.md)
- [The event content/hide and the filters content/show and content/relocate](content-hide-event.md): react when a
  node is hidden or shown, keep a hidden node hidden, or refuse a move
- [Log rotation and pruning](log-rotation.md), [The log viewer](log-viewer.md),
  [Request logs: 404.log and security.log](request-logs.md)
- [Per-site settings inside extensions (multi-site hosting)](multi-site-ini-overrides.md)
- [Logs, INI cache and expiry timestamps per site (multi-site hosting)](multi-site-log-and-cache-paths.md)

## Databases

- [Choosing a database](../../help/choosing-a-database.md): every database of 6.0.15 in one matrix, and which one
  to take for one server, a cluster, a managed cloud database, a demo, analytics and imports, Windows
- [SQLite database support](sqlite-database.md)
- [MongoDB as the database](mongodb-database-support.md)
- [PostgreSQL database support](postgresql-database.md): the support level, requirements, settings, an install, the
  limits and the tested versions on one page
- [MariaDB and MySQL database support](mariadb-and-mysql-database.md): the same for MariaDB and MySQL, one driver
- [Oracle database support](oracle-database.md): the same for Oracle 19c and later through `ezoracle`
- [PostgreSQL 18 and 19](postgresql-18-and-19.md): supported versions and their tests, client versions, upgrading,
  and a cluster on 18 and 19
- [View counts across nodes](view-count-across-nodes.md): the page views of every node, host and web server of an
  installation, copied to and counted on one node (`exp:viewcount:collect`, `Nodes[]`, `LogFiles[]`)
- [Microsoft SQL Server driver](sqlserver-database-driver.md): `expSQLServerDB` for SQL Server 2017 to 2025 and Azure
  SQL, its PHP layers, settings, the installer, tests and the traceability of the old extension's problems
- [Databases of the PostgreSQL wire protocol](postgresql-wire-databases.md): `expPostgreSQLWireDB` and its profiles
  for CockroachDB, YugabyteDB, Spanner (PGAdapter), Neon, Supabase, Aurora, AlloyDB, TimescaleDB and Citus, and for
  QuestDB, Materialize, RisingWave and CrateDB as data tables; what works and what does not per database
- [ODBC driver](odbc-database-driver.md): `expODBCDB` for any database with an ODBC driver, the SQL dialect in the
  settings; what works per dialect (SQL Server, PostgreSQL, MariaDB, SQLite) on PDO_ODBC and PHP's odbc extension
- [ODBC platforms](odbc-platforms.md): Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol and Ingres
  through their vendors' ODBC drivers for data tables and `exp:odbc:import`
- [Firebird driver](firebird-database-driver.md): `expFirebirdDB` for Firebird 4 and 5 over pdo_firebird of PHP 8.4
  and later; a whole site, how the kernel's SQL is rewritten, what works and what does not
- [MS Access support](ms-access-support.md): `exp:access:import` (MDBTools on Linux, the Access ODBC driver on
  Windows) and the small `expMSAccessDB` driver; what Access can and cannot do
- [Databases that speak the MySQL protocol](mysql-wire-databases.md): TiDB, Vitess and PlanetScale, SingleStore,
  MariaDB Xpand, Aurora MySQL, Percona Server, Percona XtraDB Cluster, Dolt and OceanBase on the MySQL driver with a
  profile each, and StarRocks, Apache Doris and Manticore Search for data tables; what works and what does not
- [Databases that speak the MongoDB protocol](mongodb-wire-databases.md): FerretDB, Amazon DocumentDB and Azure Cosmos
  DB for MongoDB on the MongoDB adapter with a profile each; what was measured
- [Cloud document database imports](cloud-nosql-import.md): Amazon DynamoDB, Google Firestore and Datastore and Azure
  Cosmos DB for NoSQL over their HTTP APIs, `exp:dynamodb:import` and the others; import sources
- [Graph databases](graph-databases.md): Neo4j, Amazon Neptune, ArangoDB and SurrealDB for data tables and imports
- [IBM Db2 driver](db2-database-driver.md): `expDb2DB` for Db2 11.5 and 12.1 over pdo_ibm; a whole site, how the
  kernel's SQL is rewritten, what works and what does not, licences
- [IBM Informix driver](informix-database-driver.md): `expInformixDB` for Informix 14.10 and 15 over pdo_ibm through
  the DRDA listener; preparing the server, what works and what does not
- [DuckDB driver](duckdb-database-driver.md): `expDuckDBDB`, a whole site in one DuckDB file through PHP's FFI
  extension; one process writes at a time; what works and what does not
- [Apache Cassandra and ScyllaDB driver](cassandra-scylladb-driver.md): `expCassandraDB` and `expScyllaDB`, data table
  connections and `exp:cassandra:import` over CQL; why no site runs on them, with measurements
- [libSQL and Turso driver](libsql-database-driver.md): `expLibSQLDB` and `expTursoDB`, the SQLite driver over a libSQL
  server's HTTP API (sqld, Turso); a whole site on a server several web servers share; what works and what does not
- [Couchbase driver](couchbase-driver.md): `expCouchbaseDB`, the kernel's SQL as SQL++ through the Query service's REST
  API; data table connections and `exp:couchbase:import`; why no site runs on Couchbase, measured
- [Apache CouchDB driver](couchdb-driver.md): `expCouchDBDB`, tables as CouchDB documents, SQL answered on an
  in-memory SQLite copy; data table connections and `exp:couchdb:import`; why no site runs on CouchDB, measured
- [Key-value imports: Redis, Valkey, Riak KV, RethinkDB and RavenDB](key-value-imports.md): `exp:redis:import`,
  `exp:valkey:import`, `exp:riak:import`, `exp:rethinkdb:import` and `exp:ravendb:import` copy keys, buckets, tables and
  collections into tables; import sources, not site databases
- [Columnar databases: MonetDB and ClickHouse](columnar-databases.md): `expMonetDBDB`, a whole site on MonetDB over its
  protocol in plain PHP, one writer at a time; `expClickHouseDB`, ClickHouse over HTTP for data tables and imports, and
  why it cannot hold a site; what works and what does not, measured
- [SAP HANA driver](hana-database-driver.md): `expHANADB` for SAP HANA 2.0 and HANA Cloud through SAP's HANA ODBC
  driver; how the kernel's SQL is rewritten, literals bound, what works and what does not
- [SAP ASE driver](ase-database-driver.md): `expASEDB` for SAP Adaptive Server Enterprise (Sybase) 15.7 and 16.0 on
  the SQL Server driver, over FreeTDS or ODBC; written and tested without a server
- [Clustering in Exponential 6.0](clustering-overview.md): application servers, shared files, primary and replicas,
  caches, purges and health checks in one place, with every cluster page
- [Clustering on PostgreSQL: the DFS backend in the kernel](postgresql-dfs-cluster.md)
- [Clustering on SQLite: the one-node DFS backend in the kernel](sqlite-dfs-cluster.md)
- [Queries over id sets of any size: expDBInList and InListChunkSize](in-lists-of-any-size.md)
- [Clustering on MongoDB: the DFS backend in the kernel](mongodb-dfs-cluster.md)
- [Clustering on Oracle: the DFS backend in the kernel](oracle-dfs-cluster.md)
- [Clustering on SQL Server: the DFS backend in the kernel](sqlserver-dfs-cluster.md)
- [Read replicas: PostgreSQL, MySQL and MariaDB, Oracle](../../bc/6.0/postgresql-read-replica.md)
- [AdminNeo: the database manager behind the Database Source Editor](adminneo-database-manager.md)
- [Data tables: module tables as part of the system](data-tables.md): the catalogue of persistent classes, named
  database connections, classes on their own connection

## Rapid application development and extensions

- [RAD tools: extension wizards, catalogue, survey and health check](rad-tools.md)
- [Extensions in more than one folder](additional-extension-directories.md)
- [Class overrides from extensions: kernel, Composer and extension classes](autoload-overrides.md)
- [Setup > Extensions: loading order and safe saving](extension-loading-order.md)
- [Extension list: sort, inspect and download any extension](extension-list-and-downloads.md)
- [An extension can replace a kernel module](extension-module-override.md)
- [Access and view cache filters for extensions](access-and-cache-filters.md)
- [Content policy limitations of extensions](content-limitation-handlers.md)
- [Icon themes that live in your extension](icon-themes-in-extensions.md)
- [The website sidebar (expwt) in place of the website toolbar (ezwt)](website-sidebar.md): the move with
  `exp:wt:migrate-from-ezwt` and the upgrade step 6.0.15-expwt-enable
- [Pagelayout hooks: one place at the end of every page for extensions](pagelayout-hooks.md)
- [Content from plain values: expContentWriter](content-writer.md): the kernel creates, updates and removes content
  from text values in a few lines, for scripts, imports, migrations, integrations and the REST API
- [Remote services: the whole admin as an HTTP API (expservices)](remote-services-expservices.md)
- [A one-node DFS cluster in one command](cluster-commands.md): `exp:cluster:enable` and `exp:cluster:disable` make the
  share, the cluster tables and settings and move the files in (or back); the gateway rule is printed for the web server
- [Commands on other hosts and across a cluster](cluster-host-commands.md): `exp:host:run`, `exp:cluster:run`,
  `exp:cluster:cache clear`, `exp:cluster:deploy` and `exp:cluster:status` run on every host of `settings/cluster.ini` over ssh, PASS/FAIL per host
- [The GraphQL API: ask the content for exactly the fields a page needs](graphql.md): `/api/graphql`, a schema
  generated from the content classes, policies always applied, Setup > GraphQL with a playground,
  `exp:graphql:status`, `exp:graphql:schema` and `exp:graphql:query`
- [Exponential Tron: the MCP server layer](exponential-tron-mcp-server.md): AI agents work inside an installation
  as dedicated users, through expiring tokens, under the installation's policies, every call audited; stdio and
  HTTPS at `/tron/mcp`; programs in your own extensions (a required package, not active by default)
- [Request rules: decide what happens to a request before its view runs](request-rules.md)
- [Role and policy checks in templates](role-and-policy-template-operators.md)
- [PHP string functions as template operators](string-template-operators.md)
- [Template editor: create, order and edit overrides without touching INI files](template-editor-overrides.md)
- [Design > Templates: drag and drop override order](template-override-ordering.md)
- [Template path comments: see which template wrote which markup](template-path-comments.md)
- [Smarty templates (.stpl) next to .tpl, with a converter for whole designs](smarty-templates.md); the guides:
  [a first .stpl, step by step](../../guides/smarty-templates-tutorial.md),
  [writing and running .stpl templates](../../guides/smarty-templates.md),
  [operators and fetch functions](../../guides/smarty-templates-operators.md),
  [operator reference](../../guides/smarty-templates-operator-reference.md),
  [template functions and blocks](../../guides/smarty-templates-functions.md),
  [caching and performance](../../guides/smarty-templates-caching.md),
  [performance (Speed)](../../guides/smarty-templates-performance.md),
  [moving from .tpl to .stpl](../../help/template-language/moving-from-tpl-to-stpl.md),
  [the converter](../../guides/smarty-templates-converter.md),
  [migrating a design](../../guides/smarty-templates-migrating.md),
  [troubleshooting and FAQ](../../guides/smarty-templates-troubleshooting.md),
  [writing operators and functions](../../guides/smarty-templates-plugins.md),
  [security and escaping](../../guides/smarty-templates-security.md)
- [Twig templates (.twig) next to .tpl and .stpl, with converters in every direction](twig-templates.md); the guides:
  [a first .twig, step by step](../../guides/twig-templates-tutorial.md),
  [writing and running .twig templates](../../guides/twig-templates.md),
  [operators and fetch functions](../../guides/twig-templates-operators.md),
  [operator reference](../../guides/twig-templates-operator-reference.md),
  [template functions and tags](../../guides/twig-templates-functions.md),
  [caching](../../guides/twig-templates-caching.md),
  [performance (Speed)](../../guides/twig-templates-performance.md),
  [moving from .tpl to .twig](../../help/template-language/moving-from-tpl-to-twig.md),
  [the converter](../../guides/twig-templates-converter.md),
  [migrating a design](../../guides/twig-templates-migrating.md),
  [troubleshooting and FAQ](../../guides/twig-templates-troubleshooting.md),
  [writing operators and functions](../../guides/twig-templates-plugins.md),
  [security and escaping](../../guides/twig-templates-security.md),
  [writing Twig-native templates](../../guides/twig-templates-native.md),
  [recipes](../../guides/twig-templates-recipes.md),
  [debugging](../../guides/twig-templates-debugging.md),
  [Twig in your editor](../../guides/twig-templates-editors.md),
  [versions, upgrades and compatibility](../../guides/twig-templates-compatibility.md),
  [speed of the three template engines](../../guides/template-engines-speed.md),
  [templates side by side](../../help/template-language/tpl-twig-smarty-side-by-side.md),
  [the three template engines compared](../../guides/template-engines.md)
- [Debug output you can read at a glance and style](debug-output-improvements.md)
- [The Exp Debug bar](exp-debug-bar.md)

## Packages

- [ezpm: the package manager on the command line](ezpm-package-manager-cli.md)
- [The package wizard](package-wizard.md)
- [A package installer that survives big packages](package-installer-batching.md)
- [Look inside a package, compare it with your site, import single items](package-compare-and-import.md)
- [Package licenses and Semantic Versioning](package-licenses-and-versions.md)
- [About and Copyright pages](about-and-package-pages.md)

## Content management and the administration

- [The admin4 design](admin4-design.md)
- [The admin4l design: the admin page built from layouts](admin4l.md)
- [The responsive admin design (admin3)](admin3-responsive-admin.md)
- [Left sidebar width and font size](admin3-sidebar-width-and-font-size.md)
- [Exponential Admin UI: the adminui design and siteaccess](exp-adminui.md)
- [Choosing the administration design for your session](ui-switch-design.md)
- [Administration navigation: the top node, tabs and content browse](admin-content-tree-top-node.md)
- [Admin links follow permissions](admin-links-follow-permissions.md)
- [Hide admin tabs: HiddenTabs](hidden-admin-tabs.md)
- [Paging, sorting and page sizes in the administration interface](admin-list-paging.md)
- [Custom items per page](custom-items-per-page.md)
- [Preload Sites (administration interface)](preload-sites-view.md)
- [Quick location buttons](quick-location-buttons.md)
- [Bookmark folders](bookmark-folders.md)
- [Bookmarks of system pages](bookmarks-of-system-pages.md)
- [The content finder](content-finder.md)
- [Content jobs: large removes, copies and moves in the background](content-jobs.md)
- [The content checks: unreferenced objects, broken relations and missing files](content-checks.md)
- [Content classes: move an attribute to the top or the bottom](class-attribute-move-to-edge.md)
- [The sub-items list: 129 columns, presets and CSV export](subitems-table-options.md)
- [Copy selected sub-items](subitems-copy-selected.md)
- [Removing and hiding: the check of reverse relations](reverse-relation-check.md)
- [The trash shows who trashed an item and where it was](trash-who-and-where.md)
- [Version preview in other view modes](version-preview-view-modes.md)
- [Publish without notification](publish-without-notification.md)
- [The online editor on TinyMCE 8 (opt-in, next to TinyMCE 3)](online-editor-tinymce8.md)
- [The custom tag library: typed custom tags with a template per output](custom-tag-library.md)
- [The custom tag library in CI: sharded tests, WCAG 2.2 AA, translations and a 45,000-tag smoke test](custom-tag-library-ci.md)
- [The custom tag catalog in the editors: search, favorites, live preview, typed widgets, slash insert](custom-tag-editors.md)
- [The custom tag gallery and roadmap](custom-tag-gallery.md)
- [Setup > Custom tags: catalog, live previews, switching, usage and presets](custom-tag-admin.md)
- [Rich text: characters above U+FFFF and TeX source in custom tags](rich-text-supplementary-characters-and-tex-source.md)
- [PDF export](pdf-export.md)
- [RSS: Apple Podcasts feeds, a paged feed list and safer exports](rss-podcast-and-feed-list.md)
- [jQuery 4 in the admin, and YUI gone](jquery4-and-yui-removal.md)
- [The help system: the documentation inside the administration](help-system.md)
- [Help maintained as content](help-content.md)

## Sites, languages and digital experience

- [Layouts and whole sites from a spec, with or without AI: validate, plan, apply, export, and a site built at install](ai-layouts-site-from-a-spec.md)
- [Links to content of another site of a multisite installation](multisite-cross-site-links.md)
- [Siteaccess by host prefix, and the redirect to the language](siteaccess-host-and-language-matching.md)
- [Importing and exporting URL maps: old addresses kept after a move, with undo](url-map-import-export.md)
- [Translations and languages](translations-and-languages.md)
- [Right-to-left languages in the administration](right-to-left.md)
- [Interface language and the UI switch](ui-switch.md)
- [Switching designs on a front siteaccess](front-design-switch.md)
- [The interface language list: every language, the most needed first](ui-switch-languages.md)
- [The grouped country list](country-groups.md)
- [A useful robots.txt out of the box](robots-txt.md)
- [The product is called Exponential](rebranding-to-exponential.md)

## E-commerce

- [Store dashboard and order statuses](store-dashboard.md)
- [Permanent order receipts](order-receipts.md)
- [My orders: a customer's own order list](my-orders.md)
- [Sort the order list by any column](order-list-sorting.md)
- [Which siteaccess an order came from](order-siteaccess.md)

## Users, permissions and security

- [The audit trail: who did what, and proof that nobody changed the record](audit-trail.md)
- [The secret store: passwords and keys of the tools, encrypted, by name](secret-store.md)
- [Preview links: a draft for a reviewer without an account, signed, expiring and revocable](preview-links.md)
- [The preview in the siteaccess and on the host the content belongs to](preview-in-owning-siteaccess.md): multisite installations with one siteaccess per host
- [Content Security Policy](content-security-policy.md)
- [Review hold: no editing or publishing of a page until a reviewer releases it](review-hold.md), and the auto-hold of visitors' submissions
- [Content edit locks: one editor per object and language at a time](content-edit-locks.md), shown on the edit page and in the API
- [Recent content: the newest content, held submissions and actions on a selection](moderation.md)
- [Safe redirects and "back to where you came from"](safe-redirects.md)
- [Fixes from the Opencontent and Mugo Web forks: limits, one-line logs and safer defaults](legacy-fork-fixes.md):
  `MaxPathDepth`, one-line `eZLog` entries, REST listeners, the upload blacklist, the subtree `HardLimit`
- ["This form has expired": form token refusals](form-expired-page.md)
- [SOAP calls over HTTPS: certificates of an internal CA](soap-client-tls.md)
- [Changing your password](modern-password-change.md)
- [Change password at next sign-in](password-change-at-next-sign-in.md)
- [Second step on the other sign-in paths: REST, WebDAV, SOAP, expservices; app passwords](second-factor-on-other-sign-in-paths.md)
- [Reset a user password from the command line](reset-user-password.md)
- [User management from the console: the exp:user commands for accounts, groups, roles, sessions, import and export](user-management-from-the-console.md)
- [Check user accounts](user-hygiene.md)
- [User audit log: who changed, signed in or was refused, per account](user-audit.md)
- [Your devices: signed-in sessions per user, signed out for good, an e-mail about a new device](user-sessions.md)
- [Signed links in the "New user registered" mail](registration-admin-links.md)
- [Administrators approve new editor accounts](editor-account-approval.md)
- [Roles: policy IDs, sorting and order buttons](role-policy-order.md)
- [The users and groups of a role, a page at a time](role-assignment-paging.md)
- [Permission checks for users with many role assignments](permission-checks-for-many-assignments.md)
- [Faster access arrays for users with many role assignments](access-array-prefetch.md)
- [Notifications: the user's guide](notifications.md)
- [User notifications: the user's guide](user-notifications.md)
- [User notifications: the administrator's guide](user-notifications-administrator.md)
- [E-mail preferences: the user's guide](mail-preferences.md)
- [Reading mailboxes: the shared rules](mail-receive.md): automatic replies, delay notices, one failing account
  or message, deleting after storing, fake IMAP and POP3 servers for tests

## The Exponential Platform line

- [Exponential Platform DXP skeleton: create-project and a documented install](platform-dxp-skeleton.md)
- [Exponential Platform Nexus: a finished site in minutes](platform-nexus-starter.md)
- [The Exponential Platform administration interface](platform-admin-ui-fork.md)
- [Layouts on the platform: the layouts-core fork](platform-layouts-core-fork.md)
- [Site bundles, metadata and the Twig tools of the platform](platform-site-bundles.md)
- [SQLite for Exponential Platform: no database server needed](platform-sqlite-install.md)
- [PHP 8.4 and 8.5 for the older Symfony stack: the framework forks](platform-php85-framework-forks.md)
- [Legacy bridge: run Exponential 6 inside the Symfony platform](legacy-bridge.md)

## Documentation status for 6.0.15

The documentation of 6.0.15 was checked against the code on main on 27 and 28 November 2026: the history since the
6.0.14 tag (7,095 commits), every `exp:*` console command (146, each documented in English and German), every
setting added to `settings/*.ini` since 6.0.14 (1,393 keys) and every database driver in `lib/ezdb/classes/`. What
was missing, stale or thin, and what was done:

| Area | Was | Now (English and German) |
|---|---|---|
| Databases: the support statement and matrix | stale: SAP HANA and SAP ASE missing from the matrix; the SAP, Cassandra, ClickHouse and MonetDB drivers called "in development" although they are on main | [Database support](../../help/database-support.md) and [Choosing a database](../../help/choosing-a-database.md) list every driver on main, with the planned databases (no code yet) instead of the old paragraph |
| Databases: per driver | complete: a feature page for every driver | unchanged; see [Databases](#databases) |
| Setup wizard: the database list (order, the label MariaDB / MySQL Improved, SAP HANA and MonetDB offered, SQL Server over ODBC) | stale | [chapter 5, Choose database system](../../install/05-setup-wizard.md#535-choose-database-system): every offer with its condition, the order, the defaults for SAP HANA, MonetDB, libSQL and Turso |
| Setup wizard on an installed site (the guard) | complete | unchanged: [The setup wizard on an installed site](../../bc/6.0/setup-wizard-on-installed-site.md) |
| Exponential Tron, the MCP server layer | missing; nine pages said Exponential ships no MCP server | new: [Exponential Tron: the MCP server layer](exponential-tron-mcp-server.md); the integration, AI agent and standards pages corrected |
| xne (Exponential Network), the upgrade tool | thin: named in passing | new: [Upgrading with xne](../../guides/upgrading-with-xne.md); chapter 11 points to it; the MongoDB and Oracle upgrade proofs corrected |
| Velocity: the settings that take a site over from Apache (`DropMaster`, `MimeTypes`, `DefaultCharset`, `StaticRoots[]`, error documents, the host fallback) | missing | [Velocity engines: taking a site over from Apache](../../bc/6.0/velocity-engines.md#taking-a-site-over-from-apache-what-velocityini-adds) |
| HTTP cache in a cluster: `SharedStateCacheTime` | missing | [The HTTP cache](../../bc/6.0/httpcache.md) |
| Console commands (`exp:*`) | complete | unchanged |
| Velocity and `exp:velocity`, expqueue and jobs, Layouts, image aliases, the request shield, the admin4 design, Windows | present, with feature, guide and help pages in both languages | not re-read line by line against the latest commits in this pass |

**Still open, to schedule:**

1. A line-by-line pass of the pages of Layouts, expqueue and content jobs, image aliases, the request shield, the admin4
   design and Windows against the commits of 20 to 27 November 2026.
2. The administration of xne inside an installation (Setup > Network, `exp:network:*`) when it lands; today it is
   planned only.
3. Exponential Tron's own manual (`extension/tron/doc/`) is in English only; the kernel's feature page is in both
   languages.
4. The database pages state what xne does not yet upgrade (the drivers added in 6.0.15); they change when xne does.
