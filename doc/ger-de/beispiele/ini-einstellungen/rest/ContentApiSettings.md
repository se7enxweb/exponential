---
title: rest.ini [ContentApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ContentApiSettings] in rest.ini: Enabled, SiteAccessList, SchemaAccess, DefaultLimit, MaxLimit, AnonymousMaxAge, ImageAliases"
keywords: Einstellung, rest.ini, ContentApiSettings, INI, setting, Enabled, SiteAccessList, SchemaAccess, DefaultLimit, MaxLimit, AnonymousMaxAge, ImageAliases
type: generated
generated: exp:help:examples
---
# rest.ini [ContentApiSettings]

Der Block `[ContentApiSettings]` von `settings/rest.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> Die Content-REST-API, /api/content/v1 (doc/eng-us/headless/rest-and-openapi.md). Sie liest die Klassen, die die GraphQL-  
> API zeigt (graphql.ini ClassList\[\], ExcludedClassList\[\], HiddenFieldList\[\], HiddenDatatypeList\[\]: eine Freigabeliste  
> für beide), mit den Richtlinien des Benutzers, und braucht keine GraphQL-Bibliothek.  
>   graphql   (der Standard) eingeschaltet, wo immer die GraphQL-API eingeschaltet ist (graphql.ini Enabled, SiteAccessList\[\]): ein Schalter  
>   enabled   eingeschaltet in SiteAccessList\[\] unten (leer: jeder Siteaccess)  
>   disabled  aus: jede Route antwortet mit 404  

Standard: `graphql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
Enabled=graphql
*/ ?>
```

## SiteAccessList

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
# ein leeres "SiteAccessList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SiteAccessList[]
*/ ?>
```

## SchemaAccess

> Wer den Vertrag lesen darf: das OpenAPI-Dokument (/api/openapi.json), die Klassen (/api/content/v1/classes) und die  
> GraphQL-SDL (/api/graphql/schema.graphql). graphql (der Standard) folgt graphql.ini Introspection; signed-in,  
> enabled (alle) oder disabled (niemand; ./console exp:api:openapi:export exportiert es trotzdem). /version ist offen.  

Standard: `graphql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
SchemaAccess=graphql
*/ ?>
```

## DefaultLimit

> Elemente pro Seite, wenn die Anfrage nichts sagt, und das Höchste, was sie anfordern darf (limit).  

Standard: `25`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
DefaultLimit=25
*/ ?>
```

## MaxLimit

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
MaxLimit=100
*/ ?>
```

## AnonymousMaxAge

> Wie lange ein gemeinsamer Cache eine anonyme Antwort behalten darf (Cache-Control: public, max-age); Antworten an Angemeldete sind  
> privat. Jede Antwort hat ein ETag: If-None-Match antwortet mit 304.  

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
AnonymousMaxAge=60
*/ ?>
```

## ImageAliases

> Die Bild-Aliase, die ein Bildfeld auflistet, wenn die Anfrage nichts sagt (imageAliases=a,b); original ist immer dabei.  

Standard: eine Liste mit 1: `original`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[ContentApiSettings]
# ein leeres "ImageAliases[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ImageAliases[]
ImageAliases[]=original
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
