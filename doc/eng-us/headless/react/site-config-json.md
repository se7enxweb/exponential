# site.config.json and exp:react:config

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service needs a few facts about the site that it does not ask the API for on every page: the site's name,
its menus, its home node, the policy pages. They live in one JSON file, `extension/sevenx_themes_react/ssr/site.config.json`,
written from the installation's own settings by the console command `exp:react:config`. The same file also holds the
three switches that decide which pages React renders.

## Writing the file

```bash
./console exp:react:config --siteaccess=react --dry-run     # print the JSON, write nothing
./console exp:react:config --siteaccess=react               # write ssr/site.config.json
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
```

The command reads the settings of the siteaccess it runs in and answers
`PASS: wrote <file> (main menu N, footer menu M items, home node H); restart the SSR service`. Run it again after a
menu change, a new installation or a change of the site's name. The site package runs it at install for the public
siteaccess.

## Where each key comes from

| Key | Source in the settings |
|---|---|
| `siteName` | `site.ini [SiteSettings] SiteName` |
| `siteDescription` | `site.ini [SiteSettings] MetaDataArray[description]`, else `SiteDescription` |
| `language` | the HTTP code of `site.ini [RegionalSettings] Locale` (`eng-US` becomes `en-US`) |
| `mainMenu`, `footerMenu` | `menu.ini [SiteInfo] MainMenuID[]` / `FooterMenuID[]`, paired with `NexusMainMenuID[]` / `NexusFooterMenuID[]` as `displayId` |
| `siteInfoRemoteId`, `footerLinksRemoteId` | `menu.ini [SiteInfo] RemoteID`, `FooterLinksRemoteID` (defaults `media-o-site-info`, `media-o-footer-links`) |
| `homeNodeId` | the node of `site.ini [SiteSettings] IndexPage`, else `content.ini [NodeSettings] RootNode` |
| `cookiePolicyNodeId`, `privacyPolicyNodeId` | `menu.ini [SiteInfo] CookiePolicyID`, `PrivacyPolicyID` |
| `basketViewName` | `shop.ini [BasketSettings] BasketViewName` (the header's cart link `/shop/<name>`) |
| `exponentialVersion` | the kernel's version |
| `siteaccesses` | `site.ini [SiteAccessSettings] AvailableSiteAccessList` |
| `footerNotice` | the footer line, translated in the siteaccess (react_media's translation names React) |

## The keys the command keeps

`enabledTypes`, `enabledModules` and `holdAliases` are not settings of the installation; they are your decisions
about which pages React renders. The command copies them from the existing file into the new one, so writing the
file again never switches a page off. See [The switches](switches.md).

```json
{
  "siteName": "Fit & Healthy",
  "language": "en-US",
  "homeNodeId": 89,
  "basketViewName": "cart",
  "enabledTypes": ["ng_frontpage", "ng_article", "ng_category"],
  "enabledModules": ["content/view/sitemap", "user/forgotpassword"],
  "holdAliases": { "video": "its manual collection shows more items than media" }
}
```

## How the service reads it

- The path is `ssr/site.config.json` next to the build, or the file named by `EXP_SSR_SITE_CONFIG`.
- The service reads it again whenever the file's modification time changes. A new menu or a switch needs no
  restart; a new `ssr/dist` does.
- One file per site: when several siteaccesses of one installation each get their own SSR service, give each its own
  file with `--file=` and `EXP_SSR_SITE_CONFIG`.

## Composer and the file

The file is part of the extension's folder. A Composer run that replaces the extension brings the shipped file back.
Keep your switches safe by writing the file outside the extension (`--file=/etc/exp-react-ssr/<name>.json` and
`EXP_SSR_SITE_CONFIG` pointing to it), or run `exp:react:config` again and put your switches back after an update.

## Checks

```bash
./console exp:react:config --siteaccess=react --dry-run | head -20
python3 -m json.tool extension/sevenx_themes_react/ssr/site.config.json > /dev/null && echo valid
curl -s http://127.0.0.1:7390/_ssr/health
```

## See also

- [The switches: enabledTypes, enabledModules, holdAliases](switches.md)
- [Building the SSR service](building-the-ssr-service.md)
- [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md)
- [The site package sevenx_multisite_react](site-package.md)
- [Deploy checklist](deploy-checklist.md)
