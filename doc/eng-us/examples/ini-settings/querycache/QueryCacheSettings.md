---
title: querycache.ini [QueryCacheSettings]
audience: developer, admin
category: examples
summary: "The settings of [QueryCacheSettings] in querycache.ini: Mode, Storage, ApcuReserve, SharedStateDir, MaxAge, MaxRows, ExcludeTables"
keywords: querycache.ini, QueryCacheSettings, INI, setting, Mode, Storage, ApcuReserve, SharedStateDir, MaxAge, MaxRows, ExcludeTables
type: generated
generated: exp:help:examples
---
# querycache.ini [QueryCacheSettings]

The block `[QueryCacheSettings]` of `settings/querycache.ini`, with 7 setting(s).

Never edit `settings/querycache.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/querycache.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/querycache.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/querycache.ini.append.php` in an extension (read when the extension is active).

## Mode

> off      nothing is kept (the default)  
> request  a memo for the length of one request: an identical SELECT is not  
>          run twice in the same request  
> shared   the memo, and results kept across requests (see Storage); any  
>          other process (scripts, the admin host, Velocity) invalidates  
>          through the shared state file in var/<site>/cache/querycache/  

Default: `off`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
Mode=off
*/ ?>
```

## Storage

> Where shared mode keeps results across requests:  
> auto  APCu where this PHP process has it, else files (the default); on the  
>       command line (cronjobs, scripts) without APCu only the request's memo  
> apcu  APCu only; without APCu shared works as request  
> file  files in var/<site>/cache/querycache/entries/, one per result, even  
>       with APCu: every web server that mounts var/ (a cluster on NFS or a  
>       SAN) shares them. The cronjob part cache\_cleanup  
>       (cronjobs/querycache\_cleanup.php) removes the files older than MaxAge;  
>       clearing the cache removes them too.  

Default: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
Storage=auto
*/ ?>
```

## ApcuReserve

> APCu is one memory for every site of the PHP-FPM pool. Full with valid  
> entries, it empties itself completely: every other cache and counter in it  
> is lost. With less than this share of APCu free (percent), shared mode stops  
> adding results to APCu and keeps them for the request only, until entries  
> expire (below the reserve the cache deletes its expired entries from APCu,  
> once a minute for the pool). 0 never stops. Only with the APCu storage.  

Default: `25`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
ApcuReserve=25
*/ ?>
```

## SharedStateDir

> Several web servers (a cluster), in shared mode: the state (the time of the  
> last write of every table) must be the same file for all of them, so a write  
> on one server makes the results of every server stale at once. The results  
> stay each server's own (APCu, or entries/ in its own cache directory).  
>   (empty) - with the DFS cluster file handler (file.ini \[ClusteringSettings\]  
>             FileHandler=eZDFSFileHandler), the folder querycache on its  
>             shared disk (\[eZDFSClusteringSettings\] MountPointPath); on one  
>             server nothing changes (the default)  
>   <path>  - this folder (absolute, or relative to the installation), on a  
>             disk every server mounts; state.lock there must be lockable by  
>             every user the site runs as (NFSv4 or lockd)  
>   disabled - never: each server keeps its own state (then use request mode  
>             in a cluster, or another server's writes stay unseen until MaxAge)  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
SharedStateDir=
*/ ?>
```

## MaxAge

> Longest life of a result even when no write touched its tables, in seconds:  
> the bound for a write made outside Exponential (another program, a hand-run  
> statement), which the cache cannot see.  

Default: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
MaxAge=300
*/ ?>
```

## MaxRows

> Results with more rows are not kept.  

Default: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
MaxRows=5000
*/ ?>
```

## ExcludeTables

> Tables whose SELECTs are never cached.  

Default: a list of 3: `ezsession`, `ezpending_actions`, `ezcollab_notification_rule`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/querycache.ini.append.php
[QueryCacheSettings]
# an empty "ExcludeTables[]" first replaces the shipped list; without it the items are added
ExcludeTables[]
ExcludeTables[]=ezsession
ExcludeTables[]=ezpending_actions
ExcludeTables[]=ezcollab_notification_rule
*/ ?>
```

## Related

- [All blocks of querycache.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/querycache.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
