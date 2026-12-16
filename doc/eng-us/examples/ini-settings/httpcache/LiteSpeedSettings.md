---
title: httpcache.ini [LiteSpeedSettings]
audience: developer, admin
category: examples
summary: "The settings of [LiteSpeedSettings] in httpcache.ini: Enabled, SignedIn, PrivateMaxAge, PublicMaxAge, TagPrefix, CachedSiteAccesses, PublicSchemes, PurgeOwnPrivate"
keywords: httpcache.ini, LiteSpeedSettings, INI, setting, Enabled, SignedIn, PrivateMaxAge, PublicMaxAge, TagPrefix, CachedSiteAccesses, PublicSchemes, PurgeOwnPrivate
type: generated
generated: exp:help:examples
---
# httpcache.ini [LiteSpeedSettings]

The block `[LiteSpeedSettings]` of `settings/httpcache.ini`, with 8 setting(s).

> Module views that show the signed-in user's own data may keep their pages for that user's session  
> (ezpHttpCacheListener::noteModuleView(), 6.0.15): only on a cached siteaccess (CachedSiteAccesses\[\]), never longer  
> than MaxAge, and only with sessions the early exit can read (the files handler, or the PHP redis handler).  

Never edit `settings/httpcache.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/httpcache.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/httpcache.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/httpcache.ini.append.php` in an extension (read when the extension is active).

## Enabled

> LiteSpeed Cache (LSCache) of OpenLiteSpeed or LiteSpeed Enterprise in front of the site  
> (kernel/private/classes/httpcache/ezplitespeedcache.php, doc/eng-us/guides/litespeed/). The kernel then sends  
> LSCache's own response headers -- X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag, X-LiteSpeed-Vary -- with the same  
> decision as its HTTP cache above (whether that is enabled or not); LiteSpeed reads and removes them. Purges on a  
> content change come from the extension exp\_proxy\_purge (its litespeed driver).  
>   disabled - no LiteSpeed header (the default)  
>   auto     - only when PHP answers through LiteSpeed (LSAPI, SERVER\_SOFTWARE LiteSpeed); the installers set this  
>   enabled  - always: PHP-FPM or Exponential Velocity behind LiteSpeed as a proxy, which cannot tell  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
Enabled=disabled
*/ ?>
```

## SignedIn

> Pages of signed-in users:  
>   private - kept by LSCache for that user alone (its private cache), PrivateMaxAge seconds, and dropped when the  
>             user sends a form (POST) (the default)  
>   vary    - shared between users of the same roles and assignment limitations (cookie exp\_lsc\_vary); a user whose  
>             policies depend on who they are is kept privately. Only for sites whose pages show nothing of the  
>             user (the account bar filled by JavaScript or ESI)  
>   bypass  - never kept  

Default: `private`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
SignedIn=private
*/ ?>
```

## PrivateMaxAge

Default: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PrivateMaxAge=120
*/ ?>
```

## PublicMaxAge

> Seconds LSCache keeps a public page at most (never past the page's own expiry, {cache\_until()}); the default is  
> the max-age of the kernel's own answers. A long lifetime is safe with tag purges (exp\_proxy\_purge).  

Default: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PublicMaxAge=300
*/ ?>
```

## TagPrefix

> The prefix of every tag: auto (e + six hex digits of the installation's path + \_), none, or a value of its own.  
> Installations that share one LiteSpeed vhost need different prefixes.  

Default: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
TagPrefix=auto
*/ ?>
```

## CachedSiteAccesses

> Siteaccesses whose pages LSCache may keep; empty means \[HttpCacheSettings\] CachedSiteAccesses\[\]. The admin  
> siteaccess never belongs here.  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
# an empty "CachedSiteAccesses[]" first replaces the shipped list; without it the items are added
CachedSiteAccesses[]
*/ ?>
```

## PublicSchemes

> Schemes LSCache may keep public copies for. LSCache does not key on X-Forwarded-Proto: behind a front proxy that  
> ends TLS, HTTP and HTTPS answers would share a copy. Add http only where LiteSpeed itself serves plain HTTP.  

Default: a list of 1: `https`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
# an empty "PublicSchemes[]" first replaces the shipped list; without it the items are added
PublicSchemes[]
PublicSchemes[]=https
*/ ?>
```

## PurgeOwnPrivate

> A POST of a signed-in user drops the pages LSCache keeps for that user alone (X-LiteSpeed-Purge: private,\*).  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PurgeOwnPrivate=enabled
*/ ?>
```

## Related

- [All blocks of httpcache.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/httpcache.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
