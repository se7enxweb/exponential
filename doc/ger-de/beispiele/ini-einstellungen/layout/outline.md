---
title: layout.ini [outline]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [outline] in layout.ini: PageLayout, LinkedNodeContent, UseAccessPass, UseFullUrl, MaxDepth, Subtree, ChildLimit, MaxSubtreeDepth ..."
keywords: Einstellung, layout.ini, outline, INI, setting, PageLayout, LinkedNodeContent, UseAccessPass, UseFullUrl, MaxDepth, Subtree, ChildLimit, MaxSubtreeDepth, SubtreeClassFilterType, SubtreeClasses, DateFormat, DateFormatTemplate, StylesheetList, HeadScriptList, StripElements, StripClasses
type: generated
generated: exp:help:examples
---
# layout.ini [outline]

Der Block `[outline]` von `settings/layout.ini`, mit 16 Einstellung(en).

> Der Gliederungsbrowser, /layout/set/outline/<path>: der gerenderte Inhalt der Seite als Gliederung, die sich öffnet und schließt  
> (design/standard/templates/outline\_pagelayout.tpl, Operator page\_outline\_tree; dieselbe Gliederung wie bei \[opml\]), dann  
> die Seiten darunter, jede öffnet sich in ihre eigene Gliederung, geladen beim Öffnen (/(fragment)/children).  
> Anleitung: doc/eng-us/features/6.0/outline-browser.md  

Bearbeiten Sie `settings/layout.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/layout.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageLayout

Standard: `outline_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
PageLayout=outline_pagelayout.tpl
*/ ?>
```

## LinkedNodeContent

> Elemente, die auf einen Knoten verlinken, öffnen sich in seinen Inhalt, geladen beim Öffnen  

Standard: `lazy`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
LinkedNodeContent=lazy
*/ ?>
```

## UseAccessPass

> Links in der Gliederung führen zu den Seiten selbst; eine Weiterleitung innerhalb des Layouts behält das Layout  

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
UseAccessPass=false
*/ ?>
```

## UseFullUrl

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
UseFullUrl=false
*/ ?>
```

## MaxDepth

> Wie tief sich die eigene Gliederung einer Seite verschachtelt; tiefere Elemente werden unter dem Element dieser Tiefe aufgelistet  

Standard: `8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
MaxDepth=8
*/ ?>
```

## Subtree

> Die Seiten unter der Seite: enabled oder disabled  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
Subtree=enabled
*/ ?>
```

## ChildLimit

> Wie viele Seiten eine Ebene auflistet (der Rest: ein Link auf die Seite)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
ChildLimit=50
*/ ?>
```

## MaxSubtreeDepth

> Wie viele Seitenebenen sich unter der Seite öffnen (jede lädt beim Öffnen)  

Standard: `6`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
MaxSubtreeDepth=6
*/ ?>
```

## SubtreeClassFilterType

> Die Klassen in SubtreeClasses\[\] (Bezeichner) einschließen (include) oder ausschließen (exclude); leer: jede Klasse  

Standard: `exclude`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
SubtreeClassFilterType=exclude
*/ ?>
```

## SubtreeClasses

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# ein leeres "SubtreeClasses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SubtreeClasses[]
*/ ?>
```

## DateFormat

> Das Datum neben einem Element: ein date()-Format für die Daten des Inhalts, ein Locale-Format für die Daten der Seiten  

Standard: `M j, Y`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
DateFormat=M j, Y
*/ ?>
```

## DateFormatTemplate

Standard: `%M %j, %Y`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
DateFormatTemplate=%M %j, %Y
*/ ?>
```

## StylesheetList

> Weitere Stylesheets und Skripte des Designs (Dateinamen unter stylesheets/ und javascript/), nach exp-outline.css;  
> ein Head-Skript läuft vor dem ersten Zeichnen (ein Theme-Umschalter)  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# ein leeres "StylesheetList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
StylesheetList[]
*/ ?>
```

## HeadScriptList

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# ein leeres "HeadScriptList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
HeadScriptList[]
*/ ?>
```

## StripElements

> Aus der Gliederung der Seite ausgelassene Elemente und Klassen (wie bei \[opml\]); ein Design fügt eigene hinzu  

Standard: eine Liste mit 9: `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `svg`, `canvas`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# ein leeres "StripElements[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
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

Standard: eine Liste mit 1: `exp-no-outline`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[outline]
# ein leeres "StripClasses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
StripClasses[]
StripClasses[]=exp-no-outline
*/ ?>
```

## Siehe auch

- [Alle Blöcke von layout.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
