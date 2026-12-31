---
title: Console commands
audience: developer, admin
category: examples
order: 0
summary: Every ./console command with its help text, options and aliases.
keywords: Console commands, examples, reference
type: generated
generated: exp:help:examples
---
# Console commands

Every command of `./console` (`bin/php/console`): each `bin/php/<name>.php` is `exp:<name>`, a script may add aliases with `@alias`. The help text and the options are read from the code, so they match `--help`. `./console list` shows them on a machine; `./console help <command>` prints one command's help.

| Command | Aliases | What it does |
|---|---|---|
| [exp:accesscheck](accesscheck.md) | exp:access:check | Check what a user may do with a node or object (content/read, edit, ...) and which limitation refuses it |
| [exp:addanonymouspublicpolicies](addanonymouspublicpolicies.md) |  | Give the Anonymous role the public policies it lacks: user/register, rss/feed, graphql/query, tags/view, the newsletter's public views (dry run unless --apply) |
| [exp:adddefaultstates](adddefaultstates.md) |  | Give every content object the default state of each state group it has no state of (dry run unless --apply) |
| [exp:addeditorpolicies](addeditorpolicies.md) |  | Give the Editor role the everyday policies it lacks: content/hide, content/restore, content/reverserelatedlist, ezmultiupload, the image editor, the own account, the UI switch, the class sets of editorpolicies.ini, no duplicates (dry run unless --apply) |
| [exp:addexphelpreadpolicy](addexphelpreadpolicy.md) | exp:help-grant | Grant exphelp/read (the help system) to the Editor role or the roles named (dry run unless --apply) |
| [exp:addmembermanagement](addmembermanagement.md) |  | Set up member management from membermanagement.ini: the role that lets a group (default Editors) manage the accounts of another (default Members), never Administrator users or Editors (dry run unless --apply) |
| [exp:addoauthauthorizepolicy](addoauthauthorizepolicy.md) |  | Grant oauth/authorize to the roles that let users sign in (6.0.15 upgrade; dry run unless --apply) |
| [exp:adduserapproval](adduserapproval.md) |  | Set up the approval of new accounts in a user group (default: new Editors wait for the Administrator users): the workflow event on content/publish before and the role that lets the requesters create such accounts; --mode=section sets up the optional alternative, a section Staff with the plain approval event (both a dry run unless --apply) |
| [exp:audit](audit.md) |  | Audit log: tail, show one event, verify the hash chains, list the channels |
| [exp:benchmark](benchmark.md) | exp:bench | Measure this installation: page timings over HTTP, A/B between servers, kernel probes, regression check |
| [exp:cache](cache.md) |  | Clear and inspect caches by tag, id or all: content, static, HTTP, Velocity, OPcache, APCu |
| [exp:changelog](changelog.md) |  | The changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md): list them, or fold them into the release's changelog |
| [exp:changelog2xmltext](changelog2xmltext.md) |  | Convert a Changelog file to XML text format and print it to standard output |
| [exp:checkclasses](checkclasses.md) |  | Load every declared class and report the ones PHP refuses to load |
| [exp:checkcodestyle](checkcodestyle.md) |  |  |
| [exp:checkdbfiles](checkdbfiles.md) |  | Verify the database update files against the upgrade path; reports missing or stray files |
| [exp:checkmanifest](checkmanifest.md) |  |  |
| [exp:cleanuppolicies](cleanuppolicies.md) |  | Remove policies of modules that no longer exist (dry run unless --apply) |
| [exp:cleanuprss](cleanuprss.md) |  | Trim RSS-imported content, keeping the newest items of each active import (dry run unless --apply) |
| [exp:cleanupversions](cleanupversions.md) |  | Remove archived content versions beyond the VersionManagement limits (dry run unless --apply; -n: do not wait; --class, --subtree: only those) |
| [exp:clusterize](clusterize.md) |  | Move var files into the database cluster storage (-u moves them back) |
| [exp:clusterpurge](clusterpurge.md) |  | Physically purge the cluster files of the given scopes (--scopes=scope1,scope2; dry run unless --apply) |
| [exp:collaborationsampledata](collaborationsampledata.md) | exp:collaboration:sample-data | Build sample content for the collaboration tool (approvals, comments, groups), or remove it again (dry run unless --apply) |
| [exp:configphp](configphp.md) | exp:config:list, exp:config:get, exp:config:set, exp:config:unset | List, read, set and unset the define() settings of config.php, typed and checked with php -l, documented by config.php-RECOMMENDED (set and unset: dry run unless --apply) |
| [exp:contentcheck](contentcheck.md) | exp:content-check | Content checks: build the reference index, list the unused assets and the broken relations below a node, list the missing files, scan the storage files (report only; --fix, --quarantine and --fix-permissions are a dry run unless --apply) |
| [exp:convertezenumtoezselection](convertezenumtoezselection.md) |  |  |
| [exp:convertprice2multiprice](convertprice2multiprice.md) |  | Convert content objects with 'price' datatype attributes to 'multiprice' |
| [exp:dfscleanup](dfscleanup.md) |  | Check database and DFS files against each other (-S, -B) and delete nonexistent ones (-D) |
| [exp:expaccessimport](expaccessimport.md) | exp:access:import | Import the tables of a Microsoft Access file (.accdb, .mdb) into the site's database or a data table connection |
| [exp:expapicontract](expapicontract.md) | exp:api:contract | The contract of the headless APIs of a siteaccess: API version, kernel version, the hash of the OpenAPI document and of the GraphQL schema; --check fails when a hash differs (drift in CI) |
| [exp:expapicontractcheck](expapicontractcheck.md) | exp:api:contract:check | Check the contract of the content API against the last exported OpenAPI document: a class change that breaks generated clients (a removed class or field that was not deprecated first, a changed type or nullability) fails |
| [exp:expapiezjscoreinventory](expapiezjscoreinventory.md) | exp:api:ezjscore:inventory | The ezjscore server functions of a siteaccess, classified for the services bridge: headless-useful, ui-only, unsafe or dead; counts per class, every function with its reason, the allowlist lines of the useful ones |
| [exp:expapiopenapiexport](expapiopenapiexport.md) | exp:api:openapi:export | Write the OpenAPI 3.1 document of the content API of a siteaccess, generated from its content classes (or the core document without classes), for code generators and CI |
| [exp:expapioperationsexport](expapioperationsexport.md) | exp:api:operations:export | Write the reference OpenAPI document of the feature sets: the core document of the content API with the operations of every available provider, switched on or not (what @exponentialcms/api is generated from) |
| [exp:exparangodbimport](exparangodbimport.md) | exp:arangodb:import | Import the document and edge collections of a ArangoDB database into the site's database or a data table connection |
| [exp:expbackfillordersiteaccess](expbackfillordersiteaccess.md) |  | Infer the siteaccess of orders placed before ezorder.siteaccess was recorded (dry run unless --apply) |
| [exp:expbuild](expbuild.md) | exp:build | Prepare an installation for a read-only code directory: autoloads, INI and template caches, translations, packed assets, the writable link |
| [exp:expcassandraimport](expcassandraimport.md) | exp:cassandra:import | Import the tables of an Apache Cassandra or ScyllaDB keyspace into the site's database or a data table connection |
| [exp:expclustercache](expclustercache.md) | exp:cluster:cache | Clear the caches of this installation on every host of settings/cluster.ini: every cache (with the Valkey keys of the cache clear listeners) and Velocity's response cache |
| [exp:expclusterdeploy](expclusterdeploy.md) | exp:cluster:deploy | Deploy this installation on every host of settings/cluster.ini: exp:velocity deploy on each, with the host's own options |
| [exp:expclusterdisable](expclusterdisable.md) | exp:cluster:disable | Take a one-node DFS cluster made by exp:cluster:enable back to a single file system: the files moved back, the settings out; a dry run unless --apply |
| [exp:expclusterenable](expclusterenable.md) | exp:cluster:enable | Make the installation a one-node DFS cluster: the share, the cluster tables, the settings, the files moved in; a dry run unless --apply |
| [exp:expclusterhosts](expclusterhosts.md) | exp:cluster:hosts | List the hosts of settings/cluster.ini and check their settings; --check also logs in on each |
| [exp:expclusterrun](expclusterrun.md) | exp:cluster:run | Run a console command (or, with --shell, a command line) in this installation on every host of settings/cluster.ini, over ssh |
| [exp:expclusters3check](expclusters3check.md) | exp:cluster:s3:check | Check the S3 DFS backend: settings, bucket access (write, read, list, delete a test object), orphans |
| [exp:expclusters3migrate](expclusters3migrate.md) | exp:cluster:s3:migrate | Copy the files of the cluster metadata from the DFS share (NFS or local) into the S3 bucket; resumable |
| [exp:expclusterstatus](expclusterstatus.md) | exp:cluster:status | The state of this installation on every host of settings/cluster.ini: version, PHP, git head, maintenance and Velocity |
| [exp:expcontentjob](expcontentjob.md) |  | Run, list, resume and cancel content jobs: large subtree removes and copies in batches |
| [exp:expcustomtagexport](expcustomtagexport.md) | exp:customtag:export | Write the manifest of the custom tag library (JSON, translated labels on request), for the draft generator and the parity check of the Exponential Platform custom tag library |
| [exp:expcustomtagparity](expcustomtagparity.md) | exp:customtag:parity | Compare the custom tag library with the Exponential Platform custom tag library (exponential:custom-tags:list --json): ids, aliases, inline, attributes, types, options |
| [exp:expcosmosdbimport](expcosmosdbimport.md) | exp:cosmosdb:import | Import the containers of an Azure Cosmos DB for NoSQL database into the site's database or a data table connection |
| [exp:expcouchbaseimport](expcouchbaseimport.md) | exp:couchbase:import | Import the collections of a Couchbase scope into the site's database or a data table connection |
| [exp:expcouchdbimport](expcouchdbimport.md) | exp:couchdb:import | Import the documents of an Apache CouchDB database into the site's database or a data table connection |
| [exp:expdatastoreimport](expdatastoreimport.md) | exp:datastore:import | Import the kinds of Google Cloud Datastore (or Firestore in Datastore mode) into the site's database or a data table connection |
| [exp:expdynamodbimport](expdynamodbimport.md) | exp:dynamodb:import | Import the tables of an Amazon DynamoDB region into the site's database or a data table connection |
| [exp:expencryption](expencryption.md) | exp:encryption:status, exp:encryption:selftest, exp:encryption:keys:list, exp:encryption:keys:generate, exp:encryption:keys:import, exp:encryption:keys:export, exp:encryption:keys:rotate, exp:encryption:keys:recover, exp:encryption:encrypt, exp:encryption:decrypt, exp:encryption:reencrypt, exp:encryption:shop:reencrypt, exp:encryption:shop:anonymize, exp:encryption:shop:export | The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute |
| [exp:expfetch](expfetch.md) | exp:info, exp:about | The system card: the Exponential "e" next to the facts of this installation, its engine and its machine, with health hints (exp:info adds an inventory, exp:about the project) |
| [exp:expfirestoreimport](expfirestoreimport.md) | exp:firestore:import | Import the collections of a Google Cloud Firestore database into the site's database or a data table connection |
| [exp:expgraphqlbench](expgraphqlbench.md) | exp:graphql:bench | Measure the speed of the GraphQL API against decision 18: cached GET, 304, cached POST, a cached answer through the kernel and an uncached query, N requests each, with median, p95 and max |
| [exp:expgraphqldisable](expgraphqldisable.md) | exp:graphql:disable | Switch the GraphQL API, or only its mutations, off for every siteaccess or for some; a dry run unless --apply |
| [exp:expgraphqlenable](expgraphqlenable.md) | exp:graphql:enable | Switch the GraphQL API on in one command: the siteaccesses, the mutations, CORS for a front end, an API key, the schema, a curl example; a dry run unless --apply |
| [exp:expgraphqlkeys](expgraphqlkeys.md) | exp:graphql:keys | The personal API keys of the GraphQL API: list them, make one for a user (the token is shown once) or revoke one; a dry run unless --apply |
| [exp:expgraphqlpersist](expgraphqlpersist.md) | exp:graphql:persist | Store GraphQL queries on the server as persisted queries (called by name or SHA-256), list them or remove them; a dry run unless --apply |
| [exp:expgraphqlpublickey](expgraphqlpublickey.md) | exp:graphql:public-key | Make the public read key of a front end in one command: a role, a user group and a user that only read, then the key (shown once); list or revoke the public keys; a dry run unless --apply |
| [exp:expgraphqlquery](expgraphqlquery.md) | exp:graphql:query | Run a GraphQL query from the console, as a user of the installation (anonymous unless --as names one), and print the answer |
| [exp:expgraphqlschema](expgraphqlschema.md) | exp:graphql:schema | Print or write the GraphQL schema of a siteaccess: the schema language (sdl), the introspection result (json) or the classes and their fields (summary) |
| [exp:expgraphqlschemaexport](expgraphqlschemaexport.md) | exp:graphql:schema:export | Write the GraphQL schema of a siteaccess in the schema language (SDL) with its hash beside it (<file>.sha), for code generators and CI |
| [exp:expgraphqlstarter](expgraphqlstarter.md) | exp:graphql:starter | Generate a starter front end (Next.js, Nuxt, Astro, plain HTML or Expo) that reads the site through the GraphQL API, with queries from the live schema; a dry run unless --apply |
| [exp:expgraphqlstatus](expgraphqlstatus.md) | exp:graphql:status | The GraphQL API of a siteaccess: switched on or off, end point, library, limits, introspection, naming, schema hash, classes and datatypes without a mapping |
| [exp:expgraphqlwebhooks](expgraphqlwebhooks.md) | exp:graphql:webhooks | The webhooks of the GraphQL API: list them, add or change one (with a new signing secret), remove one, move those of settings/override into the database, give one a new signing secret (with a grace period), send a test, send deliveries again, deliver now, read the delivery log; a dry run unless --apply |
| [exp:exphelp](exphelp.md) | exp:help | The help system on the command line: build and describe the index of doc/, search it, show a page's metadata, check its links and images |
| [exp:exphelpcontent](exphelpcontent.md) | exp:help:content | Help maintained as content: create the help classes, sections, states, tree and roles (idempotent), check the topics against the style guide, seed the glossary and topics, report and uninstall (the changing actions are a dry run unless --apply) |
| [exp:exphelpexamples](exphelpexamples.md) | exp:help:examples | Generate the reference examples of the help below doc/eng-us/examples/ from the code: template operators and functions, fetch functions, module views, policies, INI settings, datatypes, workflow events, cronjobs, console commands and extension points |
| [exp:exphostrun](exphostrun.md) | exp:host:run | Run a console command (or, with --shell, a command line) in this installation on one host of settings/cluster.ini, over ssh |
| [exp:expi18ndraft](expi18ndraft.md) | exp:i18n:draft | Bring new source strings into every catalogue of a translation directory: machine-drafted with the glossary, or from worklists a translator filled in, checked by the rules of TRANSLATING.md before anything is written; --check for CI |
| [exp:expimagealias](expimagealias.md) | exp:image:alias | Image aliases made on demand: status, generate, regenerate, purge, resync and test, in the process or as jobs |
| [exp:expimagealiasdrain](expimagealiasdrain.md) |  | Make the image aliases waiting in the backlog of this server, as a process of its own (started by a web request) |
| [exp:explanguageextra](explanguageextra.md) | exp:language:extra | Switch content languages beyond the 62nd on or off, and show what stands against it; without an argument it only shows the state |
| [exp:explanguagepurgeleftovers](explanguagepurgeleftovers.md) | exp:language:purge-leftovers | Remove what removed content languages left behind (drafts and old versions, names, URL aliases, states, tags, workflow events), so that their places are free for other languages; a dry run unless --apply |
| [exp:explogs](explogs.md) | exp:logs | The log viewer on the command line: list the log files, follow one, search them and their rotations, find an error reference and the lines of its request (masked by default); rotate logs and prune their archives (dry run unless --apply) |
| [exp:exploremipsumfill](exploremipsumfill.md) | exp:loremipsum | Fill a translation of objects in a test language (Lorem Ipsum, qlo-ZZ) with lorem ipsum text (dry run unless --apply) |
| [exp:explovestack](explovestack.md) | exp:lovestack | Check an installation coming from LoveStack (read-only), and record its database as Exponential's (migrate) |
| [exp:expmigrationcaption](expmigrationcaption.md) | exp:migration:caption | Take a caption of the installation now (database, storage, settings, the commits of the code), or list the captions; a dry run unless --apply |
| [exp:expmigrationcheck](expmigrationcheck.md) | exp:migration:check | Check migration files without running them: names, headers, order, PHP syntax and classes (the lint for CI) |
| [exp:expmigrationconvert](expmigrationconvert.md) | exp:migration:convert | Convert YAML migrations of the migration bundle of the Symfony based platform into YAML migrations of Exponential: a file or every .yml file of a folder, step by step, what does not convert listed at the top of the new file; a dry run unless --apply |
| [exp:expmigrationdeploy](expmigrationdeploy.md) | exp:migration:deploy | Deploy this installation's migrations to one or many remotes at once, in sync: preflight and verify on all, then switch all, or take all back |
| [exp:expmigrationdryrun](expmigrationdryrun.md) | exp:migration:dry-run | Dry run of the pending migrations: the plan, and with --simulate a run in a transaction that is rolled back (--diff shows what changed) |
| [exp:expmigrationgenerate](expmigrationgenerate.md) | exp:migration:generate | Write a new migration file: --skeleton writes an empty migration (PHP, or with --type=yml, sql, ini or graphql that kind); --from-recording turns a recording of changes into a YAML migration; --from-content, --from-class, --from-role, --from-section and --from-settings turn what the installation has into one; --from-diff turns what changed since a caption, another installation or a database dump into one; a dry run unless --apply |
| [exp:expmigrationheal](expmigrationheal.md) | exp:migration:heal | Self-healing before a migration run: a stale run lock, missing migration folders, file modes, caches (what a deploy may fix on a remote) |
| [exp:expmigrationmigrate](expmigrationmigrate.md) | exp:migration:migrate | Run the pending migrations: a dry run unless --apply; captions before and after, restore on failure, commit, tag and push |
| [exp:expmigrationpush](expmigrationpush.md) | exp:migration:push | Push the migration runs whose push failed (push state pending) to the remote of the migrations repository; a dry run unless --apply |
| [exp:expmigrationrecorddiscard](expmigrationrecorddiscard.md) | exp:migration:record:discard | Discard a recording of changes: the recording and every event it captured are removed (a running one stops recording); a dry run unless --apply |
| [exp:expmigrationrecordlist](expmigrationrecordlist.md) | exp:migration:record:list | List the recordings of changes, running and stopped, the newest first, with their kind, state and number of events |
| [exp:expmigrationrecordshow](expmigrationrecordshow.md) | exp:migration:record:show | Show a recording of changes: every event it captured as the migration step it stands for, or with --plan the steps a migration of it would have |
| [exp:expmigrationrecordstart](expmigrationrecordstart.md) | exp:migration:record:start | Start a recording of changes: one user's own changes (a session recording) or every change of the site (--site-wide), kept as the steps of a YAML migration; a dry run unless --apply |
| [exp:expmigrationrecordstatus](expmigrationrecordstatus.md) | exp:migration:record:status | The recordings of changes that run: the site-wide window and the user's own recording, with how much each has recorded; repairs the file of running recordings |
| [exp:expmigrationrecordstop](expmigrationrecordstop.md) | exp:migration:record:stop | Stop a recording of changes: the one named, a user's own (--user) or the site-wide window (--site-wide); its events stay for exp:migration:generate --from-recording; a dry run unless --apply |
| [exp:expmigrationremotelist](expmigrationremotelist.md) | exp:migration:remote:list | The remotes migrations can be deployed to (migration.ini [RemoteSettings]), with their groups and any problem of their settings; connects to none |
| [exp:expmigrationremotestatus](expmigrationremotestatus.md) | exp:migration:remote:status | The migration state of remotes, read in parallel (reachable, version, lock, done, pending, failed), whether they are in sync, and the latest deploys |
| [exp:expmigrationreposplit](expmigrationreposplit.md) | exp:migration:repo:split | Split the migrations folder of the installation's git checkout into a repository of its own with its history (every commit that changed it, same authors, dates and messages); a dry run unless --apply |
| [exp:expmigrationresume](expmigrationresume.md) | exp:migration:resume | Resume a migration run that failed or was interrupted: the migrations still pending run again; a dry run unless --apply |
| [exp:expmigrationrollback](expmigrationrollback.md) | exp:migration:rollback | Take migrations back: a run (its caption restored), one migration (its down()) or, for experts, any caption; a dry run unless --apply |
| [exp:expmigrationstatus](expmigrationstatus.md) | exp:migration:status | Migration status: every migration with its state (done, pending, not-needed, failed, unknown), the latest runs and what waits |
| [exp:expneo4jimport](expneo4jimport.md) | exp:neo4j:import | Import the node labels and relationship types of a Neo4j database into the site's database or a data table connection |
| [exp:expneptuneimport](expneptuneimport.md) | exp:neptune:import | Import the node labels and relationship types of a Amazon Neptune database into the site's database or a data table connection |
| [exp:expoauthclient](expoauthclient.md) | exp:oauth:client | Register and list OAuth clients: public clients for mobile, desktop and browser applications (PKCE, no secret) and confidential ones, with several redirect URIs |
| [exp:expoauthkeys](expoauthkeys.md) | exp:oauth:keys | The keys OpenID Connect signs ID tokens with: list them, rotate the active key (the old one stays published for the grace period) or remove expired ones; a dry run unless --apply |
| [exp:expodbcimport](expodbcimport.md) | exp:odbc:import | Import the tables of an ODBC platform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) into the site's database or a data table connection |
| [exp:exppatterncatalogue](exppatterncatalogue.md) |  |  |
| [exp:expradsurvey](expradsurvey.md) | exp:rad:survey | Print how many extension points this installation has and what they are, as text, JSON or Markdown, and check or refresh the documented numbers |
| [exp:expravendbimport](expravendbimport.md) | exp:ravendb:import | Import the collections of a RavenDB database into the site's database or a data table connection |
| [exp:expreadonlycheck](expreadonlycheck.md) | exp:readonly:check | List every path the kernel writes to that is not inside the writable directory of a read-only installation |
| [exp:expredisimport](expredisimport.md) | exp:redis:import | Import the keys of a Redis database (hashes, JSON strings and documents) into the site's database or a data table connection |
| [exp:exprepair](exprepair.md) |  | Repair queue of the missing-libraries error page: --create-key, --disable, --status, --run |
| [exp:exprethinkdbimport](exprethinkdbimport.md) | exp:rethinkdb:import | Import the tables of a RethinkDB database into the site's database or a data table connection |
| [exp:expriakimport](expriakimport.md) | exp:riak:import | Import the buckets of a Riak KV bucket type into the site's database or a data table connection |
| [exp:expstaticbuild](expstaticbuild.md) | exp:static:build | Build a static copy of a target's siteaccess into its folder (static publishing): crawled as the anonymous user, links rewritten, files collected, extras and manifest written |
| [exp:expstaticdiff](expstaticdiff.md) | exp:static:diff | What the last static build of a target changed, whether its folder still matches the manifest, and whether every link of it works when served below a path |
| [exp:expstaticdns](expstaticdns.md) | exp:static:dns | Check the DNS records of a custom domain for GitHub Pages: the A, AAAA and CNAME records compared with GitHub's addresses, and what to change |
| [exp:expstaticgithub](expstaticgithub.md) | exp:static:github | Set a static publishing target up on GitHub (the repository, GitHub Pages from the branch or Actions, the custom domain, HTTPS), show its state there, or sign in with GitHub |
| [exp:expstatickeys](expstatickeys.md) | exp:static:keys | Make or show the SSH deploy key of a static publishing target: ed25519, the private half in the secret store, the public half to add to the repository |
| [exp:expstaticpublish](expstaticpublish.md) | exp:static:publish | Publish a target's static build (static publishing): commit it in the target's git repository, tag it static/<target>/<n> and push it, never forced |
| [exp:expstaticpush](expstaticpush.md) | exp:static:push | Push the static publishing targets whose push failed again (runs with push state pending), never forced |
| [exp:expstaticrollback](expstaticrollback.md) | exp:static:rollback | Roll a static publishing target back to an earlier publish: a new commit with the files of that tag, tagged and pushed; the history stays |
| [exp:expstaticserve](expstaticserve.md) | exp:static:serve | Preview the static build of a target locally: PHP's built-in web server serves its folder below the target's base path, as GitHub Pages serves a project site |
| [exp:expstaticstatus](expstaticstatus.md) | exp:static:status | The state of a static publishing target: its git repository, the credential (never its value), the last runs, waiting pushes and stale pages |
| [exp:expstatictargets](expstatictargets.md) | exp:static:targets | List the targets of static publishing (staticcache.ini [Target_<id>]) with their siteaccess, links and folder, and check each one |
| [exp:expsurrealdbimport](expsurrealdbimport.md) | exp:surrealdb:import | Import the tables and relation tables of a SurrealDB database into the site's database or a data table connection |
| [exp:exptemplatecheck](exptemplatecheck.md) | exp:template:check, exp:template:lint, exp:template:convert:check | Check templates of every engine (.tpl, .stpl, .twig, .html.twig) for valid syntax: files, directories, designs, extensions, siteaccesses; levels syntax/compile/strict; text, json, jsonl, junit, checkstyle, github and sarif output |
| [exp:exptemplateconvert](exptemplateconvert.md) | exp:template:convert | Convert the templates of a design from one template engine to another (--from-engine, --to-engine: tpl, stpl, twig); --dry-run, --file, --force, --override-ini, --twig-suffix |
| [exp:exptemplateconvertdiff](exptemplateconvertdiff.md) | exp:template:convert:diff | Print the conversion of one template to another engine on stdout, without writing anything (--file, --to-engine, --from-engine) |
| [exp:exptemplateconvertstpltotpl](exptemplateconvertstpltotpl.md) | exp:template:convert:stpl-to-tpl | Convert the Smarty templates (.stpl) of a design to Exponential templates (.tpl); --dry-run, --file, --force, --override-ini |
| [exp:exptemplateconvertstpltotwig](exptemplateconvertstpltotwig.md) | exp:template:convert:stpl-to-twig | Convert the Smarty templates (.stpl) of a design to Twig templates (.twig); --dry-run, --file, --force, --override-ini, --twig-suffix |
| [exp:exptemplateconverttpltostpl](exptemplateconverttpltostpl.md) | exp:template:convert:tpl-to-stpl | Convert the Exponential templates (.tpl) of a design to Smarty templates (.stpl); --dry-run, --file, --force, --override-ini |
| [exp:exptemplateconverttpltotwig](exptemplateconverttpltotwig.md) | exp:template:convert:tpl-to-twig | Convert the Exponential templates (.tpl) of a design to Twig templates (.twig); --dry-run, --file, --force, --override-ini, --twig-suffix |
| [exp:exptemplateconverttwigtostpl](exptemplateconverttwigtostpl.md) | exp:template:convert:twig-to-stpl | Convert the Twig templates (.twig) of a design to Smarty templates (.stpl); --dry-run, --file, --force, --override-ini |
| [exp:exptemplateconverttwigtotpl](exptemplateconverttwigtotpl.md) | exp:template:convert:twig-to-tpl | Convert the Twig templates (.twig) of a design to Exponential templates (.tpl); --dry-run, --file, --force, --override-ini |
| [exp:exptemplateengines](exptemplateengines.md) | exp:template:engines | List the template engines: library found or not, version, file endings, settings, security policy, compiled-template cache |
| [exp:exptroncatalogueexport](exptroncatalogueexport.md) | exp:tron:catalogue:export | Write tron's tool catalogue (every tool, with input and output JSON Schemas and hashes) as tron-catalogue.json and its .sha file, the reference @exponentialcms/ai-tools is generated from |
| [exp:expurlbatches](expurlbatches.md) | exp:url:batches | List the URL map imports: who imported which file when, the counts and whether it was undone |
| [exp:expurlexport](expurlexport.md) | exp:url:export | Export the URL translator, the wildcards and the redirects as a URL map (CSV, JSON, .xlsx, .ods, Apache or nginx rules) |
| [exp:expurlfrom404](expurlfrom404.md) | exp:url:from-404 | Start a URL map from the not-found log: the addresses visitors asked for and did not find, the most asked first, as rows to fill in |
| [exp:expurlfromsitemap](expurlfromsitemap.md) | exp:url:from-sitemap | Start a URL map from an old site's sitemap (sitemap.xml, a sitemap index, .gz) or a crawl list: every old address as a row to fill in |
| [exp:expurlimport](expurlimport.md) | exp:url:import | Import a URL map (CSV, JSON, .xlsx, .ods, Apache or nginx rules) into the URL translator, the wildcards and the redirects, as one batch that can be undone |
| [exp:expurlsuggest](expurlsuggest.md) | exp:url:suggest | Suggest new targets for the rows of a URL map that have none, by how alike their old address is to the addresses and names of this site's pages |
| [exp:expurltest](expurltest.md) | exp:url:test | Test a URL map against a running site: request every old address, follow the redirects and compare where it lands with the new_url |
| [exp:expurlundo](expurlundo.md) | exp:url:undo | Undo a URL map import: every alias, wildcard and redirect it created or changed back as it was |
| [exp:expuser2fa](expuser2fa.md) | exp:user:2fa | Two-step sign-in and passkeys of an account: show them; reset the second step for someone who lost the phone, remove the passkeys of a lost device (changes are a dry run unless --apply) |
| [exp:expuserapprove](expuserapprove.md) | exp:user:approve | Approve a waiting registration (activate the account, or accept its approval item and publish it), or reject it with --reject, as Users > Unactivated and the approval item do (a dry run unless --apply) |
| [exp:expuseraudit](expuseraudit.md) | exp:user:audit | The user audit log of an account (Users > Audit): what happened to it and what it did, newest first, filtered by event, result and days |
| [exp:expuserbulk](expuserbulk.md) | exp:user:bulk | Disable, enable, delete, approve, reject or unlock every account the list filters select, each as the single command does it; --apply needs --confirm with the number the dry run showed |
| [exp:expuserchecklogin](expuserchecklogin.md) | exp:user:check-login | Check whether a password read from standard input signs an account in (right password, enabled, not locked), for scripts and health checks; never counts as a failed sign-in |
| [exp:expusercreate](expusercreate.md) | exp:user:create | Create a user account through the content publish, as the administration does (its workflows and the approval of new accounts run): login, e-mail, names, groups, and a password from standard input, a generated one or the activation mail (a dry run unless --apply) |
| [exp:expuserdelete](expuserdelete.md) | exp:user:delete | Remove a user account for good, as the administration does; refuses the anonymous user, the administrator accounts, the user who acts and the last administrator (a dry run unless --apply) |
| [exp:expuserdisable](expuserdisable.md) | exp:user:disable | Disable a user account and end its sessions, as Edit user settings does; refuses the protected accounts and the last administrator (a dry run unless --apply) |
| [exp:expuseredit](expuseredit.md) | exp:user:edit | Change a user account: e-mail address, login, first and last name, groups added or removed, the main group (a dry run unless --apply) |
| [exp:expuserenable](expuserenable.md) | exp:user:enable | Enable a disabled user account again, as Edit user settings does; an account that was never activated is approved with exp:user:approve instead (a dry run unless --apply) |
| [exp:expuserexport](expuserexport.md) | exp:user:export | Export the accounts the list filters select as CSV or JSON: login, e-mail, names, state, groups, last visit (never a password or its hash) |
| [exp:expusergroups](expusergroups.md) | exp:user:groups | User groups: list the group tree with its members, create, rename and move a group, remove an empty group to the trash (changes are a dry run unless --apply) |
| [exp:expuserhygiene](expuserhygiene.md) | exp:user:hygiene | The counts of Users > Hygiene: accounts per state (disabled, unactivated, pending, locked, never signed in, inactive, orphaned, duplicate logins and addresses), each with the command that lists them |
| [exp:expuserimport](expuserimport.md) | exp:user:import | Import accounts from a CSV or JSON file, each created as exp:user:create creates it, with the activation mail or disabled; never a password from the file (a dry run that checks every row unless --apply) |
| [exp:expuserlist](expuserlist.md) | exp:user:list | List user accounts: filter by state (enabled, disabled, unactivated, pending, locked, never signed in, inactive ...), group and search, with paging |
| [exp:expuserpending](expuserpending.md) | exp:user:pending | List the registrations that wait: for the e-mail address to be confirmed, for an administrator, or for an approval item, newest first |
| [exp:expuserpurgeleftovers](expuserpurgeleftovers.md) | exp:user:purge-leftovers | Remove the rows that removed user accounts left behind (last visit, role and discount rule assignments, collaboration inbox, user notifications, OAuth and service tokens); a dry run unless --apply |
| [exp:expuserrequirepasswordchange](expuserrequirepasswordchange.md) | exp:user:require-password-change | Require a new password at the account's next sign-in, or remove that mark with --clear, as the account's edit form does (a dry run unless --apply) |
| [exp:expuserresendactivation](expuserresendactivation.md) | exp:user:resend-activation | Send the activation mail again, with a new key, to an account that never activated, as Users > Unactivated does (a dry run unless --apply) |
| [exp:expuserresetpassword](expuserresetpassword.md) | exp:user:reset-password | Reset a user's password: send the "reset your password" link, set a generated password shown once, or one read from standard input; optionally require a new password at the next sign-in (a dry run unless --apply) |
| [exp:expuserroles](expuserroles.md) | exp:user:roles | Role assignments: list those of a user or group, assign a role with or without a subtree or section limitation, unassign it, as role/assign does (changes are a dry run unless --apply) |
| [exp:expusersessions](expusersessions.md) | exp:user:sessions | The tracked sessions of an account (Your devices): list them, end all of them or one, as an administrator does on user/sessions (ending is a dry run unless --apply) |
| [exp:expusershow](expusershow.md) | exp:user:show | Show one user account: groups, roles with their limitation, enabled or locked, last visit, registration state, two-step sign-in and active sessions (never a password hash) |
| [exp:expuserunlock](expuserunlock.md) | exp:user:unlock | Unlock an account locked after too many wrong passwords: its failed sign-ins back to 0, as Users > Hygiene does (a dry run unless --apply) |
| [exp:expuserwhoami](expuserwhoami.md) | exp:user:whoami | Which account the console acts as (the user of [UserSettings] UserCreatorID, or --as), with its roles and whether it has every right |
| [exp:expvalkeyimport](expvalkeyimport.md) | exp:valkey:import | Import the keys of a Valkey database (hashes, JSON strings and documents) into the site's database or a data table connection |
| [exp:expviewcountcollect](expviewcountcollect.md) | exp:viewcount:collect | Bring the access logs of every node that serves the installation to the node that counts the page views |
| [exp:expviewcountupdate](expviewcountupdate.md) | exp:viewcount:update | Count the page views of the web server's access logs into the view counter (ezview_counter), for one siteaccess or several |
| [exp:expwtmigratefromezwt](expwtmigratefromezwt.md) | exp:wt:migrate-from-ezwt | Replace ezwt (the website toolbar) by expwt (the website sidebar): settings, policies, activation, schedule (dry run unless --apply) |
| [exp:ezapplytemplate](ezapplytemplate.md) |  | Apply the template blocks found in files and write the files back (exit code 0, 1 or 2) |
| [exp:ezasynchronouspublisher](ezasynchronouspublisher.md) |  |  |
| [exp:ezcache](ezcache.md) |  | Clear Exponential caches by tag or id (--clear-tag, --clear-id, --clear-all, --list-tags) |
| [exp:ezcheckphptag](ezcheckphptag.md) |  | Check files for characters before the PHP start tag or after the end tag |
| [exp:ezchecktranslation](ezchecktranslation.md) |  | Show statistics for one translation, e.g. ezchecktranslation.php ita-IT |
| [exp:ezcontentcache](ezcontentcache.md) |  | Clear content caches of given nodes or subtrees (--clear-node, --clear-subtree) |
| [exp:ezconvert2isbn13](ezconvert2isbn13.md) |  | Convert ISBN-10 numbers to ISBN-13 |
| [exp:ezconvertdbcharset](ezconvertdbcharset.md) |  | Convert all Exponential database tables to use UTF-8 character set |
| [exp:ezconvertmysqltabletype](ezconvertmysqltabletype.md) |  | Convert the tables of a MySQL database to another table type (--list, --newtype=TYPE) |
| [exp:ezcreatedeactivatedusergroup](ezcreatedeactivatedusergroup.md) |  | Create the user group for deactivated accounts ("Deactivate and move") ahead of first use |
| [exp:ezcsvexport](ezcsvexport.md) |  | Export the subtree below a node to one CSV file per content class (--storage-dir) |
| [exp:ezcsvimport](ezcsvimport.md) |  | Import content objects of a class below a node from a CSV file (--class, --creator) |
| [exp:ezexec](ezexec.md) |  | Run a PHP script with the Exponential bootstrap done: ezexec.php myscript.php |
| [exp:ezflowupgrade](ezflowupgrade.md) |  | Upgrade the installed ezflow packages (--to-version, --package, --url) |
| [exp:ezgeneratetranslationcache](ezgeneratetranslationcache.md) |  | Generate translation cache files (--ts-list limits it to the given translations) |
| [exp:ezimportdbafile](ezimportdbafile.md) |  | Import the dba data of a datatype into the database (--datatype=ezisbn) |
| [exp:ezpgenerateautoloads](ezpgenerateautoloads.md) |  | Generate the class autoload arrays: kernel (-k), kernel overrides (-o), extensions (-e) |
| [exp:ezpublishingbenchmark](ezpublishingbenchmark.md) |  | Benchmark parallel publishing in concurrent batches (--batches-count, -l level) |
| [exp:ezrequestrules](ezrequestrules.md) |  | List and check the request rules of a siteaccess and explain their decision for an address |
| [exp:ezsessiongc](ezsessiongc.md) |  | Remove expired sessions as defined by site.ini [Session] SessionTimeout |
| [exp:ezsqldiff](ezsqldiff.md) |  | Show the differences between two database schemas; the exit code tells if they differ |
| [exp:ezsqldumpisbndata](ezsqldumpisbndata.md) |  | Dump the ISBN group and range tables as SQL to a file or standard output |
| [exp:ezsqldumpschema](ezsqldumpschema.md) |  | Dump the database schema to a file or standard output (--type, --user) |
| [exp:ezsqlinsertschema](ezsqlinsertschema.md) |  | Insert a database schema and data from a .dba file into a database (--type, --user) |
| [exp:ezsubtreecopy](ezsubtreecopy.md) |  | Copy a content subtree to a new location (--src-node-id, --dst-node-id; dry run unless --apply) |
| [exp:ezsubtreeremove](ezsubtreeremove.md) |  | Remove content subtrees by node ID, to the trash unless --ignore-trash is given (dry run unless --apply) |
| [exp:eztc](eztc.md) |  | Compile the templates of a siteaccess into the template cache (--force recompiles all) |
| [exp:eztemplatecheck](eztemplatecheck.md) |  | Check the syntax of the templates of a siteaccess or of a design directory |
| [exp:ezwebincommon](ezwebincommon.md) |  | Helper library of ezwebininstall and ezwebinupgrade, not meant to be run directly |
| [exp:ezwebininstall](ezwebininstall.md) |  | Install the ezwebin site package and configure the site |
| [exp:ezwebinupgrade](ezwebinupgrade.md) |  | Upgrade an existing ezwebin installation to the current package version (--to-version) |
| [exp:flatten](flatten.md) |  | Remove unused data from the database: contentobject, contentclass, workflow, role or all |
| [exp:frankenphp](frankenphp.md) | exp:fp | Control the FrankenPHP engine of the Exponential web server |
| [exp:i18n](i18n.md) |  | The translation fallbacks: per locale the chain of translations it falls back to, and how much of the kernel and of each extension it shows translated; --check for CI |
| [exp:ini](ini.md) |  | Read and change INI settings in every scope: get, set, add, rem, clear, toggle, copy, move, where, list, scopes |
| [exp:install](install.md) | exp:names | One-command installation, SQLite by default, no kickstart.ini needed (a dry run unless --apply) |
| [exp:installcrontab](installcrontab.md) |  | Show, add or remove the cron job of the installation: the crontab lines that run its cronjob parts (--add and --remove: dry run unless --apply) |
| [exp:kickstarter](kickstarter.md) |  | Kickstarter runner: "ini" writes kickstart.ini, "run" installs from it (a dry run unless --apply) |
| [exp:mailbounces](mailbounces.md) | exp:mail:bounces | Read the bounce mailbox: hard bounces and spam complaints go on the suppression list (dry run unless --apply) |
| [exp:mailconsent](mailconsent.md) | exp:mail:consent | The consent log of the e-mail preferences: list, export as CSV, retention cleanup (dry run unless --apply) |
| [exp:mailgate](mailgate.md) | exp:mail:gate | Test the mail gate: who of the given addresses would get a mail of a category, and what the decorated mail looks like |
| [exp:mailpreferences](mailpreferences.md) | exp:mail:preferences | Show and change the e-mail preferences of a user or an address: categories, master switch, frequency, export, erase |
| [exp:mailstatus](mailstatus.md) | exp:mail:status | Show the e-mail preference system: tables, gate, footer, categories, suppression, consent log, the gate's last decisions and problems |
| [exp:mailsuppression](mailsuppression.md) | exp:mail:suppression | The suppression list of the e-mail gate: list, check, add and lift entries (only hashes are stored) |
| [exp:maintenance](maintenance.md) |  | Take the site offline for maintenance and back: on, off or status |
| [exp:makestaticcache](makestaticcache.md) |  | Crawl the public siteaccesses and generate static pages (--site, --max-pages, --max-depth) |
| [exp:notificationevents](notificationevents.md) | exp:notification:events, exp:notify:events | List the notification events, or remove the old ones (dry run unless --apply) |
| [exp:notificationrun](notificationrun.md) | exp:notification:run, exp:notify:run | Run the notification filter: send the notifications of the pending events and the due digests (dry run unless --apply) |
| [exp:notificationstatus](notificationstatus.md) | exp:notification:status, exp:notify:status | Show the notification system: pending events, digest items, subscriptions, the last runs and problems |
| [exp:notificationsubscriptions](notificationsubscriptions.md) | exp:notification:subscriptions, exp:notify:subscriptions | List the subtree notification subscriptions per user and subtree, or remove those whose content is gone (dry run unless --apply) |
| [exp:phar](phar.md) |  | Build and inspect the engine archive dist/engine.phar (verbs build, check, clean, info) |
| [exp:preload](preload.md) |  | Warm the page caches of a site: request its section pages, then follow its links, and report the broken ones (dry run unless --apply) |
| [exp:preloadjob](preloadjob.md) |  |  |
| [exp:publish_content](publish_content.md) |  |  |
| [exp:resetuserpassword](resetuserpassword.md) |  | Reset a user password with admin authentication or root bypass |
| [exp:services](services.md) | exp:services:compile, exp:services:list, exp:services:show, exp:services:check | Compile, list, show and check the kernel service container (verbs compile, list, show, check) |
| [exp:setupfiles](setupfiles.md) | exp:setup:htaccess, exp:setup:config, exp:setup:status | Copy .htaccess_root (or .htaccess_root_static) to .htaccess and config.php-RECOMMENDED to config.php, with a diff, a backup and --force for an existing file (dry run unless --apply) |
| [exp:solr](solr.md) | exp:search | Control the Solr search server, once it is installed and configured |
| [exp:systeminfo](systeminfo.md) | exp:system:info | The facts and health checks of Setup > System information, as text or JSON (--json, --sizes) |
| [exp:trashpurge](trashpurge.md) |  | Permanently delete all objects in the trash (dry run unless --apply) |
| [exp:updateisbn13](updateisbn13.md) |  | Update the ISBN range data in the database from an XML file (--url is required) |
| [exp:updateniceurls](updateniceurls.md) |  | Import old URL aliases and update the URL aliases of all nodes (--update-nodes) |
| [exp:updatesearchindex](updatesearchindex.md) |  | Reindex all content objects in the search engine |
| [exp:upgrade](upgrade.md) |  | Upgrade the installation in one call: every stage in order (dry run unless --apply) |
| [exp:upgradebackup](upgradebackup.md) | exp:upgrade:backup | Upgrade backup: the backup exp:upgrade makes before it writes, on its own (database dump and settings overrides) |
| [exp:upgradecaptions](upgradecaptions.md) | exp:upgrade:captions | Upgrade captions: the safe points to roll back to (git_manager's and exp:upgrade's), checked with --verify, pruned with --prune |
| [exp:upgradecode](upgradecode.md) | exp:upgrade:code | Upgrade stage 1, code: the git checkouts moved to the target release, fast-forward only, through git_manager (dry run unless --apply) |
| [exp:upgradedatabase](upgradedatabase.md) | exp:upgrade:database | Upgrade stage 3, database: the schema and data steps on every engine (dry run unless --apply) |
| [exp:upgradefinish](upgradefinish.md) | exp:upgrade:finish | Upgrade stage 5, finish: deploy the changes (exp:velocity deploy --kernel) and check the site answers (dry run unless --apply) |
| [exp:upgradelibraries](upgradelibraries.md) | exp:upgrade:libraries | Upgrade stage 2, libraries: Composer install from composer.lock (or update of named packages) with a security audit (dry run unless --apply) |
| [exp:upgraderollback](upgraderollback.md) | exp:upgrade:rollback | Upgrade rollback: put the database, storage, settings, libraries and code back to a caption (dry run unless --apply) |
| [exp:upgradescripts](upgradescripts.md) | exp:upgrade:scripts | Upgrade stage 4, scripts: the PHP upgrade steps, policies and repairs (dry run unless --apply) |
| [exp:upgradestatus](upgradestatus.md) | exp:upgrade:status | Upgrade status: every upgrade step with its state (done, pending, not-needed, failed, unknown) |
| [exp:upgradesteps](upgradesteps.md) | exp:upgrade:steps | Upgrade steps: the registered steps with id, stage, version, engines and description |
| [exp:upgradeverify](upgradeverify.md) | exp:upgrade:verify | Upgrade verify: re-detect every step and report drift; --after: the full check after an upgrade (steps, smoke addresses, tests, error log, autoloads) |
| [exp:userlogincheck](userlogincheck.md) | exp:user-login-check | Unique logins: list the logins more than one user account has; --fix-index adds the unique index on ezuser.login once there are none |
| [exp:userpasswordchangerequired](userpasswordchangerequired.md) | exp:user-password-change-required | Change password at next sign-in: show, set or clear the mark of a user account |
| [exp:velocity-router](velocity-router.md) |  |  |
| [exp:velocity-warmup](velocity-warmup.md) |  |  |
| [exp:velocity](velocity.md) | exp:vc |  |
| [exp:verify_aliases](verify_aliases.md) |  |  |
| [exp:warm](warm.md) |  | Request every published page so no visitor pays for a render (--limit, --concurrency) |
| [exp:webserver](webserver.md) |  | Control the Exponential web server (php, frankenphp or qbix engines) |

## Shell scripts

`bin/shell/<name>.sh` runs as `shell:<name>`:

| Command | File | What it does |
|---|---|---|
| `shell:checkcalltimeref` | `bin/shell/checkcalltimeref.sh` | Check PHP source files for deprecated call-time pass-by-reference usage |
| `shell:checkcode` | `bin/shell/checkcode.sh` | Check PHP source files for short open tag coding standard violations |
| `shell:checkdbschema` | `bin/shell/checkdbschema.sh` | Verify database schema files against the expected baseline schema |
| `shell:checkdbupdate` | `bin/shell/checkdbupdate.sh` | Check database update files for consistency with the current version |
| `shell:checkforeach` | `bin/shell/checkforeach.sh` | Check PHP foreach loop syntax for Exponential coding standard compliance |
| `shell:checkini` | `bin/shell/checkini.sh` | Find INI configuration files that do not conform to valid PHP parse syntax |
| `shell:checkprint` | `bin/shell/checkprint.sh` | Check PHP source files for print() statement usage |
| `shell:checkversionnumbers` | `bin/shell/checkversionnumbers.sh` | Check version number consistency across source files (deprecated since 5.0) |
| `shell:clearcache` | `bin/shell/clearcache.sh` | Deprecated — clear site caches using bin/php/ezcache.php instead |
| `shell:common` | `bin/shell/common.sh` |  |
| `shell:creatediff` | `bin/shell/creatediff.sh` | Create a patch/diff archive between two Exponential release versions |
| `shell:distcommon` | `bin/shell/distcommon.sh` | Shared functions library sourced by distribution build scripts (not executable) |
| `shell:expstaticaskpass` | `bin/shell/expstaticaskpass.sh` | Static publishing: git's password helper (GIT_ASKPASS) for a target with a token credential |
| `shell:extensionscommon` | `bin/shell/extensionscommon.sh` | Shared functions library sourced by extension packaging scripts (not executable) |
| `shell:fixlicense` | `bin/shell/fixlicense.sh` | Update legacy eZ Systems license URLs in PHP source files |
| `shell:generatefilelist` | `bin/shell/generatefilelist.sh` | Generate share/filelist.md5 file integrity checksums for the current release |
| `shell:i18ncontrol` | `bin/shell/i18ncontrol.sh` | Control and manage i18n translation source files |
| `shell:i18nstats` | `bin/shell/i18nstats.sh` | Display translation coverage statistics for specified locales |
| `shell:makeaddonpackages` | `bin/shell/makeaddonpackages.sh` | Build add-on packages for inclusion in a distribution release |
| `shell:makedist` | `bin/shell/makedist.sh` | Build a full Exponential release distribution package (deprecated since 5.0) |
| `shell:makedoc` | `bin/shell/makedoc.sh` | Dump the current running site as static HTML for offline documentation |
| `shell:makei18ndist` | `bin/shell/makei18ndist.sh` | Build i18n translation distribution packages for specified locales |
| `shell:makestylepackages` | `bin/shell/makestylepackages.sh` | Build style and design distribution packages |
| `shell:packagescommon` | `bin/shell/packagescommon.sh` | Shared functions library sourced by package build scripts (not executable) |
| `shell:packext` | `bin/shell/packext.sh` | Package an extension directory into a distributable archive |
| `shell:phpcheck` | `bin/shell/phpcheck.sh` | Find PHP source files with syntax errors and print their paths |
| `shell:redumpall` | `bin/shell/redumpall.sh` | Re-dump all SQL database schemas and seed data to SQL files |
| `shell:refreshmanifest` | `bin/shell/refreshmanifest.sh` | Refresh share/filelist.md5 for the files changed since the manifest last changed, check it, and optionally commit and push it |
| `shell:setdistribution` | `bin/shell/setdistribution.sh` | Set the distribution name and version properties for a release build |
| `shell:setupdist` | `bin/shell/setupdist.sh` | Set up a distribution build environment and staging directory structure |
| `shell:sqlcommon` | `bin/shell/sqlcommon.sh` | Shared database connection variables sourced by SQL scripts (not executable) |
| `shell:sqlredump` | `bin/shell/sqlredump.sh` | Re-dump a specific SQL schema or data set to a named output file |
| `shell:stats` | `bin/shell/stats.sh` | Display code statistics including line counts and file totals for the repository |
| `shell:updateisbn13` | `bin/shell/updateisbn13.sh` | Download updated ISBN-13 publisher prefix data and import it into the database |
| `shell:updatelicense` | `bin/shell/updatelicense.sh` | Update license header blocks across all source files |
| `shell:updatetranslations` | `bin/shell/updatetranslations.sh` | Download and update translation files for all configured locales |
| `shell:verifyfiles` | `bin/shell/verifyfiles.sh` | Verify repository file integrity against share/filelist.md5 checksums |

- [All examples](../README.md)

---

Generated by `./console exp:help:examples` from `bin/php/console`. Do not edit this page: change the source and generate again ([how](../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../help/free-documentation.md).
