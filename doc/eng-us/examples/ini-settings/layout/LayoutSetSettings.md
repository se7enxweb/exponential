---
title: layout.ini [LayoutSetSettings]
audience: developer, admin
category: examples
summary: "The settings of [LayoutSetSettings] in layout.ini: PageLayouts, PageLayoutViewModes, PageLayoutTemplate, LinkedZones, ExcludeZones, ClassicSiteAccess, ClassicLayouts, OutlineCards ..."
keywords: layout.ini, LayoutSetSettings, INI, setting, PageLayouts, PageLayoutViewModes, PageLayoutTemplate, LinkedZones, ExcludeZones, ClassicSiteAccess, ClassicLayouts, OutlineCards, OutlineCardImages, NodeContent, LinkedNodeContent, NodeDepth, LinkedNodeDepth, MaxItems, MaxLinkedNodes
type: generated
generated: exp:help:examples
---
# layout.ini [LayoutSetSettings]

The block `[LayoutSetSettings]` of `settings/layout.ini`, with 15 setting(s).

> What the layout sets that draw a page as print, OPML or outline (print, opml, outline) take as the page.  

Never edit `settings/layout.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/layout.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in an extension (read when the extension is active).

## PageLayouts

> Exponential Layouts pages: a page whose layout has blocks is drawn from the layout's zones and blocks, as the  
> design's pagelayout draws it, not from the content view alone (which holds little or nothing of a front page or a  
> landing page). enabled or disabled; nothing changes on a site without the extension explayouts.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
PageLayouts=enabled
*/ ?>
```

## PageLayoutViewModes

> The view modes whose pages are drawn from their layout (a page is the full view)  

Default: a list of 1: `full`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# an empty "PageLayoutViewModes[]" first replaces the shipped list; without it the items are added
PageLayoutViewModes[]
PageLayoutViewModes[]=full
*/ ?>
```

## PageLayoutTemplate

> The template that draws a layout (it gets layout and module\_result, as the pagelayout gives them)  

Default: `design:explayouts/layout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
PageLayoutTemplate=design:explayouts/layout.tpl
*/ ?>
```

## LinkedZones

> Zones linked from a shared layout carry the site's header, footer and the like, the same on every page: exclude  
> leaves them out, include draws them. A layout set's own group may set LinkedZones and ExcludeZones\[\] for itself.  

Default: `exclude`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedZones=exclude
*/ ?>
```

## ExcludeZones

> Zones left out by identifier (header, footer ...)  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# an empty "ExcludeZones[]" first replaces the shipped list; without it the items are added
ExcludeZones[]
*/ ?>
```

## ClassicSiteAccess

> React and other single page application siteaccesses: a siteaccess whose pages a script draws in the browser  
> names here, in its own settings (settings/siteaccess/<siteaccess>/layout.ini.append.php), the siteaccess whose  
> design draws the same pages on the server (its SiteDesign, AdditionalSiteDesignList\[\] and override.ini). The  
> layouts of ClassicLayouts\[\] are then drawn with that design: the same content view templates and layouts as the  
> classic site, with this siteaccess's content, languages and links. Empty: the siteaccess draws them itself.  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
ClassicSiteAccess=
*/ ?>
```

## ClassicLayouts

Default: a list of 3: `print`, `opml`, `outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# an empty "ClassicLayouts[]" first replaces the shipped list; without it the items are added
ClassicLayouts[]
ClassicLayouts[]=print
ClassicLayouts[]=opml
ClassicLayouts[]=outline
*/ ?>
```

## OutlineCards

> Cards and teasers in the OPML outline and the outline browser (opml, outline): enabled reads an element with exactly  
> one heading that links somewhere (an article in a list, a grid item) as one node, the heading with the card's link,  
> its date, the rest in a few words as \_note="..." (author, duration, a short summary) and its image as the next  
> setting says; its heading opens no section, so a block title above the cards stays their parent. disabled: the  
> card's image, title, author ... are nodes of their own, as before. A set's own group may set them for itself.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
OutlineCards=enabled
*/ ?>
```

## OutlineCardImages

> What a card's first image becomes: attribute (image="..." on its node, a small image link in the outline browser),  
> child (an "Image: ..." node under it) or none  

Default: `attribute`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
OutlineCardImages=attribute
*/ ?>
```

## NodeContent

> The content of nodes in the OPML outline and the outline browser: the page's node, after the page, as its attributes  
> grouped by their class attribute category (content.ini \[ClassAttributeSettings\] CategoryList: Content, Meta ...),  
> each attribute by its datatype's handler (\[OutlineDatatypes\]); only what the viewer may read, empty attributes left  
> out. enabled or disabled. A set's own group may set these for itself.  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
NodeContent=enabled
*/ ?>
```

## LinkedNodeContent

> What an item that is nothing but a link to a node of the site gets (a card, a list item): inline (the node's groups  
> under it, the first time the node is linked; OPML), lazy (the outline browser: it opens into the node's content,  
> loaded from /(fragment)/children) or none  

Default: `inline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedNodeContent=inline
*/ ?>
```

## NodeDepth

> How many levels of values an attribute keeps (0: all): the page's node, a linked node  

Default: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
NodeDepth=0
*/ ?>
```

## LinkedNodeDepth

Default: `1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedNodeDepth=1
*/ ?>
```

## MaxItems

> The most items of node content in one outline, and the most linked nodes read (0: no limit)  

Default: `2000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
MaxItems=2000
*/ ?>
```

## MaxLinkedNodes

Default: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
MaxLinkedNodes=60
*/ ?>
```

## Related

- [All blocks of layout.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/layout.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
