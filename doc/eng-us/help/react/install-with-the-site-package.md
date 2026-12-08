---
title: Install a React site with the site package
audience: website-creator, admin, hosting
category: website-creation
order: 41
summary: Install the media multisite with React from the start - pick the site package sevenx_multisite_react, what you need (Exponential 6.0.15, Node.js 22 or later for the build), what the installation does, and the first checks afterwards.
keywords: install, site package, sevenx_multisite_react, installer, setup wizard, kickstart, exp:install, Node.js, npm, Composer, se7enxweb/sevenx-themes-react, MultiSite Installation with React media design
type: help
---
# Install a React site with the site package

The site package **`sevenx_multisite_react`** ("MultiSite Installation with React media design") installs the same
sites, structure, users, roles and demo content as the MultiSite default installation (`sevenx_multisite`), with the
public site rendered by React.

## What you need

- Exponential 6.0.15 or later with the extensions of the multisite.
- The extension `sevenx_themes_react` (Composer: `composer require se7enxweb/sevenx-themes-react`).
- Node.js **22 or later** (24 recommended) on the web server, to build and run the SSR service. Without Node.js the
  site still installs and is served by the PHP media design.

## Steps

1. Start the installation as usual (the setup wizard, or `exp:install` / kickstart on the command line).
2. Choose the site package **sevenx_multisite_react** by its name. The installers offer it like any other site
   package; there is no separate React option.
3. Finish the installation. At the end, the installer builds the SSR service and prints how to run it; see
   [What the installer does](what-the-installer-does.md).
4. Start the SSR service: [Running the SSR service](running-the-ssr-service.md).

## First checks

```bash
curl -sI https://www.example.com/ | grep -i '^x-exp-render'      # react-ssr once the service runs
curl -s http://127.0.0.1:7390/_ssr/health                       # {"status":"ok", ...}
cat var/log/sevenx_themes_react-install.log                     # what the installer did
```

Until the service runs, `X-Exp-Render` is absent or `php-fallback` and the site looks exactly the same.

## Related pages

- [The demo site](the-demo-site.md)
- [Siteaccesses: react, site, admin and editor](siteaccesses-react-site-admin-editor.md)
