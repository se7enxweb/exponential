---
title: site.ini [SpeculationSettings]
audience: developer, admin
category: examples
summary: "The settings of [SpeculationSettings] in site.ini: Enabled, Mode, Eagerness, AnonymousOnly, ExcludeSiteAccesses, ExcludePaths, ExcludeSelectors"
keywords: site.ini, SpeculationSettings, INI, setting, Enabled, Mode, Eagerness, AnonymousOnly, ExcludeSiteAccesses, ExcludePaths, ExcludeSelectors
type: generated
generated: exp:help:examples
---
# site.ini [SpeculationSettings]

The block `[SpeculationSettings]` of `settings/site.ini`, with 7 setting(s).

Never edit `settings/site.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/site.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in an extension (read when the extension is active).

## Enabled

> Hover preloading of the site's own links with the browser's Speculation Rules API: the pagelayout writes a  
> <script type="speculationrules"> block ({speculation\_rules()}, design:page\_head\_speculation\_rules.tpl) and the  
> browser fetches a link when the pointer rests on it (eagerness moderate: about 200 ms, or a touch), so the click  
> shows a page that is already there. Browsers without the API ignore the block.  
> Documentation: doc/eng-us/features/6.0/speculation-rules.md  
> true: the rules are written (for anonymous visitors on GET requests). Off by default.  

Default: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Enabled=false
*/ ?>
```

## Mode

> prefetch: the browser fetches the page's HTML ahead; nothing of the page runs until the click. Safe for every site.  
> prerender: the browser also loads and renders the page in the background (its scripts run): only for a site whose  
> pages do nothing on load that must not happen without a visit (counters, forms, sign-out links ...).  

Default: `prefetch`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Mode=prefetch
*/ ?>
```

## Eagerness

> conservative (pointer or finger down), moderate (hover about 200 ms, or a touch), eager, immediate  

Default: `moderate`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Eagerness=moderate
*/ ?>
```

## AnonymousOnly

> true: the rules are only written for anonymous visitors, never for a signed-in user.  

Default: `true`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
AnonymousOnly=true
*/ ?>
```

## ExcludeSiteAccesses

> Siteaccesses that never write the rules (a siteaccess with \[SiteAccessSettings\] RequireUserLogin=true never does).  

Default: a list of 2: `admin`, `edit`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# an empty "ExcludeSiteAccesses[]" first replaces the shipped list; without it the items are added
ExcludeSiteAccesses[]
ExcludeSiteAccesses[]=admin
ExcludeSiteAccesses[]=edit
*/ ?>
```

## ExcludePaths

> URL patterns of links that are never fetched ahead (URL Pattern syntax, \* is any text). Each pattern that starts  
> with "/" also holds behind any prefix (a URI siteaccess, a folder): /user/\* also excludes /eng/user/login.  

Default: a list of 24: `/user/*`, `/*logout*`, `/*login*`, `/*register*`, `/content/edit/*`, `/content/action*`, `/content/download/*`, `/content/collectedinfo/*`, `/content/tipafriend/*`, `/content/removeobject*`, `/content/bookmark*`, `/shop/*` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# an empty "ExcludePaths[]" first replaces the shipped list; without it the items are added
ExcludePaths[]
ExcludePaths[]=/user/*
ExcludePaths[]=/*logout*
ExcludePaths[]=/*login*
ExcludePaths[]=/*register*
ExcludePaths[]=/content/edit/*
ExcludePaths[]=/content/action*
ExcludePaths[]=/content/download/*
ExcludePaths[]=/content/collectedinfo/*
ExcludePaths[]=/content/tipafriend/*
ExcludePaths[]=/content/removeobject*
ExcludePaths[]=/content/bookmark*
ExcludePaths[]=/shop/*
ExcludePaths[]=/notification/*
ExcludePaths[]=/layout/*
ExcludePaths[]=/ezjscore/*
ExcludePaths[]=/var/*
ExcludePaths[]=/admin
ExcludePaths[]=/admin/*
ExcludePaths[]=/edit
ExcludePaths[]=/edit/*
# ... 4 more in the shipped file
*/ ?>
```

## ExcludeSelectors

> CSS selectors of links that are never fetched ahead: nofollow, opted out (data-no-prefetch), downloads, links with  
> a query string (a query can start an action), links in a form, links that run a script when clicked.  

Default: a list of 6: `[rel~=nofollow]`, `[data-no-prefetch]`, `[download]`, `[href*="?"]`, `form *`, `[onclick]`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# an empty "ExcludeSelectors[]" first replaces the shipped list; without it the items are added
ExcludeSelectors[]
ExcludeSelectors[]=[rel~=nofollow]
ExcludeSelectors[]=[data-no-prefetch]
ExcludeSelectors[]=[download]
ExcludeSelectors[]=[href*="?"]
ExcludeSelectors[]=form *
ExcludeSelectors[]=[onclick]
*/ ?>
```

## Related

- [All blocks of site.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/site.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
