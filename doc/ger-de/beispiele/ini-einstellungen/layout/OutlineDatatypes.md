---
title: layout.ini [OutlineDatatypes]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [OutlineDatatypes] in layout.ini: Handler, DefaultHandler, SkipDatatypes, PublicEmailAttributes, ImageAlias"
keywords: Einstellung, layout.ini, OutlineDatatypes, INI, setting, Handler, DefaultHandler, SkipDatatypes, PublicEmailAttributes, ImageAlias
type: generated
generated: exp:help:examples
---
# layout.ini [OutlineDatatypes]

Der Block `[OutlineDatatypes]` von `settings/layout.ini`, mit 5 Einstellung(en).

> Was aus jedem Datentyp in der Gliederung eines Knotens wird: Handler\[<datatype>\]=<class> (ein expOutlineDatatypeHandler, siehe  
> kernel/classes/pageoutline/expoutlinedatatypehandler.php); ein Datentyp ohne Handler erhält DefaultHandler (seinen String,  
> wenn das schlichte Worte sind), none lässt ihn weg. Anleitung: doc/eng-us/guides/layout-sets.md, "The content of a node"  

Bearbeiten Sie `settings/layout.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/layout.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/layout.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/layout.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Handler

Standard: ein Hash mit 25: `ezstring=expOutlineTextHandler`, `eztext=expOutlineTextHandler`, `ezisbn=expOutlineTextHandler`, `ezidentifier=expOutlineTextHandler`, `ezxmltext=expOutlineRichTextHandler`, `ezrichtext=expOutlineRichTextHandler`, `ezurl=expOutlineUrlHandler`, `eztags=expOutlineTagsHandler`, `ezkeyword=expOutlineKeywordHandler`, `ezdate=expOutlineDateHandler`, `ezdatetime=expOutlineDateHandler`, `eztime=expOutlineValueHandler` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[OutlineDatatypes]
# ein leeres "Handler[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Handler[]
Handler[ezstring]=expOutlineTextHandler
Handler[eztext]=expOutlineTextHandler
Handler[ezisbn]=expOutlineTextHandler
Handler[ezidentifier]=expOutlineTextHandler
Handler[ezxmltext]=expOutlineRichTextHandler
Handler[ezrichtext]=expOutlineRichTextHandler
Handler[ezurl]=expOutlineUrlHandler
Handler[eztags]=expOutlineTagsHandler
Handler[ezkeyword]=expOutlineKeywordHandler
Handler[ezdate]=expOutlineDateHandler
Handler[ezdatetime]=expOutlineDateHandler
Handler[eztime]=expOutlineValueHandler
Handler[ezimage]=expOutlineImageHandler
Handler[ezobjectrelation]=expOutlineRelationHandler
Handler[ezobjectrelationlist]=expOutlineRelationHandler
Handler[ezauthor]=expOutlineAuthorHandler
Handler[ezinteger]=expOutlineValueHandler
Handler[ezfloat]=expOutlineValueHandler
Handler[ezprice]=expOutlineValueHandler
Handler[ezboolean]=expOutlineValueHandler
# ... 5 weitere in der ausgelieferten Datei
*/ ?>
```

## DefaultHandler

Standard: `expOutlineStringHandler`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[OutlineDatatypes]
DefaultHandler=expOutlineStringHandler
*/ ?>
```

## SkipDatatypes

> Nie gezeigt: Kontodaten, Einstellungen, Pakete  

Standard: eine Liste mit 5: `ezuser`, `ezpassword`, `ezsubtreesubscription`, `ezinisetting`, `ezpackage`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[OutlineDatatypes]
# ein leeres "SkipDatatypes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SkipDatatypes[]
SkipDatatypes[]=ezuser
SkipDatatypes[]=ezpassword
SkipDatatypes[]=ezsubtreesubscription
SkipDatatypes[]=ezinisetting
SkipDatatypes[]=ezpackage
*/ ?>
```

## PublicEmailAttributes

> E-Mail-Adressen sind privat: nur für die hier genannten Klassenattribute gezeigt (<class>/<attribute>)  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[OutlineDatatypes]
# ein leeres "PublicEmailAttributes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PublicEmailAttributes[]
*/ ?>
```

## ImageAlias

> Der Bild-Alias, auf den ein Bildattribut verlinkt  

Standard: `reference`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/layout.ini.append.php
[OutlineDatatypes]
ImageAlias=reference
*/ ?>
```

## Siehe auch

- [Alle Blöcke von layout.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
