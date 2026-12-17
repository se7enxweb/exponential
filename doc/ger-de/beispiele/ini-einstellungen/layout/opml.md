---
title: layout.ini [opml]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [opml] in layout.ini: PageLayout, ContentType, UseAccessPass, UseFullUrl, DebugOutput, StripElements, StripClasses"
keywords: Einstellung, layout.ini, opml, INI, setting, PageLayout, ContentType, UseAccessPass, UseFullUrl, DebugOutput, StripElements, StripClasses
type: generated
generated: exp:help:examples
---
# layout.ini [opml]

Der Block `[opml]` von `settings/layout.ini`, mit 7 Einstellung(en).

> /layout/set/opml/<path>: der gerenderte Inhalt der Seite als OPML-2.0-Gliederung (design/standard/templates/  
> opml\_pagelayout.tpl, Operator page\_outline): Überschriften verschachteln sich, Absätze und Listenelemente darunter, Links und Bilder  
> als Knoten type="link". /layout/set/opml/<path>/(download)/1 speichert sie als Datei.  

Bearbeiten Sie `settings/layout.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/layout.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageLayout

Standard: `opml_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
PageLayout=opml_pagelayout.tpl
*/ ?>
```

## ContentType

Standard: `text/x-opml`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
ContentType=text/x-opml
*/ ?>
```

## UseAccessPass

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
UseAccessPass=false
*/ ?>
```

## UseFullUrl

Standard: `true`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
UseFullUrl=true
*/ ?>
```

## DebugOutput

> Die Ausgabe ist XML: Es wird kein Debug-Bericht angehängt  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
DebugOutput=disabled
*/ ?>
```

## StripElements

Standard: eine Liste mit 9: `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `svg`, `canvas`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[opml]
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
[opml]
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
