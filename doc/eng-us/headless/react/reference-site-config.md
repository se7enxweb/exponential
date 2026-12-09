# Reference: site.config.json keys

> Exponential React · developer and operations guide · [All pages](README.md)

`ssr/site.config.json` holds the site settings the SSR service renders with: menus, site information, the front page,
and the switches that decide which pages React draws. One build serves any installation because these values come
from this file. The service reads it at run time and reads it again whenever its modification time changes, so no
restart is needed. `EXP_SSR_SITE_CONFIG` names another file.

## Writing it

```bash
./console exp:react:config --siteaccess=react --dry-run      # print the JSON, write nothing
./console exp:react:config --siteaccess=react                # write extension/sevenx_themes_react/ssr/site.config.json
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
# PASS: wrote ... (main menu 6, footer menu 5 items, home node 89); restart the SSR service
```

The command reads the INI settings of the siteaccess it runs in and **keeps** `holdAliases`, `enabledTypes` and
`enabledModules` from the existing file. Run it again after a menu change.

## Keys written by `exp:react:config`

| Key | Type | Source | Used for |
|---|---|---|---|
| `comment` | string | the command | names the siteaccess it was written from |
| `siteName` | string | `site.ini [SiteSettings] SiteName` | titles, the logo, `og:site_name` |
| `siteDescription` | string | `site.ini [SiteSettings] MetaDataArray[description]`, else `SiteDescription` | the meta description fallback |
| `language` | string | the HTTP code of `site.ini [RegionalSettings] Locale` (`en-US`) | `<html lang>`, `Content-Language` |
| `mainMenu` | `{nodeId, displayId}[]` | `menu.ini [SiteInfo] MainMenuID[]` paired with `NexusMainMenuID[]` | the header's main menu |
| `footerMenu` | `{nodeId, displayId}[]` | `menu.ini [SiteInfo] FooterMenuID[]` paired with `NexusFooterMenuID[]` | the footer menu |
| `siteInfoRemoteId` | string | `menu.ini [SiteInfo] RemoteID` (default `media-o-site-info`) | the site information object (social links) |
| `footerLinksRemoteId` | string | `menu.ini [SiteInfo] FooterLinksRemoteID` (default `media-o-footer-links`) | the footer links folder |
| `homeNodeId` | number | the node of `site.ini [SiteSettings] IndexPage`, else `content.ini [NodeSettings] RootNode` | breadcrumbs, the site map, topics |
| `cookiePolicyNodeId` | number | `menu.ini [SiteInfo] CookiePolicyID` | the cookie banner's link |
| `privacyPolicyNodeId` | number | `menu.ini [SiteInfo] PrivacyPolicyID` | the privacy link |
| `basketViewName` | string | `eZBasket::viewName()` (`shop.ini [BasketSettings] BasketViewName`) | the header's cart link `/shop/<name>`; absent: `basket` |
| `exponentialVersion` | string | `eZPublishSDK::version()` | informational |
| `siteaccesses` | string[] | `site.ini [SiteAccessSettings] AvailableSiteAccessList[]` | links into another siteaccess stay as they are |
| `footerNotice` | string | the translation of the footer line in the siteaccess | the footer line |

`displayId` is the node whose name and address the menu shows; when the `Nexus...` list has no entry at that position,
it equals `nodeId`.

## Keys you keep by hand (the switches)

| Key | Type | Absent means | Meaning |
|---|---|---|---|
| `enabledTypes` | string[] | every class the service can render | the content classes React renders; any other class answers `switched off: <class>` |
| `enabledModules` | string[] | none | module pages and node views React draws: `content/view/sitemap`, `content/view/tagcloud`, `user/forgotpassword`, `user/login`, `user/edit`, `user/register`, `shop/basket`, `shop/cart`, `shop/wishlist`, `content/search` |
| `holdAliases` | `{alias: reason}` | nothing held | URL aliases (without the prefix) that stay with PHP; the answer says `held back: <reason>` |

A class or address taken out of the switches goes to PHP on its next render; a module taken out of `enabledModules`
goes to PHP at once, before the page cache is asked.

## A complete example

```json
{
  "siteName": "Fit & Healthy",
  "siteDescription": "An Exponential multisite installation",
  "language": "en-US",
  "mainMenu": [{ "nodeId": 92, "displayId": 167 }, { "nodeId": 130, "displayId": 168 }],
  "footerMenu": [{ "nodeId": 163, "displayId": 195 }],
  "siteInfoRemoteId": "media-o-site-info",
  "footerLinksRemoteId": "media-o-footer-links",
  "homeNodeId": 89,
  "cookiePolicyNodeId": 91,
  "privacyPolicyNodeId": 90,
  "basketViewName": "cart",
  "footerNotice": "This demo site is built on Exponential 6.0.15+, Exponential Layouts, and React",
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe", "ng_landing_page",
                   "ng_topic", "ng_person", "ng_news", "ng_gallery", "ng_contact_form"],
  "enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"],
  "holdAliases": { "video": "its manual collection still shows more items than media" }
}
```

## See also

- [The switches](switches.md)
- [site.config.json and exp:react:config](site-config-json.md)
- [Reference: environment variables](reference-environment.md)
- [Reference: console commands](reference-console-commands.md)
