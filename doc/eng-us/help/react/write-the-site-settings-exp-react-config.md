---
title: "Write the site settings: exp:react:config"
audience: website-creator, admin
category: website-creation
order: 54
summary: The command exp:react:config writes site.config.json from a siteaccess's settings - site name, description, language, menus, policy pages, cart, footer line - keeps your switches, and has a dry run and an output file option.
keywords: exp:react:config, reactconfig.php, site.config.json, --siteaccess, --dry-run, --file, menu.ini, SiteInfo, site.ini, shop.ini, menus, footer, switches kept
type: help
---
# Write the site settings: exp:react:config

The SSR service does not read INI files. `exp:react:config` reads them for it and writes `ssr/site.config.json`.

```bash
./console exp:react:config --siteaccess=react --dry-run     # print the JSON, change nothing
./console exp:react:config --siteaccess=react               # write ssr/site.config.json
./console exp:react:config --siteaccess=react --file=/etc/exp-react-ssr/react.json
```

## What it writes

The site name, description and language; the main and footer menus from `menu.ini [SiteInfo]`; the site info and
footer links objects; the home node; the cookie and privacy policy pages; the cart's view name from `shop.ini`; the
footer line translated for that siteaccess; the installed Exponential version; the list of siteaccesses.

## What it keeps

`enabledTypes`, `enabledModules` and `holdAliases` from the existing file stay as they are. Your switches survive
every run.

## When to run it

- After changing a menu, the site name or the description in the settings.
- After moving or replacing the policy pages or the footer links folder.
- After an installation copies a site to another server (node ids may differ).

The installer of `sevenx_multisite_react` runs it once for the public siteaccess.

## Related pages

- [The file site.config.json](site-config-json.md)
- [Menus and footer](menus-and-footer.md)
