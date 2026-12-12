# Upgrading to 6.0.15: settings and translations kept by Velocity workers

A persistent Exponential Velocity worker serves thousands of requests. Exponential 6.0.15 lets it keep two things
across those requests instead of loading them again on every one: the settings files of each siteaccess (the INI
objects) and the translations read from the translation cache files. This page says what changes for an existing
installation, how both stay correct, and how to switch them off.

## In short

- **Nothing to do.** Both are on by default and change nothing on PHP-FPM, where a process serves one request.
- **Settings files** (`settings/kernelservices.ini [ContainerSettings] WorkerScope=auto`): a Velocity worker now keeps
  the settings files of a siteaccess also when the INI cache checks file times (`EZP_INI_FILEMTIME_CHECK`, the
  default). The files they were read from are looked at again at most once every `WorkerScopeCheckInterval`
  seconds (2): an edited or removed settings file empties the worker's store. Before, a worker kept them only with
  `EZP_INI_FILEMTIME_CHECK` false and loaded every settings file again on every request otherwise.
- **Translations** (`settings/site.ini [RegionalSettings] TranslationWorkerCache=enabled`): a context read from a
  translation cache file is kept by the worker and handed out again while that file is unchanged.
- **Settings files read directly** (`{ezini( ..., <file>, <path> )}` in a template, another siteaccess's
  `site.ini.append.php`) and **another siteaccess's settings** (`eZSiteAccess::getIni()`, used by the language
  switcher) are kept with the worker's settings as well, instead of being read again at every call.
- Measured on test installations, the same page served again and again in one worker process:

  | What, per request after the first                        | Before                | After               |
  |----------------------------------------------------------|-----------------------|---------------------|
  | settings files loaded (slash demo, English)               | 21 files, about 8 ms  | 1 file, about 0.3 ms |
  | settings files loaded (a German media siteaccess)         | 26 files, 10 to 20 ms | 6 files, 4 to 5 ms  |
  | translation cache files read (the same siteaccess)        | 7 files, 7 to 14 ms   | 0 files, about 1 ms |

  Measured as Exponential Velocity serves requests: between two requests every class static is put back to its
  warm-up value (`Q_WebServer_Snapshot::restoreStatics()`) and only the globals Velocity keeps survive.

  Under load the savings grow with the file system's latency; a busy server measured 128 ms of settings loads and
  75 ms of translator loads for one page before.

## Settings files: WorkerScope

`settings/kernelservices.ini`, section `[ContainerSettings]`:

| WorkerScope | The settings files of a siteaccess are |
|---|---|
| `auto` (default) | kept as with `enabled` when `EZP_INI_FILEMTIME_CHECK` is false; kept as with `checked` in a Velocity worker otherwise; not kept on PHP-FPM |
| `enabled` | kept until the next compile of the kernel services, INI cache clear (`ezcache.php --clear-tag=ini`), deploy (`exp:velocity deploy`) or restart |
| `checked` | kept as with `enabled`, and their files are looked at again at most once every `WorkerScopeCheckInterval` seconds |
| `disabled` | never kept |

`WorkerScopeCheckInterval=2` (seconds; 0 looks at every request).

How it stays correct:

- The store belongs to a generation of the compiled kernel services. A compile, an INI cache clear and a deploy (also
  the one an upgrade runs) start another generation, and the next request of every worker empties its store.
- With `checked`, each kept INI object knows the files it was read from (`eZINI::$InputFiles`, including the files
  and directories of its `[Include ...]` lines) and when (`eZINI::$LoadedAt`). A file that is gone or was modified at
  or after that time empties the whole store, with everything worked out from the settings
  (`expKernelServiceScope::memo()`, for example the translation directories).
- Each siteaccess, and each state of the override directories, has a store of its own; a worker that serves many
  hosts and siteaccesses never hands one siteaccess's settings to another.
- The store is kept in `$GLOBALS['expKernelServicesWorker']`, the one global Velocity keeps for the kernel. Every
  request gets copies, so a setting changed at runtime (`setVariable()`) stays in its request; a `save()` empties the
  store.
- Settings injected by a caller (`ezpKernelWeb` `injected-settings`) switch the store off for that request.

## Settings files read directly, and other siteaccesses' settings

- `eZINI::instance( $file, $path, null, null, null, true )` (a direct read of one file, which `{ezini()}` does when
  it is given a path) is kept in the worker's settings store while one is attached, under the generation, and every
  caller gets a copy. The `checked` file check covers these objects too. Without an attached store (PHP-FPM, the
  command line, `WorkerScope=disabled`, a request with injected settings) every call builds its own object, as
  before.
- `eZSiteAccess::getIni( $siteAccess, $file )` for a siteaccess other than the current one builds that siteaccess's
  settings (its `site.ini`, its extensions) once per settings state and keeps them in the worker's memo
  (`expKernelServiceScope::memo()`, keyed by the current siteaccess's settings state and override directories); every
  caller gets a copy.

## Translations: TranslationWorkerCache

`settings/site.ini`, section `[RegionalSettings]`: `TranslationWorkerCache=enabled` (or `disabled`).

How it stays correct:

- The entries are kept in the worker store (`expKernelServiceScope::$translations`, in
  `$GLOBALS['expKernelServicesWorker']`), the one place Velocity does not reset between requests: it puts every class
  static back to its warm-up value, so a store in a static would be empty at every request.
- An entry is the path of a translation cache file, with that file's modification time, change time, size and
  inode when it was read. It is handed out only while the file still has all four, checked (one `stat()`, the stat
  cache cleared first) every time the translator asks for that context. A rebuilt or removed cache file
  (`ezcache.php --clear-tag=translation`, a deploy, another process rebuilding it) is read again at once.
- The path names the site's cache directory, the translation sources (repository, extensions, fallbacks) and the
  locale, so sites and siteaccesses with other translations never share an entry.
- The translator still asks whether the cache is valid first (the expiry time of the translation cache and, with
  `TranslationCheckMTime`, the times of the `.ts` files), exactly as before.
- `eZTSTranslator::expireCache()` forgets the store of its process. At most 4000 files are kept per worker.
- Not with the cluster file handler (DFS): the cache files are read through the cluster as before.

## Why it was safe to keep

Velocity's warm-up and its global sweep exist because state kept from one request leaked into another (a compiled
admin template built with the public design, event listeners registered twice). Neither store here keeps anything
of a request: settings and translations are the contents of files, keyed by everything that selects the file, and
checked against the file before use.

## Files

- `kernel/classes/expkernelservices.php` (`workerScopeMode()`, `persistentWorker()`, `checkWorkerStore()`)
- `kernel/classes/expkernelservicescope.php` (`$iniCheckedAt`)
- `lib/ezutils/classes/ezini.php` (`$InputFiles`, `$LoadedAt`, `storedFilesChanged()`)
- `lib/ezi18n/classes/eztranslationcache.php` (the translations of the worker store), `lib/ezi18n/classes/eztstranslator.php`
- `lib/ezutils/classes/ezini.php` (`instance()`: direct reads in the store), `kernel/classes/ezsiteaccess.php`
  (`getIni()`, `buildIni()`)
- `settings/kernelservices.ini`, `settings/site.ini`
- Test: `tests/tests/kernel/classes/expVelocityWorkerSettingsTest.php` (no database)
