---
title: httpcache.ini [LiteSpeedSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [LiteSpeedSettings] in httpcache.ini: Enabled, SignedIn, PrivateMaxAge, PublicMaxAge, TagPrefix, CachedSiteAccesses, PublicSchemes, PurgeOwnPrivate"
keywords: Einstellung, httpcache.ini, LiteSpeedSettings, INI, setting, Enabled, SignedIn, PrivateMaxAge, PublicMaxAge, TagPrefix, CachedSiteAccesses, PublicSchemes, PurgeOwnPrivate
type: generated
generated: exp:help:examples
---
# httpcache.ini [LiteSpeedSettings]

Der Block `[LiteSpeedSettings]` von `settings/httpcache.ini`, mit 8 Einstellung(en).

> Modulansichten, die die eigenen Daten des angemeldeten Benutzers zeigen, dürfen ihre Seiten für die Sitzung dieses Benutzers behalten  
> (ezpHttpCacheListener::noteModuleView(), 6.0.15): nur auf einem gecachten Siteaccess (CachedSiteAccesses\[\]), nie länger  
> als MaxAge und nur mit Sitzungen, die der frühe Ausstieg lesen kann (der Handler files oder der PHP-Handler redis).  

Bearbeiten Sie `settings/httpcache.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/httpcache.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/httpcache.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/httpcache.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> LiteSpeed Cache (LSCache) von OpenLiteSpeed oder LiteSpeed Enterprise vor der Website  
> (kernel/private/classes/httpcache/ezplitespeedcache.php, doc/eng-us/guides/litespeed/). Der Kernel sendet dann  
> die eigenen Antwort-Header von LSCache -- X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag, X-LiteSpeed-Vary -- mit derselben  
> Entscheidung wie sein HTTP-Cache oben (ob dieser eingeschaltet ist oder nicht); LiteSpeed liest und entfernt sie. Purges bei einer  
> Inhaltsänderung kommen von der Erweiterung exp\_proxy\_purge (ihrem Treiber litespeed).  
>   disabled - kein LiteSpeed-Header (der Standard)  
>   auto     - nur wenn PHP über LiteSpeed antwortet (LSAPI, SERVER\_SOFTWARE LiteSpeed); die Installer setzen dies  
>   enabled  - immer: PHP-FPM oder Exponential Velocity hinter LiteSpeed als Proxy, was sich nicht erkennen lässt  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
Enabled=disabled
*/ ?>
```

## SignedIn

> Seiten angemeldeter Benutzer:  
>   private - von LSCache für diesen Benutzer allein behalten (sein privater Cache), PrivateMaxAge Sekunden, und verworfen, wenn der  
>             Benutzer ein Formular sendet (POST) (der Standard)  
>   vary    - geteilt zwischen Benutzern mit denselben Rollen und Zuweisungsbeschränkungen (Cookie exp\_lsc\_vary); ein Benutzer, dessen  
>             Richtlinien davon abhängen, wer er ist, wird privat behalten. Nur für Websites, deren Seiten nichts vom  
>             Benutzer zeigen (die Kontoleiste per JavaScript oder ESI gefüllt)  
>   bypass  - nie behalten  

Standard: `private`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
SignedIn=private
*/ ?>
```

## PrivateMaxAge

Standard: `120`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PrivateMaxAge=120
*/ ?>
```

## PublicMaxAge

> Sekunden, die LSCache eine öffentliche Seite höchstens behält (nie über den eigenen Ablauf der Seite hinaus, {cache\_until()}); der Standard ist  
> das max-age der eigenen Antworten des Kernels. Eine lange Lebensdauer ist mit Tag-Purges sicher (exp\_proxy\_purge).  

Standard: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PublicMaxAge=300
*/ ?>
```

## TagPrefix

> Das Präfix jedes Tags: auto (e + sechs Hex-Ziffern des Pfads der Installation + \_), none oder ein eigener Wert.  
> Installationen, die sich einen LiteSpeed-vhost teilen, brauchen verschiedene Präfixe.  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
TagPrefix=auto
*/ ?>
```

## CachedSiteAccesses

> Siteaccesses, deren Seiten LSCache behalten darf; leer bedeutet \[HttpCacheSettings\] CachedSiteAccesses\[\]. Der Admin-  
> Siteaccess gehört nie hierher.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
# ein leeres "CachedSiteAccesses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
CachedSiteAccesses[]
*/ ?>
```

## PublicSchemes

> Schemata, für die LSCache öffentliche Kopien behalten darf. LSCache verwendet X-Forwarded-Proto nicht als Schlüssel: Hinter einem Front-Proxy, der  
> TLS terminiert, würden sich HTTP- und HTTPS-Antworten eine Kopie teilen. http nur dort hinzufügen, wo LiteSpeed selbst reines HTTP ausliefert.  

Standard: eine Liste mit 1: `https`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
# ein leeres "PublicSchemes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PublicSchemes[]
PublicSchemes[]=https
*/ ?>
```

## PurgeOwnPrivate

> Ein POST eines angemeldeten Benutzers verwirft die Seiten, die LSCache für diesen Benutzer allein behält (X-LiteSpeed-Purge: private,\*).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[LiteSpeedSettings]
PurgeOwnPrivate=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von httpcache.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/httpcache.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
