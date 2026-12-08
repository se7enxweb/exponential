---
title: Menus and footer on a React site
audience: website-creator, editor, admin
category: website-creation
order: 56
summary: Where the main menu, footer menu, social links and footer line of a React site come from - menu.ini, the site info object and the footer links folder - and the one command to run after a menu change.
keywords: menu, main menu, footer menu, footer, menu.ini, SiteInfo, social links, site info, footer links, footerNotice, mainMenu, footerMenu, exp:react:config, menu change
type: help
---
# Menus and footer on a React site

| Part | Comes from | Change it in |
|---|---|---|
| Main menu | `menu.ini [SiteInfo]` of the siteaccess, written to `mainMenu` | the siteaccess's `menu.ini.append.php` |
| Footer menu | `menu.ini [SiteInfo]`, written to `footerMenu` | the same file |
| Social links, site information | the site info object (`siteInfoRemoteId`) | the administration: edit that object |
| Footer links | the footer links folder (`footerLinksRemoteId`) | the administration: its children |
| Footer line | the translated `footerNotice` | the extension's translation |

The menu entries' **names** and **addresses** come from the content: renaming a menu page or changing its address in
the administration shows on the next render, like any content change.

## After changing which pages are in a menu

The node ids of the menus are in `ssr/site.config.json`. After changing `menu.ini`, write them again:

```bash
./console exp:react:config --siteaccess=react
```

The service picks the file up by itself. Pages already cached show the old menu until they are rendered again; purge
everything to switch at once: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'` on the server.

## The footer line

The React design's footer line says that the site is built with Exponential, Exponential Layouts and React. It is
translated per siteaccess and written by `exp:react:config`.

## Related pages

- [Write the site settings: exp:react:config](write-the-site-settings-exp-react-config.md)
