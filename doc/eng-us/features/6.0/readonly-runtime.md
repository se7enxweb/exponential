# Running from a read-only code directory: WritableDir, exp:build and exp:readonly:check

This page is for administrators who run Exponential where the code is mounted read-only and only one directory is
writable: AWS Lambda (`/tmp`), hardened containers, immutable images. From Exponential 6.0.15 one setting names that
directory, a build command prepares the installation, and a check finds what would still write elsewhere. It is part
of running Exponential serverless (Redmine #16915); logs to standard error are in
[log-stream-output.md](log-stream-output.md).

## How it works

Every file the kernel writes at runtime lies below the installation's `var/`: caches, compiled templates and INI
files, local copies of stored files, expiry timestamps, logs, locks. `VarDir` keeps its meaning (it is part of public
URLs and of the keys of stored files). The build makes `var/` a link into the writable directory:

1. `exp:build --writable-dir=/tmp/exp` (in the image build, with a writable checkout) compiles INI files, templates,
   translations and packed assets, copies the caches into `var-seed/`, moves `var/` to `var.build/` and makes `var/` a
   link to `/tmp/exp/var`.
2. At runtime `EXP_WRITABLE_DIR=/tmp/exp` (or `site.ini [FileSettings] WritableDir`). At the first request or script of
   an instance the kernel makes `/tmp/exp/var` and copies `var-seed/` into it once, so a cold instance compiles no
   template and no INI file. A directory that cannot be made stops the request with its path; a `var/` that does not
   lead there stops it with the command that fixes it.
3. Setup functions that write code or settings files (extension activation, INI editing, package upload, install and
   creation, system upgrade, the code wizards, template editing) say that the installation is read-only and offer no
   form.

Stored files belong on the file storage shared by all instances (the [S3 DFS backend](dfs-s3-backend.md)), caches
in a shared store ([Valkey](dispatch-cluster-file-handler.md)); what is below `/tmp/exp` is a per-instance copy.

## exp:build

```bash
./console exp:build --writable-dir=/tmp/exp
./console exp:build --only=ini,templates --siteaccess-list=site,admin
./console exp:build --image-aliases
```

| Step | What it does |
|---|---|
| `autoloads` | `ezpgenerateautoloads.php -e` |
| `ini` | compiles every INI file of `settings/` and of the active extensions, for each siteaccess |
| `templates` | compiles every template of every design (`eztc.php`), for each siteaccess |
| `translations` | builds the translation cache of each siteaccess |
| `assets` | packs the JavaScript and CSS lists of `design.ini` through the cluster file handler, so they land on the DFS, the bucket and the CDN |
| `image-aliases` | with `--image-aliases`: the aliases of `image.ini [AliasSettings] AliasList` for every stored image |
| `seed` | copies `var/cache` and `var/<site>/cache` (without the public caches) into `var-seed/` |
| `link` | with `--writable-dir`: `var/` becomes a link to `<dir>/var` (the old `var/` is kept as `var.build/`) |

Siteaccesses: `--siteaccess-list`, by default `[SiteAccessSettings] AvailableSiteAccessList`. Each step prints PASS or
FAIL with its time; the first failure stops the build with exit code 1 and names the siteaccess and the error.

## exp:readonly:check

```bash
EXP_WRITABLE_DIR=/tmp/exp ./console exp:readonly:check
```

For every siteaccess, each path setting the kernel writes to (`VarDir`, cache, log, storage, INI cache, `ExpiryDir`)
must lie below `var/`; a `LogDir`, `CacheVarDir` or `ExpiryDir` outside is named with its value. Exit code 0 when
everything is inside, 1 otherwise.

## Tests

`tests/tests/kernel/classes/expWritableDirTest.php`: the setting and the environment, the seed copied once, the errors
naming the path, `isInside()`.
