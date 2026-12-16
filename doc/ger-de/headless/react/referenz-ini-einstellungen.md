# Referenz: INI-Einstellungen

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die INI-Einstellungen, von denen `react_media` abhängt, im Kernel und in der Erweiterung: die Designliste des
React-Siteaccess, die eigenen Einstellungsdateien der Erweiterung, die Funktionsbereiche und die GraphQL-Schalter, die
der SSR-Dienst braucht. Leeren Sie nach jeder Änderung den INI-Cache
(`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`) und bei Designänderungen die Caches template,
template-override und design_base.

## site.ini: Erweiterung und Design aktivieren

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_media
ActiveExtensions[]=sevenx_themes_react
```

`ActiveAccessExtensions[]=sevenx_themes_react` in einem Siteaccess rendert das Design ebenfalls, aber dann sieht die
Konsole (die ohne diesen Siteaccess läuft) die `upgrade.ini` der Erweiterung nicht, und der Upgrade-Schritt, der
`ssr/dist` wiederherstellt, wird nicht gelistet. Bevorzugen Sie `ActiveExtensions[]`.

```ini
# settings/siteaccess/react/site.ini.append.php (the installation's own file)
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

Im Siteaccess ebenfalls nötig: `[SiteAccessSettings] PathPrefix` (der Teilbaum der media-Site, in der Demo
`fit-healthy`) und `[RegionalSettings] TranslationExtensions[]=sevenx_themes_media`, dann `sevenx_themes_react` (die
Siteaccess-Einstellungen der Erweiterung liefern beides). Der Siteaccess muss in `AvailableSiteAccessList[]` und
`SiteList[]` stehen.

## Die eigenen Einstellungsdateien der Erweiterung

| Datei | Einstellung | Zweck |
|---|---|---|
| `settings/design.ini.append.php` | `[ExtensionSettings] DesignExtensions[]=sevenx_themes_react` | das Design `react_media` wird gefunden |
| `settings/upgrade.ini.append.php` | `[UpgradeSettings] ExtensionStepList[]=expReactUpgradeStepSsrBundle` | der Upgrade-Schritt, der das festgelegte SSR-Paket installiert |
| `settings/siteaccess/react/site.ini.append.php` | `PathPrefix`, `TranslationExtensions[]` | die Einstellungen der media-Site für einen Siteaccess namens `react` |
| `settings/siteaccess/react/rest.ini.append.php` | `[ApiOperationSettings] EnabledSetList[]=view` | `view.resolve` für die Fehlerseiten von media |
| `settings/siteaccess/react/menu.ini.append.php` | `[SiteInfo] RemoteID`, `MainMenuID[]`, `NexusMainMenuID[]`, `FooterMenuID[]`, `NexusFooterMenuID[]` | was `exp:react:config` in die Menüs schreibt |
| `settings/siteaccess/react/override.ini.append.php` | eine Kopie der Override-Regeln des media-Siteaccess `site` | dieselben Overrides wie media |
| `settings/siteaccess/react/ezjscore.ini.append.php` | `[Packer] AppendLastModifiedTime=enabled`, `[eZJSCore] Packer`, `[ezjscServer_expajaxloadmore]` | die gepackten Stylesheets von media und der Aufruf für „Mehr laden“ |

## rest.ini: die Funktionsbereiche

```ini
# settings/siteaccess/react/rest.ini.append.php (or settings/override for every siteaccess)
[ApiOperationSettings]
EnabledSetList[]=view       # view.resolve: media's error pages (kernelError)
EnabledSetList[]=search     # search.page: the search page drawn by React
```

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `[ApiOperationSettings] EnabledSetList[]` | leer: jeder Bereich aus | die eingeschalteten Bereiche, nach Name |
| `[ApiOperationSettings] ValidateAnswers` | `disabled` | `enabled` prüft jede Antwort gegen ihr Schema (Entwicklung) |
| `[ContentApiSettings] Enabled` | `graphql` | die Inhalts-API (`/api/content/v1`); `graphql` heißt: an, wo GraphQL an ist |
| `[SearchApiSettings] FacetScanLimit` | `200` | Facetten mit der Suchmaschine des Kernels |

## graphql.ini: worauf der Dienst angewiesen ist

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `[GraphQLSettings] Enabled` | `enabled` | muss für den Siteaccess `enabled` bleiben (`exp:graphql:enable --siteaccess=react --apply`, falls eine Website sie ausgeschaltet hat); aus, antworten `/api/graphql` und `<prefix>/graphql/query` mit 404 |
| `SiteAccessList[]` | leer: jeder Siteaccess | der React-Siteaccess muss darin stehen, wenn die Liste nicht leer ist |
| `SchemaExtensionList[]` | enthält `expGraphQLLayoutsExtension`, `expGraphQLTagsExtension`, `expGraphQLAccountFormsExtension`, `expApiOperationGraphQLExtension` | Layouts, Tags, Kontoformulare und die Funktionsbereiche in GraphQL |
| `RateLimitAnonymous` | `120` | die Grenze des Dienstes pro Minute ohne Schlüssel |
| `RateLimitPublicKey` | `3000` | die Grenze des Dienstes mit öffentlichem Leseschlüssel |
| `RateLimitWindow` | `60` | Sekunden |
| `ResponseCache`, `CacheTags` | `enabled` | der eigene Cache des Kernels und die Tags, nach denen der Dienst leert |
| `[GraphQLWebhooks] EndpointList[]`, `Timeout=10`, `MaxAttempts=8` | | der Webhook-Endpunkt des Dienstes |

Die Rolle Anonymous braucht im React-Siteaccess die Richtlinie `graphql/query`, damit React die Anmeldeseite zeichnen
kann (der Sitzungsendpunkt).

## upgrade.ini

`[UpgradeSettings] ExtensionStepList[]` sammelt die Schritte aktiver Erweiterungen; die eigene `StepList[]` des Kernels
bearbeitet eine Site nicht. Eine leere Zeile `ExtensionStepList[]` ersetzt zuerst die mitgelieferte Liste.

## Siehe auch

- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
- [GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md)
- [Die Designkette](designkette.md)
- [Funktionsbereiche](../funktionsbereiche.md)
- [Ansicht auflösen](../ansicht-aufloesen.md)
