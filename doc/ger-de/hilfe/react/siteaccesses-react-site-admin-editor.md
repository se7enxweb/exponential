---
title: "Siteaccesses: react, site, admin und editor"
audience: website-creator, admin
category: website-creation
order: 40
summary: Die Siteaccesses einer React-Installation - der Test-Siteaccess react neben der Media-Site, site auf react_media im Paket sevenx_multisite_react, admin (admin4l) und editor bleiben PHP - mit ihren Designlisten und Adressen.
keywords: Siteaccess, react, site, admin, editor, admin4l, SiteDesign, AdditionalSiteDesignList, react_media, media, PathPrefix, DefaultAccess, AvailableSiteAccessList, MatchOrder, uri
type: help
---
# Siteaccesses: react, site, admin und editor

## Die Designliste

Ein Siteaccess ist ein React-Siteaccess, wenn seine Designliste mit `react_media` beginnt:

```ini
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

`react_media` hat keine eigenen Templates; was PHP in diesem Siteaccess zeichnet, kommt also von `media`: Das ist der
Fallback.

## Die üblichen Siteaccesses

| Siteaccess | Design | Rolle |
|---|---|---|
| `react` | `react_media` | ein Test-Siteaccess neben der Media-Site, mit denselben Inhalten, unter `/react/` (URI-Zuordnung) |
| `site` | `media`, oder `react_media` im Paket `sevenx_multisite_react` | die öffentliche Website |
| `ger` | wie `site` | die deutsche Übersetzung der öffentlichen Website |
| `admin` | admin4l | die Administration; immer PHP |
| `editor` | das Design des Editors | der Editor; immer PHP |

Der SSR-Dienst rendert genau einen Siteaccess: `EXP_SSR_SITEACCESS` (Standard `react`) mit seinem Präfix
`EXP_SSR_PATH_PREFIX` (`/react`, oder `/`, wenn der React-Siteaccess die Wurzel der Website ist).

## Den Test-Siteaccess `react` einrichten

1. Kopieren Sie `settings/siteaccess/site/` nach `settings/siteaccess/react/`.
2. Ersetzen Sie `[DesignSettings]` in `settings/siteaccess/react/site.ini.append.php` durch den Block oben.
3. In `settings/override/site.ini.append.php`: `ActiveExtensions[]=sevenx_themes_react` und
   `AvailableSiteAccessList[]=react` (mit `MatchOrder=uri;host` antwortet er unter `/react/`).
4. Erlauben Sie der anonymen Rolle den neuen Siteaccess für die Anmeldung (`user/login` und `oauth/authorize`,
   Limitierung SiteAccess), wenn sich Besucher dort anmelden sollen.
5. Schalten Sie die GraphQL-API dafür ein: [Die GraphQL-API für den Siteaccess](die-graphql-api-fuer-den-siteaccess.md).
6. Leeren Sie die Caches in dieser Reihenfolge: `--clear-tag=ini`, dann template, template-override und design_base,
   dann content.

Die Erweiterung liefert die Einstellungen für diesen Siteaccess in
`extension/sevenx_themes_react/settings/siteaccess/react/` mit.

## Verwandte Seiten

- [React zu einer bestehenden Media-Site hinzufügen](react-zu-einer-bestehenden-media-site-hinzufuegen.md)
- [Mit dem Seitenpaket installieren](mit-dem-seitenpaket-installieren.md)
