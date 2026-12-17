# Reference: INI settings

> Exponential React · developer and operations guide · [All pages](README.md)

The INI settings `react_media` depends on, in the kernel and in the extension: the design list of the React
siteaccess, the extension's own settings files, the feature sets and the GraphQL switches the SSR service needs.
After any change clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`) and, for design
changes, the template, template-override and design_base caches.

## site.ini: activating the extension and the design

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_media
ActiveExtensions[]=sevenx_themes_react
```

`ActiveAccessExtensions[]=sevenx_themes_react` in one siteaccess also renders the design, but then the console (which
runs without that siteaccess) does not see the extension's `upgrade.ini`, so the upgrade step that restores
`ssr/dist` is not listed. Prefer `ActiveExtensions[]`.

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

Also needed in the siteaccess: `[SiteAccessSettings] PathPrefix` (the media site's subtree, `fit-healthy` in the demo)
and `[RegionalSettings] TranslationExtensions[]=sevenx_themes_media` then `sevenx_themes_react` (the extension's
siteaccess settings give both). The siteaccess must be in `AvailableSiteAccessList[]` and `SiteList[]`.

## The extension's own settings files

| File | Setting | Purpose |
|---|---|---|
| `settings/design.ini.append.php` | `[ExtensionSettings] DesignExtensions[]=sevenx_themes_react` | the design `react_media` is found |
| `settings/upgrade.ini.append.php` | `[UpgradeSettings] ExtensionStepList[]=expReactUpgradeStepSsrBundle` | the upgrade step that installs the pinned SSR bundle |
| `settings/siteaccess/react/site.ini.append.php` | `PathPrefix`, `TranslationExtensions[]` | the media site's settings for a siteaccess named `react` |
| `settings/siteaccess/react/rest.ini.append.php` | `[ApiOperationSettings] EnabledSetList[]=view` | `view.resolve` for media's error pages |
| `settings/siteaccess/react/menu.ini.append.php` | `[SiteInfo] RemoteID`, `MainMenuID[]`, `NexusMainMenuID[]`, `FooterMenuID[]`, `NexusFooterMenuID[]` | what `exp:react:config` writes into the menus |
| `settings/siteaccess/react/override.ini.append.php` | a copy of media's `site` override rules | the same overrides as media |
| `settings/siteaccess/react/ezjscore.ini.append.php` | `[Packer] AppendLastModifiedTime=enabled`, `[eZJSCore] Packer`, `[ezjscServer_expajaxloadmore]` | media's packed stylesheets and the Load more call |

## rest.ini: the feature sets

```ini
# settings/siteaccess/react/rest.ini.append.php (or settings/override for every siteaccess)
[ApiOperationSettings]
EnabledSetList[]=view       # view.resolve: media's error pages (kernelError)
EnabledSetList[]=search     # search.page: the search page drawn by React
```

| Setting | Default | Meaning |
|---|---|---|
| `[ApiOperationSettings] EnabledSetList[]` | empty: every set off | the sets switched on, by name |
| `[ApiOperationSettings] ValidateAnswers` | `disabled` | `enabled` checks every answer against its schema (development) |
| `[ContentApiSettings] Enabled` | `graphql` | the content API (`/api/content/v1`); `graphql` means on wherever GraphQL is on |
| `[SearchApiSettings] FacetScanLimit` | `200` | facets with the kernel's engine |

## graphql.ini: what the service relies on

| Setting | Default | Relevance |
|---|---|---|
| `[GraphQLSettings] Enabled` | `enabled` | must stay `enabled` for the siteaccess (`exp:graphql:enable --siteaccess=react --apply` if a site switched it off); off, `/api/graphql` and `<prefix>/graphql/query` answer 404 |
| `SiteAccessList[]` | empty: every siteaccess | the React siteaccess must be in it when it is not empty |
| `SchemaExtensionList[]` | includes `expGraphQLLayoutsExtension`, `expGraphQLTagsExtension`, `expGraphQLAccountFormsExtension`, `expApiOperationGraphQLExtension` | layouts, tags, account forms and the feature sets in GraphQL |
| `RateLimitAnonymous` | `120` | the service's limit per minute without a key |
| `RateLimitPublicKey` | `3000` | the service's limit with a public read key |
| `RateLimitWindow` | `60` | seconds |
| `ResponseCache`, `CacheTags` | `enabled` | the kernel's own cache and the tags the service purges by |
| `[GraphQLWebhooks] EndpointList[]`, `Timeout=10`, `MaxAttempts=8` | | the webhook end point of the service |

The Anonymous role needs the policy `graphql/query` in the React siteaccess for the sign-in page drawn by React
(the session end point).

## upgrade.ini

`[UpgradeSettings] ExtensionStepList[]` collects the steps of active extensions; the kernel's own `StepList[]` is not
edited by a site. An empty `ExtensionStepList[]` line first replaces the shipped list.

## See also

- [Reference: console commands](reference-console-commands.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [The design chain](design-chain.md)
- [Feature sets](../feature-sets.md)
- [View resolve](../view-resolve.md)
