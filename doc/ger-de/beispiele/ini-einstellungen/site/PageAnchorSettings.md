---
title: site.ini [PageAnchorSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [PageAnchorSettings] in site.ini: PageAnchors, HeadingLevels, ContainerSelectors, ContainerIdPrefix, ExcludeSelectors, ExistingLinkClasses, ContentSelector, ExcludeLayouts ..."
keywords: Einstellung, site.ini, PageAnchorSettings, INI, setting, PageAnchors, HeadingLevels, ContainerSelectors, ContainerIdPrefix, ExcludeSelectors, ExistingLinkClasses, ContentSelector, ExcludeLayouts, Toc, TocLevels, TocMinimum, LinkText, LinkLabel, TocTitle, OffsetSelectors, OffsetFallback, OffsetGap, InjectAssets, Stylesheet, Script
type: generated
generated: exp:help:examples
---
# site.ini [PageAnchorSettings]

Der Block `[PageAnchorSettings]` von `settings/site.ini`, mit 20 Einstellung(en).

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageAnchors

> Direct links to headings, sections and cards: every heading of a page gets an id (a slug of its text) and a small  
> "#" link after it, every section or card an id its first heading links to, and a page with enough sections an  
> "On this page" list. Ids a template wrote are never changed. Documentation: doc/eng-us/features/6.0/page-anchors.md  
> enabled: the siteaccess filters every HTML page it sends (response/preoutput). Disabled by default.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
PageAnchors=disabled
*/ ?>
```

## HeadingLevels

> Heading levels that get ids and "#" links: single levels or a range (1..4)  

Standard: eine Liste mit 1: `1..4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "HeadingLevels[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
HeadingLevels[]
HeadingLevels[]=1..4
*/ ?>
```

## ContainerSelectors

> Elements that are a section or a card: their first heading links to them, and they get an id (the slug of that  
> heading) when they have none. Simple selectors: tag, .class, #id, \[attr\], \[attr=value\], combined (div.card)  

Standard: eine Liste mit 3: `section`, `article`, `.card`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "ContainerSelectors[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
*/ ?>
```

## ContainerIdPrefix

> A prefix for the ids given to a kind of container, e.g. the lines of a blog: ContainerIdPrefix\[.line-blog\_post\]=post  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "ContainerIdPrefix[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ContainerIdPrefix[]
*/ ?>
```

## ExcludeSelectors

> Nothing inside these elements is touched. A heading with class="no-anchor" or data-anchor="off" is left out too.  

Standard: eine Liste mit 4: `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "ExcludeSelectors[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludeSelectors[]
ExcludeSelectors[]=nav
ExcludeSelectors[]=.exp-toc
ExcludeSelectors[]=.no-anchors
ExcludeSelectors[]=[data-anchors=off]
*/ ?>
```

## ExistingLinkClasses

> A heading that already holds a link with one of these classes keeps it (and the list uses its target)  

Standard: eine Liste mit 2: `exp-anchor`, `home-anchor`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "ExistingLinkClasses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExistingLinkClasses[]
ExistingLinkClasses[]=exp-anchor
ExistingLinkClasses[]=home-anchor
*/ ?>
```

## ContentSelector

> The element that holds the page's own content: the "On this page" list lists its headings and goes right before the  
> first of them (before the section or card it opens). A template can place the list itself with <!--exp-anchors:toc--> and keep it off a page with  
> <!--exp-anchors:no-toc-->; <!--exp-anchors:off--> keeps the whole page as it is.  

Standard: `main`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
ContentSelector=main
*/ ?>
```

## ExcludeLayouts

> Layouts the anchors stay out of (/layout/set/<layout>/...): a page made for paper or an outline has its own  

Standard: eine Liste mit 2: `print`, `outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "ExcludeLayouts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludeLayouts[]
ExcludeLayouts[]=print
ExcludeLayouts[]=outline
*/ ?>
```

## Toc

> enabled: a page with TocMinimum or more headings of TocLevels in the content gets the "On this page" list  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Toc=enabled
*/ ?>
```

## TocLevels

Standard: eine Liste mit 2: `2`, `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "TocLevels[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
TocLevels[]
TocLevels[]=2
TocLevels[]=3
*/ ?>
```

## TocMinimum

Standard: `4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
TocMinimum=4
*/ ?>
```

## LinkText

> The text of the link, its label for screen readers, and the title of the list (translated, context kernel/pageanchors)  

Standard: `#`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
LinkText=#
*/ ?>
```

## LinkLabel

Standard: `Link to this section`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
LinkLabel=Link to this section
*/ ?>
```

## TocTitle

Standard: `On this page`.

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

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
# ein leeres "OffsetSelectors[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
OffsetSelectors[]
*/ ?>
```

## OffsetFallback

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
OffsetFallback=
*/ ?>
```

## OffsetGap

Standard: `8`.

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

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
InjectAssets=enabled
*/ ?>
```

## Stylesheet

Standard: `/design/standard/stylesheets/exp_anchors.css`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Stylesheet=/design/standard/stylesheets/exp_anchors.css
*/ ?>
```

## Script

Standard: `/design/standard/javascript/exp_anchors.js`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Script=/design/standard/javascript/exp_anchors.js
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
