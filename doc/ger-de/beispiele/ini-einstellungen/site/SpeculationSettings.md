---
title: site.ini [SpeculationSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SpeculationSettings] in site.ini: Enabled, Mode, Eagerness, AnonymousOnly, ExcludeSiteAccesses, ExcludePaths, ExcludeSelectors"
keywords: Einstellung, site.ini, SpeculationSettings, INI, setting, Enabled, Mode, Eagerness, AnonymousOnly, ExcludeSiteAccesses, ExcludePaths, ExcludeSelectors
type: generated
generated: exp:help:examples
---
# site.ini [SpeculationSettings]

Der Block `[SpeculationSettings]` von `settings/site.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> Vorladen beim Hover für die eigenen Links der Website mit der Speculation Rules API des Browsers: Das Pagelayout schreibt einen  
> Block <script type="speculationrules"> ({speculation\_rules()}, design:page\_head\_speculation\_rules.tpl), und der  
> Browser holt einen Link, wenn der Zeiger darauf ruht (Eagerness moderate: etwa 200 ms oder eine Berührung), sodass der Klick  
> eine Seite zeigt, die schon da ist. Browser ohne die API ignorieren den Block.  
> Dokumentation: doc/eng-us/features/6.0/speculation-rules.md  
> true: Die Regeln werden geschrieben (für anonyme Besucher bei GET-Anfragen). Standardmäßig aus.  

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Enabled=false
*/ ?>
```

## Mode

> prefetch: Der Browser holt das HTML der Seite vorab; nichts von der Seite läuft vor dem Klick. Sicher für jede Website.  
> prerender: Der Browser lädt und rendert die Seite zusätzlich im Hintergrund (ihre Skripte laufen): nur für eine Website, deren  
> Seiten beim Laden nichts tun, was ohne Besuch nicht geschehen darf (Zähler, Formulare, Abmeldelinks ...).  

Standard: `prefetch`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Mode=prefetch
*/ ?>
```

## Eagerness

> conservative (Zeiger oder Finger gedrückt), moderate (Hover etwa 200 ms oder eine Berührung), eager, immediate  

Standard: `moderate`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
Eagerness=moderate
*/ ?>
```

## AnonymousOnly

> true: Die Regeln werden nur für anonyme Besucher geschrieben, nie für einen angemeldeten Benutzer.  

Standard: `true`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
AnonymousOnly=true
*/ ?>
```

## ExcludeSiteAccesses

> Siteaccesses, die die Regeln nie schreiben (ein Siteaccess mit \[SiteAccessSettings\] RequireUserLogin=true tut es nie).  

Standard: eine Liste mit 2: `admin`, `edit`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# ein leeres "ExcludeSiteAccesses[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludeSiteAccesses[]
ExcludeSiteAccesses[]=admin
ExcludeSiteAccesses[]=edit
*/ ?>
```

## ExcludePaths

> URL-Muster von Links, die nie vorab geholt werden (URL-Pattern-Syntax, \* ist beliebiger Text). Jedes Muster, das mit  
> "/" beginnt, gilt auch hinter einem beliebigen Präfix (ein URI-Siteaccess, ein Ordner): /user/\* schließt auch /eng/user/login aus.  

Standard: eine Liste mit 24: `/user/*`, `/*logout*`, `/*login*`, `/*register*`, `/content/edit/*`, `/content/action*`, `/content/download/*`, `/content/collectedinfo/*`, `/content/tipafriend/*`, `/content/removeobject*`, `/content/bookmark*`, `/shop/*` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# ein leeres "ExcludePaths[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludePaths[]
ExcludePaths[]=/user/*
ExcludePaths[]=/*logout*
ExcludePaths[]=/*login*
ExcludePaths[]=/*register*
ExcludePaths[]=/content/edit/*
ExcludePaths[]=/content/action*
ExcludePaths[]=/content/download/*
ExcludePaths[]=/content/collectedinfo/*
ExcludePaths[]=/content/tipafriend/*
ExcludePaths[]=/content/removeobject*
ExcludePaths[]=/content/bookmark*
ExcludePaths[]=/shop/*
ExcludePaths[]=/notification/*
ExcludePaths[]=/layout/*
ExcludePaths[]=/ezjscore/*
ExcludePaths[]=/var/*
ExcludePaths[]=/admin
ExcludePaths[]=/admin/*
ExcludePaths[]=/edit
ExcludePaths[]=/edit/*
# ... 4 weitere in der ausgelieferten Datei
*/ ?>
```

## ExcludeSelectors

> CSS-Selektoren von Links, die nie vorab geholt werden: nofollow, abgewählt (data-no-prefetch), Downloads, Links mit  
> einem Query-String (eine Query kann eine Aktion auslösen), Links in einem Formular, Links, die beim Klick ein Skript ausführen.  

Standard: eine Liste mit 6: `[rel~=nofollow]`, `[data-no-prefetch]`, `[download]`, `[href*="?"]`, `form *`, `[onclick]`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SpeculationSettings]
# ein leeres "ExcludeSelectors[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ExcludeSelectors[]
ExcludeSelectors[]=[rel~=nofollow]
ExcludeSelectors[]=[data-no-prefetch]
ExcludeSelectors[]=[download]
ExcludeSelectors[]=[href*="?"]
ExcludeSelectors[]=form *
ExcludeSelectors[]=[onclick]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
