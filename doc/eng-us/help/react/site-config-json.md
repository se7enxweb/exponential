---
title: The file site.config.json
audience: website-creator, admin
category: website-creation
order: 50
summary: Every key of ssr/site.config.json - the site settings and switches the SSR service reads at run time - which ones exp:react:config writes and which it keeps, where the file lives, and that a change needs no restart.
keywords: site.config.json, EXP_SSR_SITE_CONFIG, siteName, siteDescription, language, mainMenu, footerMenu, siteInfoRemoteId, footerLinksRemoteId, homeNodeId, cookiePolicyNodeId, privacyPolicyNodeId, basketViewName, footerNotice, enabledTypes, enabledModules, holdAliases, exponentialVersion, siteaccesses
type: help
---
# The file site.config.json

The SSR service reads its site settings and its switches from **`extension/sevenx_themes_react/ssr/site.config.json`**
(or the file named by `EXP_SSR_SITE_CONFIG`). It reads the file again whenever its modification time changes: **no
restart is needed** after a change.

## The keys

| Key | Written by `exp:react:config` from | Meaning |
|---|---|---|
| `siteName` | `site.ini SiteName` | the name in titles and the logo |
| `siteDescription` | `MetaDataArray[description]` | the description used when a page has no intro |
| `language` | the locale's language code | `<html lang>`, `Content-Language`, `og:locale` |
| `mainMenu`, `footerMenu` | `menu.ini [SiteInfo]` | the menus, as `{ "nodeId": ..., "displayId": ... }` lists |
| `siteInfoRemoteId` | the site info object | the social links and site information |
| `footerLinksRemoteId` | the footer links folder | the footer's links |
| `homeNodeId` | `IndexPage`, else `RootNode` | the site's root, for breadcrumbs, site map and topics |
| `cookiePolicyNodeId`, `privacyPolicyNodeId` | the policy pages | the links in the cookie banner and footer |
| `basketViewName` | `shop.ini [BasketSettings]` | the cart link `/shop/<name>` |
| `footerNotice` | translated per siteaccess | the footer line |
| `exponentialVersion` | the installed version | shown where media shows it |
| `siteaccesses` | `AvailableSiteAccessList` | links into another siteaccess stay as they are |
| `enabledTypes` | kept as it is | the classes React renders ([page types](switch-page-types-on-and-off.md)) |
| `enabledModules` | kept as it is | the module pages React renders ([module pages](switch-module-pages-on-and-off.md)) |
| `holdAliases` | kept as it is | addresses that stay with PHP, with a reason ([hold back a page](hold-back-a-page.md)) |

## An example of the switches

```json
{
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_category"],
  "enabledModules": ["content/view/sitemap", "content/search"],
  "holdAliases": { "video": "its manual collection still shows more items than media" }
}
```

## Things to know

- The file must stay valid JSON. Check it before saving: `python3 -m json.tool ssr/site.config.json`.
- A Composer update of the extension replaces the shipped file. Keep your own copy outside the extension and point
  `EXP_SSR_SITE_CONFIG` at it, for example `/etc/exp-react-ssr/react.json`.
- Switching something **off** takes effect at once for module pages; for classes and held addresses, see
  [Purging by hand](purging-by-hand.md) to drop copies already cached.

## Related pages

- [Write the site settings: exp:react:config](write-the-site-settings-exp-react-config.md)
