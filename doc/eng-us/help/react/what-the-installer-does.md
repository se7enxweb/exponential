---
title: What the installer of sevenx_multisite_react does
audience: website-creator, admin, hosting
category: website-creation
order: 42
summary: The React steps of the sevenx_multisite_react installer - design lists, GraphQL for React siteaccesses, exp:react:config, the npm build or the checked prebuilt bundle, the fallback to PHP - and the logs it writes.
keywords: installer, post-install, postInstallBuildReactSSR, npm run deps, npm run build, prebuilt bundle, SHA-256, bundle.sha256, EXP_REACT_SSR_NO_NPM, GraphQL, graphql.ini, exp:react:config, site.config.json, log, sevenx_themes_react-ssr-build.log
type: help
---
# What the installer of sevenx_multisite_react does

On top of everything `sevenx_multisite` installs, the React package:

1. **Activates the extension** `sevenx_themes_react`, after `sevenx_themes_media`.
2. **Sets the design list** of the public siteaccess `site` (and its translation `ger`) to `react_media`, then
   `media`, `ezwebin`, `standard`, `base`. The second site (`bold`, `bold_ger`) stays on media; the version view
   allows `react_media`.
3. **Switches on GraphQL** in every siteaccess on `react_media`: it writes `graphql.ini.append.php` with
   `[GraphQLSettings] Enabled=enabled` there, unless the file exists.
4. **Writes the site settings** for the service: `exp:react:config --siteaccess=site` fills `ssr/site.config.json`
   with the site name, description, language, menus and policy pages of the installed site.
5. **Builds the SSR service**, in this order:
   - npm is reachable and Node.js is 22 or later: `npm run deps && npm run build` in
     `extension/sevenx_themes_react/ssr` (log: `var/log/sevenx_themes_react-ssr-build.log`);
   - otherwise, or if the build fails: the **prebuilt bundle** of the extension's release
     (`sevenx_themes_react-ssr-dist-<version>.tar.gz`), accepted only when its SHA-256 equals the one pinned in the
     extension (`ssr/bundle.sha256`);
   - otherwise nothing: the site is served by PHP media and can be built later.
6. **Prints how to run it**, for example:

```text
  with vcc:     vcc node enable <site> --prefix=/ --siteaccess=site --entry=<root>/extension/sevenx_themes_react/ssr/dist/server.js
  with systemd: the unit template in <root>/extension/sevenx_themes_react/ssr/systemd/ (README.md there), with EXP_SSR_SITEACCESS=site and EXP_SSR_PATH_PREFIX=/
```

Every message also goes to `var/log/sevenx_themes_react-install.log`.

## Skip the npm build

On a server without Node.js tools, or to use the checked bundle on purpose, set `EXP_REACT_SSR_NO_NPM=1` in the
installer's environment.

## Related pages

- [The prebuilt SSR bundle](the-prebuilt-ssr-bundle.md)
- [Running the SSR service](running-the-ssr-service.md)
