---
title: "Siteaccesses: react, site, admin and editor"
audience: website-creator, admin
category: website-creation
order: 40
summary: The siteaccesses of a React installation - the test siteaccess react next to the media site, site on react_media in the sevenx_multisite_react package, admin (admin4l) and editor staying PHP - with their design lists and addresses.
keywords: siteaccess, react, site, admin, editor, admin4l, SiteDesign, AdditionalSiteDesignList, react_media, media, PathPrefix, DefaultAccess, AvailableSiteAccessList, MatchOrder, uri
type: help
---
# Siteaccesses: react, site, admin and editor

## The design list

A siteaccess is a React siteaccess when its design list starts with `react_media`:

```ini
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

`react_media` has no templates of its own, so whatever PHP draws in this siteaccess comes from `media`: that is the
fallback.

## The usual siteaccesses

| Siteaccess | Design | Role |
|---|---|---|
| `react` | `react_media` | a test siteaccess next to the media site, on the same content, at `/react/` (URI matching) |
| `site` | `media`, or `react_media` in the `sevenx_multisite_react` package | the public site |
| `ger` | as `site` | the German translation of the public site |
| `admin` | admin4l | the administration; always PHP |
| `editor` | the Editor's design | the Editor; always PHP |

The SSR service renders exactly one siteaccess: `EXP_SSR_SITEACCESS` (default `react`) with its prefix
`EXP_SSR_PATH_PREFIX` (`/react`, or `/` when the React siteaccess is the site's root).

## Setting up the test siteaccess `react`

1. Copy `settings/siteaccess/site/` to `settings/siteaccess/react/`.
2. Replace `[DesignSettings]` in `settings/siteaccess/react/site.ini.append.php` with the block above.
3. In `settings/override/site.ini.append.php`: `ActiveExtensions[]=sevenx_themes_react` and
   `AvailableSiteAccessList[]=react` (with `MatchOrder=uri;host` it answers at `/react/`).
4. Let the anonymous role use the new siteaccess for sign-in (`user/login` and `oauth/authorize`, limitation
   SiteAccess) if visitors should sign in there.
5. Switch on the GraphQL API for it: [The GraphQL API for the siteaccess](graphql-api-for-the-siteaccess.md).
6. Clear the caches in this order: `--clear-tag=ini`, then template, template-override and design_base, then content.

The extension ships the settings for this siteaccess in `extension/sevenx_themes_react/settings/siteaccess/react/`.

## Related pages

- [Add React to an existing media site](add-react-to-an-existing-media-site.md)
- [Install with the site package](install-with-the-site-package.md)
