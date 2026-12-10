# Inventory: local state outside the cluster file handler

Measured 2026-12-10 on upstream `main` (`ffdcb8ff6f`): every PHP file below `kernel/`, `lib/` and `extension/`
(tests and vendor excluded) that writes with `file_put_contents()`, `fopen()` in a write mode or `eZFile::create()`
below `eZSys::varDirectory()`, `cacheDirectory()`, `storageDirectory()` or a log directory, or uses APCu, and does
not go through `eZClusterFileHandler`. 85 files; each was read with its callers.

`<Var>` = `eZSys::varDirectory()`, `<Cache>` = `eZSys::cacheDirectory()`.

Categories:

- **A per-node-ok** — correct when every server keeps its own copy (logs, temp files of one request, local locks
  on local files, data derived from the code tree or keyed by content).
- **B build-time** — produced by a build or deploy step, read afterwards; `exp:build` runs it.
- **C shared-cache** — a cache that must learn about invalidations on other servers.
- **D shared-state** — not a cache; other servers' requests must see it.

The column **Target** names the decision in `design.md`.

## C and D, by impact

| # | File | Written | Cat | On three servers today | Target |
|---|---|---|---|---|---|
| 1 | `kernel/private/classes/httpcache/ezphttpcachecontract.php` (records), `ezphttpcachelistener.php::forgetUser()` | `<Cache>/exphttpcache/u/<n>/<uid>.rec` | C | After a role change on one server the others keep the user's old role context | D4 forget stamp |
| 2 | `kernel/classes/graphql/expgraphqlresponsecache.php` | `var/cache/graphql/responses/…`, `expired`, `credentials/…`, `credentials-forgotten` | C | Stale answers after publish; revoked key, role or right still accepted elsewhere until TTL | D4 generations |
| 3 | `kernel/private/rest/classes/oauth/password_grant.php` | `<Cache>/oauth/password-grant/<sha256>.json` | D | Failure limit multiplied by the server count, lock not seen elsewhere | D2 counter |
| 4 | `kernel/classes/apikey/expapikey.php::overRateLimit()` | APCu `expapikey:<root>:<id>:<minute>` | D | Limit multiplied; not enforced without APCu | D2 counter |
| 5 | `kernel/private/rest/classes/auth/apikey_auth_filter.php` | APCu `expapikey:rl-audit:*` | D | Audit line written once per server | D2 set-if-absent |
| 6 | `kernel/private/classes/httpcache/ezphttpcachecontract.php` (`updateState`, `purgeTags`, `bumpGeneration`) | `<Cache>/exphttpcache/state.ser` unless `SharedStateDir` | C | Purges stay on one server without a shared directory | D4 generations |
| 7 | `kernel/classes/expvelocity.php` (response cache marker) | `.generation` marker, APCu | C | Clear on one server leaves stale pages when the HTTP cache has no shared state | D4 generations |
| 8 | `lib/ezdb/classes/ezdbquerycache.php` (`Mode=shared`) | `<Cache>/querycache/state.ser` or `SharedStateDir` | C | Stale SELECT results up to `MaxAge` without a shared directory | D4 table write times |
| 9 | `kernel/classes/graphql/expgraphqlevents.php` | `<Var>/graphql/events/events-<gen>.jsonl`, `journal.lock` | D | Events of other servers never reach webhooks; resume ids differ per server | D6 journal table |
| 10 | `kernel/classes/graphql/expgraphqlwebhooks.php` | `<Var>/graphql/webhooks/{cursor.json,outbox/,failed/,deliveries.jsonl,deliver.lock,rotations.json}` | D | Outbox, retries and secret rotation per server | D6 tables |
| 11 | `kernel/classes/contentjob/expcontentjobstore.php` | `<Var>/jobs/content/<id>.{json,log,map,nodes.json,out,export,lock,run.lock}` | D | "Job not found" on other servers, exports on one server, locks local | D6 job table, D5 exports |
| 12 | `kernel/classes/api/expapimediauploads.php` | `<Var>/api/uploads/<id>.{json,bin}` | D | Sign, PUT and commit on different servers fail | D5 storage, D6 record |
| 13 | `kernel/classes/expcronjobpause.php` | `<Cache>/cronjob_control/cronpart_deactivated_<part>.txt`, pause log | D | Pause stops one server only; a cache clear drops it | D2 flag |
| 14 | `kernel/classes/expnotificationservice.php` | `<Var>/notification/run.lock`, `runs.jsonl` | D | Cron and "run now" on two servers send twice | D3 lock, D6 history |
| 15 | `kernel/classes/migration/expmigrationlock.php` | `<Var>/upgrade.lock`, `.lock.holder` | D | Two servers can upgrade or migrate at once | D3 lock |
| 16 | `kernel/setup/expcronjobrunner.php` | `<Var>/cronjobs/{run.pid,state.json,history.json,output.log,error.log}` | D | Status on another server shows nothing; a second copy can start | D6 run record |
| 17 | `kernel/classes/migration/expmigrationjob.php` | `<Var>/migration/jobs/<id>.{json,progress,out,err,pid}` | D | Same as 16 for migration runs | D6 run record |
| 18 | `kernel/classes/exppreloadjob.php` | `<Var>/preload/{run.lock,<id>.json,<id>.jsonl,stop}` | D | Same as 16 for preload | D6 run record |
| 19 | `kernel/shop/classes/ezshopreceipt.php::fileSecret()` | `<Var>/secrets/orderreceipt.key` | D | Receipt links fail on other servers when no secret is configured | D7 shared secret |
| 20 | `kernel/classes/requestclassifier/exprequestclassifier.php::salt()`, `exprequestthresholdcounter.php` | `<Cache>/requestclassifier/salt.txt`, `<Cache>/requestclassifier/counter/counter-<shard>.json` | D | Thresholds per server, client hashes differ | D7 secret, D2 counter |
| 21 | `kernel/classes/migration/expmigrationtrigger.php::claim()` | `<Var>/migration/trigger/nonces/*` | D | Replay accepted on another server | D2 set-if-absent |
| 22 | `kernel/private/classes/webdav/ezwebdavcontentbackendauth.php` | `<Var>/webdav/locks/<sha1>.json` | D | LOCK on one server, PUT on another fails | D2 values |
| 23 | `kernel/classes/urlmap/expurlmapimportsession.php` | `<Var>/urlimport/<token>/*` | D | Wizard steps on other servers: "unknown or expired" | D5 storage |
| 24 | `kernel/classes/graphql/expgraphqlpersistedqueries.php` | `<Var>/graphql/persisted/*` | D | Named queries missing on other servers | D5 storage |
| 25 | `kernel/classes/contentcheck/expcontentcheckstorage.php` | `<Cache>/contentcheck/storage-scan.json` | D | Batched scan restarts on another server | D2 values |
| 26 | `kernel/classes/migration/expmigrationcheckpoint.php` | `<Var>/migration/checkpoints/<id>.json` | D | Resume on another server starts from zero | D2 values |
| 27 | `kernel/classes/migration/expmigrationrecording.php` | `<Var>/migration/recording/active.json` | C | Start or stop of a recording not seen by other servers | D4 generation |
| 28 | `kernel/classes/mailpreferences/expmailbouncereader.php` | `<Var>/log/mailbounces.json` | D | Status and totals split per server | D2 values |
| 29 | `kernel/classes/imagealias/expimagealiasbacklog.php` | `<Cache>/imagealias-backlog/<host>/*` | D | Backlog drained only on the cron server; lost on recycle | D6 existing queue job |
| 30 | `kernel/classes/imagealias/expimagealiaspageplaceholder.php` | `<Cache>/imagealias-placeholder/<w>x<h>.svg` | C | Browser fetch on a server without the file gets 404 | D8 served by route |
| 31 | `kernel/classes/imagealias/expimagealiasurl.php` | `<Cache>/imagealias-keys.php` | C | Old signing keys up to 300 s after rotation | D4 generation |
| 32 | `kernel/classes/help/content/exphelpcontentprovider.php` | `<Cache>/exphelp/content-helpids.json` | C | Old help ids up to 300 s | D4 generation |
| 33 | `kernel/classes/ezsslzone.php` | `<Cache>/ssl_zones_cache.php` | C | Old SSL zones after a move | D4 generation |
| 34 | `kernel/classes/ezstaticcache.php` | `<Var>/static/<url>/index.html` | C | Stale static HTML indefinitely | D9 unsupported unless shared |
| 35 | `kernel/classes/graphql/expgraphqlsubscriptions.php` | `<Var>/graphql/subscriptions/*` | A/D | Caps per server (streams are local anyway) | D2 counter, optional |
| 36 | `kernel/classes/classicmenu/expclassicmenusettings.php` | `settings/siteaccess/<sa>/menu.ini.append.php` | D | Change on one server, lost on deploy | D10 refuse |
| 37 | `kernel/private/classes/ezpactiveextensions.php` | `settings/override/site.ini.append.php` | D | Same | D10 refuse |
| 38 | `lib/ezutils/classes/ezini.php::save()` (INI editor, setup) | `settings/**` | D | Same | D10 refuse |
| 39 | `kernel/setup/expextensionwizard.php` | `extension/<name>/…`, `<Cache>/designextension/*.zip` | B | Same; download may miss the zip | D10 refuse |
| 40 | `kernel/classes/exppackagejson.php::convertInPlace()` | `var/<StorageDir>/packages/<name>/` | D | Package on one server only | D10 refuse |

## B build-time

| File | Written | Command |
|---|---|---|
| `kernel/classes/expkernelservicecompiler.php` | `<Cache>/kernelservices/*` | `exp:services:compile` |
| `kernel/classes/expphar.php` | `dist/engine-*.phar` | `exp:phar build` (only where the phar is used) |
| `kernel/classes/help/exphelpremoteimages.php`, `kernel/classes/help/exphelpdocumentindex.php` | `<Cache>/exphelp/images/*`, index | `exp:help index` |
| `kernel/classes/cluster/expclustersetup.php` | `settings/override/file.ini.append.php`, `config.cluster.php` | `exp:cluster:enable` once, shipped with the release |
| `kernel/classes/staticpublish/expstaticbuild.php` | `<Var>/static-publish/<target>/` | static publish command on one designated server |
| `kernel/setup/steps/ezstep_create_sites.php` | `settings/siteaccess/*`, `design/*` | setup wizard at build time |
| autoload generation | `var/autoload/ezp_extension.php` | `bin/php/ezpgenerateautoloads.php -e` |

## A per-node-ok

Temp files of one request: `extension/ezoe/classes/expoeurlfetcher.php`, `kernel/classes/api/sets/expapiaccountoperations.php`,
`kernel/classes/contentwriter/expcontentwriter.php`, `kernel/classes/exppackagearchive.php`,
`kernel/classes/graphql/expgraphqlmutations.php`, `kernel/setup/steps/ezstep_site_types.php`,
`kernel/classes/expbenchmarkmicro.php`.
Keyed by content or by the code tree: `kernel/classes/contentapi/expcontentapi.php`, `kernel/classes/contentapi/expcontentapiopenapi.php`,
`kernel/classes/graphql/expgraphqlclasscatalogue.php` (key includes a shared expiry stamp),
`kernel/classes/datatable/expdatatablecatalogue.php`, `kernel/classes/requestclassifier/exprequestclassifier.php`
(compiled sets), `kernel/classes/uiswitch/expuiswitchlanguagecatalogue.php`, `kernel/setup/expradsurvey.php`,
`kernel/classes/imagealias/expimageformatconverter.php`, `lib/ezutils/classes/ezextension.php`,
`lib/ezutils/classes/ezini.php` (compiled cache and APCu siteaccess memo, keyed by file stamps),
`lib/templatebridge/classes/exptemplatebridge.php`, `kernel/classes/help/content/exphelpcontentrepository.php`
(stamp from the database), `kernel/classes/help/exphelpcommitfeed.php`, `kernel/classes/syscard/providers/expsyscardcomposerprovider.php`.
Per host by design: `kernel/classes/imagealias/expimagealiasthrottle.php`, `kernel/classes/viewcount/expviewcountstate.php`
(offset in the server's own access log; breaks if the var directory were shared),
`kernel/classes/logviewer/explogtail.php`, `kernel/classes/logviewer/explogfilestats.php`, `kernel/classes/logviewer/explogratelimit.php`, `kernel/classes/expsystemreport.php`,
`kernel/private/classes/httpcache/ezphttpcachelistener.php` (contract and its secret, with per-server entries),
HTTP cache entries and statistics in `ezphttpcachecontract.php`, `kernel/classes/migration/expmigrationcaption.php`
(rollback on the same server), `kernel/classes/migration/expmigrationremotedeploy.php` (deploy source).
Logs: `lib/ezutils/classes/ezdebug.php`, `kernel/classes/mailpreferences/expmailgate.php` (statistics per server),
`exprequestclassifier.php::appendLine()`, `kernel/private/classes/ezpformtokenrefusal.php`.
Local locks on local files: `lib/ezutils/classes/ezmutex.php` (file handler; cron use replaced by the cron lock),
`kernel/private/classes/commands/ezpm.php`. Idempotent once-a-day stamp: `kernel/private/classes/cronjobs/usernotification.php`.
Dead or diagnostic: `kernel/private/classes/services/trashrecord.php` (no live writer), `kernel/private/classes/ezpkernelweb.php`,
`kernel/private/classes/views/audit/dashboard.php` (cache 60 s, no invalidation event), `lib/ezfile/classes/ezdir.php` (helpers),
`kernel/classes/expcachemanager.php` (clears the local APCu and OPcache; multi-host clearing is `exp:cluster:cache`).
Admin action disabled under a non-file cluster handler: `kernel/classes/contentcheck/expcontentcheckquarantine.php`.
