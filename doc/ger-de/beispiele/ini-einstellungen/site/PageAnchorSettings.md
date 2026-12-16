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

> Direkte Links zu Überschriften, Abschnitten und Karten: Jede Überschrift einer Seite erhält eine ID (einen Slug ihres Texts) und einen kleinen  
> "#"-Link dahinter, jeder Abschnitt und jede Karte eine ID, auf die ihre erste Überschrift verlinkt, und eine Seite mit genügend Abschnitten eine  
> Liste "On this page". IDs, die ein Template geschrieben hat, werden nie geändert. Dokumentation: doc/eng-us/features/6.0/page-anchors.md  
> enabled: Der Siteaccess filtert jede HTML-Seite, die er sendet (response/preoutput). Standardmäßig ausgeschaltet.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
PageAnchors=disabled
*/ ?>
```

## HeadingLevels

> Überschriftenebenen, die IDs und "#"-Links erhalten: einzelne Ebenen oder ein Bereich (1..4)  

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

> Elemente, die ein Abschnitt oder eine Karte sind: Ihre erste Überschrift verlinkt auf sie, und sie erhalten eine ID (den Slug dieser  
> Überschrift), wenn sie keine haben. Einfache Selektoren: tag, .class, #id, \[attr\], \[attr=value\], kombiniert (div.card)  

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

> Ein Präfix für die IDs, die einer Art von Container gegeben werden, z. B. den Zeilen eines Blogs: ContainerIdPrefix\[.line-blog\_post\]=post  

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

> Nichts innerhalb dieser Elemente wird angefasst. Eine Überschrift mit class="no-anchor" oder data-anchor="off" wird ebenfalls ausgelassen.  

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

> Eine Überschrift, die schon einen Link mit einer dieser Klassen enthält, behält ihn (und die Liste verwendet sein Ziel)  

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

> Das Element, das den eigenen Inhalt der Seite enthält: Die Liste "On this page" listet seine Überschriften und steht direkt vor der  
> ersten davon (vor dem Abschnitt oder der Karte, die sie eröffnet). Ein Template kann die Liste selbst mit <!--exp-anchors:toc--> platzieren und sie mit  
> <!--exp-anchors:no-toc--> von einer Seite fernhalten; <!--exp-anchors:off--> lässt die ganze Seite, wie sie ist.  

Standard: `main`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
ContentSelector=main
*/ ?>
```

## ExcludeLayouts

> Layouts, von denen die Anker fernbleiben (/layout/set/<layout>/...): Eine für Papier oder eine Gliederung gemachte Seite hat ihre eigenen  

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

> enabled: Eine Seite mit TocMinimum oder mehr Überschriften aus TocLevels im Inhalt erhält die Liste "On this page".  
> Standardmäßig aus (Opt-in): Eine automatische Liste passt nicht in den Seitenfluss jedes Designs  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PageAnchorSettings]
Toc=disabled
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

> Der Text des Links, seine Beschriftung für Screenreader und der Titel der Liste (übersetzt, Kontext kernel/pageanchors)  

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

> Was den oberen Rand des Fensters auf diesem Siteaccess (seinem Design) verdeckt: Das Skript misst die Elemente dieser  
> Selektoren, die fixed oder sticky sind (eine Kopfleiste, eine Unternavigation, eine Hinweisleiste, die Website-Toolbar), bei jedem  
> Sprung, bei Größenänderung und wenn sie ihre Größe ändern, und hält Anker so weit unter ihnen plus OffsetGap Pixel an. Leer: jede  
> fixierte oder sticky Leiste über den oberen Rand des Fensters. OffsetFallback (px, rem oder em), wenn keines davon auf dem Bildschirm ist;  
> ohne JavaScript setzt das Stylesheet des Designs --exp-anchor-offset (je Breakpoint).  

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

> enabled: Der Filter fügt das Stylesheet und das Skript unten in den Head der Seite ein (Pfade ab dem Web-Root oder URLs).  
> disabled: Der Siteaccess lädt sie selbst, z. B. über seine eigenen Stylesheet- und Skriptlisten.  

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
