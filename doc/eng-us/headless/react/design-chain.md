# The design chain: react_media, media and the fallback
> Exponential React · developer and operations guide · [All pages](README.md)

Why the design `react_media` has no templates, how the design list of a siteaccess makes media the fallback for every
file and every page, and which settings belong to the siteaccess and which to the extension.

## The design list

```ini
# settings/siteaccess/<name>/site.ini.append.php
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

The extension registers its design folder:

```ini
# extension/sevenx_themes_react/settings/design.ini.append.php
[ExtensionSettings]
DesignExtensions[]=sevenx_themes_react
```

`design/react_media/` is empty on purpose. Every template, stylesheet, image and font the kernel looks up for the
siteaccess falls through to `media`. That gives three things:

- **PHP media is always there.** A declined page, a `POST`, `X-Exp-SSR: off` and a stopped Node service all render
  with the PHP media design on the same siteaccess, with the same URL.
- **One set of stylesheets.** The React pages link media's packed stylesheets; nothing is copied.
- **One set of overrides.** `view.resolve` names the override media would use (`override.ini` of the siteaccess), and
  React picks the component that stands for it.

## Settings of the siteaccess

A siteaccess's own files outrank an extension's, so the design list belongs to `settings/siteaccess/<name>/` of the
installation (the extension's `doc/siteaccess/react/` has a ready file). The extension's
`settings/siteaccess/react/` holds the media site's settings for a siteaccess named `react`:

| File | Content |
|---|---|
| `site.ini.append.php` | `PathPrefix=fit-healthy`; `TranslationExtensions[]` media, then react (the footer line naming React) |
| `menu.ini.append.php`, `override.ini.append.php`, `ezjscore.ini.append.php` | media's menus, overrides and packer settings |
| `rest.ini.append.php` | `[ApiOperationSettings] EnabledSetList[]=view` (error pages through `view.resolve`) |

The search page also needs `EnabledSetList[]=search` for that siteaccess; see
[Switching on GraphQL and the feature sets](enabling-feature-sets.md).

## Activating the extension

Either globally:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_react
```

or for the siteaccess only (`ActiveAccessExtensions[]=sevenx_themes_react` in its `site.ini.append.php`). Global
activation also lets the console see the extension's upgrade step; see
[The upgrade step](upgrade-step-ssr-bundle.md).

## After a change

Clear the INI cache first, then the template caches:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=template,template-override,design_base --allow-root-user
```

## Admin and preview

The administration stays PHP (admin4l). `react_media` is a public design only; preview and version view of the
administration render with the PHP designs of their siteaccess.

## See also

- [Switching a siteaccess between media and react_media](switching-a-siteaccess.md)
- [The decline contract and the PHP fallback](decline-and-fallback.md)
- [view.resolve in the SSR service](view-resolve-in-react.md)
- [Templates and design](../../guides/templates-and-design.md)
