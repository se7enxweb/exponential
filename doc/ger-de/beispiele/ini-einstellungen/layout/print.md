---
title: layout.ini [print]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [print] in layout.ini: PageLayout, UseAccessPass, UseFullUrl, StripElements, StripClasses"
keywords: Einstellung, layout.ini, print, INI, setting, PageLayout, UseAccessPass, UseFullUrl, StripElements, StripClasses
type: generated
generated: exp:help:examples
---
# layout.ini [print]

Der Block `[print]` von `settings/layout.ini`, mit 5 Einstellung(en).

> /layout/set/print/<path>: die Seite als sauberes Blatt Papier (design/standard/templates/print\_pagelayout.tpl):  
> ein kleiner Kopfbereich, der Inhalt ohne Menüs, Formulare und Player, jeder Link gefolgt von seiner Nummer, die nummerierten  
> Adressen am Ende, ein Fußbereich mit der Adresse der Seite.  

Bearbeiten Sie `settings/layout.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/layout.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PageLayout

Standard: `print_pagelayout.tpl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[print]
PageLayout=print_pagelayout.tpl
*/ ?>
```

## UseAccessPass

> Links auf der gedruckten Seite führen zur Seite selbst, nicht zu ihrer Druckversion, und sind volle Adressen (ein Ausdruck  
> nennt, wo jede Seite zu finden ist). Eine Weiterleitung innerhalb des Layouts behält das Layout (expLayoutSet::keepInRedirect()).  

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[print]
UseAccessPass=false
*/ ?>
```

## UseFullUrl

Standard: `true`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[print]
UseFullUrl=true
*/ ?>
```

## StripElements

Standard: eine Liste mit 18: `script`, `style`, `noscript`, `template`, `iframe`, `object`, `embed`, `video`, `audio`, `canvas`, `form`, `button` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[print]
# ein leeres "StripElements[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
StripElements[]
StripElements[]=script
StripElements[]=style
StripElements[]=noscript
StripElements[]=template
StripElements[]=iframe
StripElements[]=object
StripElements[]=embed
StripElements[]=video
StripElements[]=audio
StripElements[]=canvas
StripElements[]=form
StripElements[]=button
StripElements[]=input
StripElements[]=select
StripElements[]=textarea
StripElements[]=dialog
StripElements[]=nav
StripElements[]=svg
*/ ?>
```

## StripClasses

> Ein Template markiert, was nie aufs Papier gehört, mit der Klasse exp-no-print  

Standard: eine Liste mit 1: `exp-no-print`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[print]
# ein leeres "StripClasses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
StripClasses[]
StripClasses[]=exp-no-print
*/ ?>
```

## Siehe auch

- [Alle Blöcke von layout.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
