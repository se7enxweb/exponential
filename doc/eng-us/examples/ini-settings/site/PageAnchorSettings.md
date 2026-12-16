---
title: site.ini [PageAnchorSettings]
audience: developer, admin
category: examples
summary: "The settings of [PageAnchorSettings] in site.ini: PageAnchors, HeadingLevels, ContainerSelectors, ContainerIdPrefix, ExcludeSelectors, ExistingLinkClasses, ContentSelector, ExcludeLayouts ..."
keywords: site.ini, PageAnchorSettings, INI, setting, PageAnchors, HeadingLevels, ContainerSelectors, ContainerIdPrefix, ExcludeSelectors, ExistingLinkClasses, ContentSelector, ExcludeLayouts, Toc, TocLevels, TocMinimum, LinkText, LinkLabel, TocTitle, OffsetSelectors, OffsetFallback, OffsetGap, InjectAssets, Stylesheet, Script
type: generated
generated: exp:help:examples
---
# site.ini [PageAnchorSettings]

The block `[PageAnchorSettings]` of `settings/site.ini`, with 20 setting(s).

Never edit `settings/site.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/site.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in an extension (read when the extension is active).

## PageAnchors

> Direct links to headings, sections and cards: every heading of a page gets an id (a slug of its text) and a small  
> "#" link after it, every section or card an id its first heading links to, and a page with enough sections an  
> "On this page" list. Ids a template wrote are never changed. Documentation: doc/eng-us/features/6.0/page-anchors.md  
> enabled: the siteaccess filters every HTML page it sends (response/preoutput). Disabled by default.  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
PageAnchors=disabled
*/ ?>
```

## HeadingLevels

> Heading levels that get ids and "#" links: single levels or a range (1..4)  

Default: a list of 1: `1..4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "HeadingLevels[]" first replaces the shipped list; without it the items are added
HeadingLevels[]
HeadingLevels[]=1..4
*/ ?>
```

## ContainerSelectors

> Elements that are a section or a card: their first heading links to them, and they get an id (the slug of that  
> heading) when they have none. Simple selectors: tag, .class, #id, \[attr\], \[attr=value\], combined (div.card)  

Default: a list of 3: `section`, `article`, `.card`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "ContainerSelectors[]" first replaces the shipped list; without it the items are added
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
*/ ?>
```

## ContainerIdPrefix

> A prefix for the ids given to a kind of container, e.g. the lines of a blog: ContainerIdPrefix\[.line-blog\_post\]=post  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "ContainerIdPrefix[]" first replaces the shipped list; without it the items are added
ContainerIdPrefix[]
*/ ?>
```

## ExcludeSelectors

> Nothing inside these elements is touched. A heading with class="no-anchor" or data-anchor="off" is left out too.  

Default: a list of 4: `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "ExcludeSelectors[]" first replaces the shipped list; without it the items are added
ExcludeSelectors[]
ExcludeSelectors[]=nav
ExcludeSelectors[]=.exp-toc
ExcludeSelectors[]=.no-anchors
ExcludeSelectors[]=[data-anchors=off]
*/ ?>
```

## ExistingLinkClasses

> A heading that already holds a link with one of these classes keeps it (and the list uses its target)  

Default: a list of 2: `exp-anchor`, `home-anchor`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "ExistingLinkClasses[]" first replaces the shipped list; without it the items are added
ExistingLinkClasses[]
ExistingLinkClasses[]=exp-anchor
ExistingLinkClasses[]=home-anchor
*/ ?>
```

## ContentSelector

> The element that holds the page's own content: the "On this page" list lists its headings and goes right before the  
> first of them (before the section or card it opens). A template can place the list itself with <!--exp-anchors:toc--> and keep it off a page with  
> <!--exp-anchors:no-toc-->; <!--exp-anchors:off--> keeps the whole page as it is.  

Default: `main`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
ContentSelector=main
*/ ?>
```

## ExcludeLayouts

> Layouts the anchors stay out of (/layout/set/<layout>/...): a page made for paper or an outline has its own  

Default: a list of 2: `print`, `outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "ExcludeLayouts[]" first replaces the shipped list; without it the items are added
ExcludeLayouts[]
ExcludeLayouts[]=print
ExcludeLayouts[]=outline
*/ ?>
```

## Toc

> enabled: a page with TocMinimum or more headings of TocLevels in the content gets the "On this page" list.  
> Off by default (opt-in): an automatic list does not fit the page flow of every design  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Toc=disabled
*/ ?>
```

## TocLevels

Default: a list of 2: `2`, `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "TocLevels[]" first replaces the shipped list; without it the items are added
TocLevels[]
TocLevels[]=2
TocLevels[]=3
*/ ?>
```

## TocMinimum

Default: `4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
TocMinimum=4
*/ ?>
```

## LinkText

> The text of the link, its label for screen readers, and the title of the list (translated, context kernel/pageanchors)  

Default: `#`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
LinkText=#
*/ ?>
```

## LinkLabel

Default: `Link to this section`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
LinkLabel=Link to this section
*/ ?>
```

## TocTitle

Default: `On this page`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
TocTitle=On this page
*/ ?>
```

## OffsetSelectors

> What covers the top of the window on this siteaccess (its design): the script measures the elements of these  
> selectors that are fixed or sticky (a header bar, a sub-navigation, a notice bar, the website toolbar) at every  
> jump, on resize and when they change size, and stops anchors that far below them plus OffsetGap pixels. Empty: any  
> fixed or sticky bar across the top of the window. OffsetFallback (px, rem or em) when none of them is on screen;  
> without JavaScript the design's stylesheet sets --exp-anchor-offset (per breakpoint).  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# an empty "OffsetSelectors[]" first replaces the shipped list; without it the items are added
OffsetSelectors[]
*/ ?>
```

## OffsetFallback

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
OffsetFallback=
*/ ?>
```

## OffsetGap

Default: `8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
OffsetGap=8
*/ ?>
```

## InjectAssets

> enabled: the filter adds the stylesheet and the script below to the page head (paths from the web root, or URLs).  
> disabled: the siteaccess loads them itself, e.g. through its own stylesheet and script lists.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
InjectAssets=enabled
*/ ?>
```

## Stylesheet

Default: `/design/standard/stylesheets/exp_anchors.css`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Stylesheet=/design/standard/stylesheets/exp_anchors.css
*/ ?>
```

## Script

Default: `/design/standard/javascript/exp_anchors.js`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Script=/design/standard/javascript/exp_anchors.js
*/ ?>
```

## Related

- [All blocks of site.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/site.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
