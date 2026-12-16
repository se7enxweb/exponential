---
title: rest.ini [SitesApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SitesApiSettings] in rest.ini: PublicSiteAccessList, ExposedSettingList"
keywords: Einstellung, rest.ini, SitesApiSettings, INI, setting, PublicSiteAccessList, ExposedSettingList
type: generated
generated: exp:help:examples
---
# rest.ini [SitesApiSettings]

Der Block `[SitesApiSettings]` von `settings/rest.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## PublicSiteAccessList

> Die Gruppe sites (doc/eng-us/headless/multi-site.md). Die Siteaccesses, die eine Anfrage ohne setup/system\_info sehen darf,  
> neben dem, den sie erreicht hat; standardmäßig keine.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SitesApiSettings]
# ein leeres "PublicSiteAccessList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PublicSiteAccessList[]
*/ ?>
```

## ExposedSettingList

> Die Einstellungen, die sites.config liefert, als <file>/<group>/<name>. Namen einer Datenbank, Mail, eines Passworts, Geheimnisses, Schlüssels,  
> Tokens, Servers, Benutzers oder Ports werden nie geliefert, auch wenn sie hier aufgeführt sind.  

Standard: eine Liste mit 7: `site.ini/SiteSettings/SiteName`, `site.ini/RegionalSettings/Locale`, `site.ini/RegionalSettings/SiteLanguageList`, `content.ini/NodeSettings/RootNode`, `image.ini/AliasSettings/AliasList`, `rest.ini/ApiOperationSettings/EnabledSetList`, `rest.ini/CorsSettings/AllowedOrigins`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[SitesApiSettings]
# ein leeres "ExposedSettingList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExposedSettingList[]
ExposedSettingList[]=site.ini/SiteSettings/SiteName
ExposedSettingList[]=site.ini/RegionalSettings/Locale
ExposedSettingList[]=site.ini/RegionalSettings/SiteLanguageList
ExposedSettingList[]=content.ini/NodeSettings/RootNode
ExposedSettingList[]=image.ini/AliasSettings/AliasList
ExposedSettingList[]=rest.ini/ApiOperationSettings/EnabledSetList
ExposedSettingList[]=rest.ini/CorsSettings/AllowedOrigins
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
