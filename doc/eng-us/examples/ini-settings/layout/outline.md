---
title: layout.ini [outline]
audience: developer, admin
category: examples
summary: "The settings of [outline] in layout.ini: PageLayout, LinkedNodeContent, UseAccessPass, UseFullUrl, MaxDepth, Subtree, ChildLimit, MaxSubtreeDepth ..."
keywords: layout.ini, outline, INI, setting, PageLayout, LinkedNodeContent, UseAccessPass, UseFullUrl, MaxDepth, Subtree, ChildLimit, MaxSubtreeDepth, SubtreeClassFilterType, SubtreeClasses, DateFormat, DateFormatTemplate, StylesheetList, HeadScriptList, StripElements, StripClasses
type: generated
generated: exp:help:examples
---
# layout.ini [outline]

The block `[outline]` of `settings/layout.ini`, with 16 setting(s).

> The outline browser, /layout/set/outline/<path>: the page's rendered content as an outline that opens and closes  
> (design/standard/templates/outline\_pagelayout.tpl, operator page\_outline\_tree; the same outline as \[opml\]), then  
> the pages under it, each opening into its own outline, loaded as they open (/(fragment)/children).  
> Guide: doc/eng-us/features/6.0/outline-browser.md  

Never edit `settings/layout.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/layout.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in an extension (read when the extension is active).

## PageLayout

Default: `outline_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
PageLayout=outline_pagelayout.tpl
*/ ?>
```

## LinkedNodeContent

> Items that link to a node open into its content, loaded when they open  

Default: `lazy`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
LinkedNodeContent=lazy
*/ ?>
```

## UseAccessPass

> Links in the outline go to the pages themselves; a redirect inside the layout keeps the layout  

Default: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
UseAccessPass=false
*/ ?>
```

## UseFullUrl

Default: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
UseFullUrl=false
*/ ?>
```

## MaxDepth

> How deep one page's own outline nests; deeper items are listed under the item at this depth  

Default: `8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
MaxDepth=8
*/ ?>
```

## Subtree

> The pages under the page: enabled or disabled  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
Subtree=enabled
*/ ?>
```

## ChildLimit

> How many pages one level lists (the rest: a link to the page)  

Default: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
ChildLimit=50
*/ ?>
```

## MaxSubtreeDepth

> How many page levels open below the page (each loads when it opens)  

Default: `6`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
MaxSubtreeDepth=6
*/ ?>
```

## SubtreeClassFilterType

> include or exclude the classes in SubtreeClasses\[\] (identifiers); empty: every class  

Default: `exclude`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
SubtreeClassFilterType=exclude
*/ ?>
```

## SubtreeClasses

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# an empty "SubtreeClasses[]" first replaces the shipped list; without it the items are added
SubtreeClasses[]
*/ ?>
```

## DateFormat

> The date beside an item: a date() format for the content's dates, a locale format for the pages' dates  

Default: `M j, Y`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
DateFormat=M j, Y
*/ ?>
```

## DateFormatTemplate

Default: `%M %j, %Y`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
DateFormatTemplate=%M %j, %Y
*/ ?>
```

## StylesheetList

> More stylesheets and scripts of the design (file names under stylesheets/ and javascript/), after exp-outline.css;  
> a head script runs before the first paint (a theme switch)  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# an empty "StylesheetList[]" first replaces the shipped list; without it the items are added
StylesheetList[]
*/ ?>
```

## HeadScriptList

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# an empty "HeadScriptList[]" first replaces the shipped list; without it the items are added
HeadScriptList[]
*/ ?>
```

## StripElements

> Elements and classes left out of the page's outline (as in \[opml\]); a design adds its own  

Default: a list of 9: `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `svg`, `canvas`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# an empty "StripElements[]" first replaces the shipped list; without it the items are added
StripElements[]
StripElements[]=form
StripElements[]=button
StripElements[]=input
StripElements[]=select
StripElements[]=textarea
StripElements[]=dialog
StripElements[]=nav
StripElements[]=svg
StripElements[]=canvas
*/ ?>
```

## StripClasses

Default: a list of 1: `exp-no-outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# an empty "StripClasses[]" first replaces the shipped list; without it the items are added
StripClasses[]
StripClasses[]=exp-no-outline
*/ ?>
```

## Related

- [All blocks of layout.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/layout.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
