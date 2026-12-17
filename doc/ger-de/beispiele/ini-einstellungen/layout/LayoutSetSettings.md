---
title: layout.ini [LayoutSetSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [LayoutSetSettings] in layout.ini: PageLayouts, PageLayoutViewModes, PageLayoutTemplate, LinkedZones, ExcludeZones, ClassicSiteAccess, ClassicLayouts, OutlineCards ..."
keywords: Einstellung, layout.ini, LayoutSetSettings, INI, setting, PageLayouts, PageLayoutViewModes, PageLayoutTemplate, LinkedZones, ExcludeZones, ClassicSiteAccess, ClassicLayouts, OutlineCards, OutlineCardImages, NodeContent, LinkedNodeContent, NodeDepth, LinkedNodeDepth, MaxItems, MaxLinkedNodes
type: generated
generated: exp:help:examples
---
# layout.ini [LayoutSetSettings]

Der Block `[LayoutSetSettings]` von `settings/layout.ini`, mit 15 Einstellung(en).

> Was die Layout-Sets, die eine Seite als Druck, OPML oder Gliederung zeichnen (print, opml, outline), als Seite nehmen.  

Bearbeiten Sie `settings/layout.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/layout.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageLayouts

> Seiten von Exponential Layouts: Eine Seite, deren Layout Blöcke hat, wird aus den Zonen und Blöcken des Layouts gezeichnet, so wie das  
> Pagelayout des Designs sie zeichnet, nicht allein aus der Inhaltsansicht (die von einer Startseite oder einer  
> Landingpage wenig oder nichts enthält). enabled oder disabled; auf einer Website ohne die Erweiterung explayouts ändert sich nichts.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
PageLayouts=enabled
*/ ?>
```

## PageLayoutViewModes

> Die Ansichtsmodi, deren Seiten aus ihrem Layout gezeichnet werden (eine Seite ist die Vollansicht)  

Standard: eine Liste mit 1: `full`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# ein leeres "PageLayoutViewModes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PageLayoutViewModes[]
PageLayoutViewModes[]=full
*/ ?>
```

## PageLayoutTemplate

> Das Template, das ein Layout zeichnet (es erhält layout und module\_result, wie das Pagelayout sie gibt)  

Standard: `design:explayouts/layout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
PageLayoutTemplate=design:explayouts/layout.tpl
*/ ?>
```

## LinkedZones

> Aus einem geteilten Layout verlinkte Zonen tragen Kopfbereich, Fußbereich und Ähnliches der Website, auf jeder Seite gleich: exclude  
> lässt sie weg, include zeichnet sie. Die eigene Gruppe eines Layout-Sets kann LinkedZones und ExcludeZones\[\] für sich setzen.  

Standard: `exclude`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedZones=exclude
*/ ?>
```

## ExcludeZones

> Nach Bezeichner ausgelassene Zonen (header, footer ...)  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# ein leeres "ExcludeZones[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludeZones[]
*/ ?>
```

## ClassicSiteAccess

> React- und andere Single-Page-Application-Siteaccesses: Ein Siteaccess, dessen Seiten ein Skript im Browser zeichnet,  
> nennt hier, in seinen eigenen Einstellungen (settings/siteaccess/<siteaccess>/layout.ini.append.php), den Siteaccess, dessen  
> Design dieselben Seiten auf dem Server zeichnet (sein SiteDesign, AdditionalSiteDesignList\[\] und override.ini). Die  
> Layouts aus ClassicLayouts\[\] werden dann mit diesem Design gezeichnet: dieselben Inhaltsansicht-Templates und Layouts wie die  
> klassische Website, mit den Inhalten, Sprachen und Links dieses Siteaccess. Leer: Der Siteaccess zeichnet sie selbst.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
ClassicSiteAccess=
*/ ?>
```

## ClassicLayouts

Standard: eine Liste mit 3: `print`, `opml`, `outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# ein leeres "ClassicLayouts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ClassicLayouts[]
ClassicLayouts[]=print
ClassicLayouts[]=opml
ClassicLayouts[]=outline
*/ ?>
```

## OutlineCards

> Karten und Teaser in der OPML-Gliederung und im Gliederungsbrowser (opml, outline): enabled liest ein Element mit genau  
> einer Überschrift, die irgendwohin verlinkt (ein Artikel in einer Liste, ein Rasterelement), als einen Knoten, die Überschrift mit dem Link der Karte,  
> ihrem Datum, der Rest in wenigen Worten als \_note="..." (Autor, Dauer, eine kurze Zusammenfassung) und ihr Bild so, wie die nächste  
> Einstellung sagt; ihre Überschrift öffnet keinen Abschnitt, sodass ein Blocktitel über den Karten ihr Elternteil bleibt. disabled: Bild,  
> Titel, Autor ... der Karte sind wie bisher eigene Knoten. Die eigene Gruppe eines Sets kann sie für sich setzen.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
OutlineCards=enabled
*/ ?>
```

## OutlineCardImages

> Was aus dem ersten Bild einer Karte wird: attribute (image="..." an ihrem Knoten, ein kleiner Bildlink im Gliederungsbrowser),  
> child (ein Knoten "Image: ..." darunter) oder none  

Standard: `attribute`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
OutlineCardImages=attribute
*/ ?>
```

## NodeContent

> Der Inhalt von Knoten in der OPML-Gliederung und im Gliederungsbrowser: der Knoten der Seite, nach der Seite, als seine Attribute,  
> gruppiert nach der Kategorie ihres Klassenattributs (content.ini \[ClassAttributeSettings\] CategoryList: Content, Meta ...),  
> jedes Attribut über den Handler seines Datentyps (\[OutlineDatatypes\]); nur, was der Betrachter lesen darf, leere Attribute  
> weggelassen. enabled oder disabled. Die eigene Gruppe eines Sets kann diese für sich setzen.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
NodeContent=enabled
*/ ?>
```

## LinkedNodeContent

> Was ein Element erhält, das nichts als ein Link auf einen Knoten der Website ist (eine Karte, ein Listenelement): inline (die Gruppen des Knotens  
> darunter, beim ersten Verlinken des Knotens; OPML), lazy (der Gliederungsbrowser: Es öffnet sich in den Inhalt des Knotens,  
> geladen aus /(fragment)/children) oder none  

Standard: `inline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedNodeContent=inline
*/ ?>
```

## NodeDepth

> Wie viele Ebenen von Werten ein Attribut behält (0: alle): der Knoten der Seite, ein verlinkter Knoten  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
NodeDepth=0
*/ ?>
```

## LinkedNodeDepth

Standard: `1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
LinkedNodeDepth=1
*/ ?>
```

## MaxItems

> Die meisten Elemente von Knoteninhalt in einer Gliederung und die meisten gelesenen verlinkten Knoten (0: keine Grenze)  

Standard: `2000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
MaxItems=2000
*/ ?>
```

## MaxLinkedNodes

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[LayoutSetSettings]
MaxLinkedNodes=60
*/ ?>
```

## Siehe auch

- [Alle Blöcke von layout.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
