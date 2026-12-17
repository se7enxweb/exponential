---
title: site.ini [CacheUntilSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CacheUntilSettings] in site.ini: LiteSpeedMaxAge"
keywords: Einstellung, site.ini, CacheUntilSettings, INI, setting, LiteSpeedMaxAge
type: generated
generated: exp:help:examples
---
# site.ini [CacheUntilSettings]

Der Block `[CacheUntilSettings]` von `settings/site.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## LiteSpeedMaxAge

> Der Template-Operator cache\_until() legt fest, wann eine Seite nicht mehr zutrifft ({cache\_until( 'tomorrow' )},  
> {cache\_until( $event\_start )}, {cache\_until( 0 )}). Jeder Cache beachtet ihn ohne Einstellung: der View-Cache,  
> der template-block-Cache, der HTTP-Cache (httpcache.ini), der Antwort-Cache von Velocity sowie max-age, s-maxage  
> und Expires der Antwort. Zeitangaben werden in \[TimeZoneSettings\] TimeZone gelesen.  
> Anleitung: doc/eng-us/guides/caching-time-dependent-content.md  
>
> Eine Seite, die nicht behalten werden darf (cache\_until( 0 )), erhält immer "X-LiteSpeed-Cache-Control: no-cache", was eine Seite  
> immer nur aus dem Seiten-Cache von LiteSpeed heraushält. enabled: Die Seite eines anonymen Besuchers mit einem Ablauf erhält zusätzlich  
> "X-LiteSpeed-Cache-Control: max-age=<seconds left>", sodass LiteSpeed sie nicht länger als bis zum Ablauf behält, auch wenn  
> es das Cache-Control der Antwort ignoriert. LiteSpeed liest diesen Header bei jeder Antwort, auch bei einer, die seine Rewrite-  
> Regeln nicht cachen: Schalten Sie es nur ein, wenn die Seiten, die cache\_until() aufrufen, Seiten sind, die Ihr LiteSpeed-Block cacht  
> (doc/eng-us/guides/litespeed-page-cache.md).  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CacheUntilSettings]
LiteSpeedMaxAge=disabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
