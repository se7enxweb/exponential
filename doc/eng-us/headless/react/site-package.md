# The site package sevenx_multisite_react

> Exponential React · developer and operations guide · [All pages](README.md)

`sevenx_multisite_react` installs a complete Exponential site whose public pages are rendered by React. It is the
`sevenx_multisite` package (the media multisite with its demo content, users and roles) plus the extension
`sevenx_themes_react`, the design `react_media` for the public siteaccess, and one more post-install step that builds
the SSR service. The public demo react.demo.exponential.earth is rebuilt from this package.

## What it changes compared with sevenx_multisite

| Part | sevenx_multisite_react |
|---|---|
| Extensions | `sevenx_themes_react` in the extension list, right after `sevenx_themes_media` (so it is in `ActiveExtensions[]`) |
| Public siteaccess and its translation | `SiteDesign=react_media`, then `media`, `ezwebin`, `standard`, `base` |
| Other public siteaccesses | stay on `media` |
| Version view | allows `react_media` |
| Post-install | `postInstallBuildReactSSR`, the last step |

Everything else (siteaccess names, users, roles, the demo content) is the same as `sevenx_multisite`.

## Installing

From the console, as the kernel's CI and the extension's parity workflow do:

```bash
php bin/php/install.php --db=sqlite --package=sevenx_multisite_react --url=https://www.example.com \
    --password='<admin password>' --title="Fit & Healthy" --apply --no-crontab
cat var/log/sevenx_themes_react-install.log
grep '^SiteDesign=' settings/siteaccess/site/site.ini.append.php
```

The extension itself comes through Composer (`composer require se7enxweb/sevenx-themes-react`); the kernel's root
`composer.json` already requires it.

## The post-install step

`postInstallBuildReactSSR` never fails the installation. It says what it did in the console and in
`var/log/sevenx_themes_react-install.log`:

1. **GraphQL on**: every siteaccess on `react_media` gets `settings/siteaccess/<name>/graphql.ini.append.php` with
   `[GraphQLSettings] Enabled=enabled` (an existing file is left alone).
2. **Site settings**: `exp:react:config --siteaccess=<public siteaccess>` writes `ssr/site.config.json`.
3. **Build**: with an npm whose Node.js is 22 or later (the `PATH`, Plesk's `/opt/plesk/node/*/bin/npm`,
   `/usr/bin/npm`, `/usr/local/bin/npm`), `npm run deps && npm run build` in `ssr/`, logged to
   `var/log/sevenx_themes_react-ssr-build.log`. The SDK packages come from npm (`^1.0.2`); the build needs no access
   to GitHub. `EXP_REACT_SSR_NO_NPM=1` in the installer's environment skips the build.
4. **Prebuilt bundle**: when there is no build, the release asset `sevenx_themes_react-ssr-dist-<version>.tar.gz` of
   the installed version, accepted only when its SHA-256 matches.
5. **Otherwise** the site serves the media design through PHP; the log says how to build later.

At the end it prints how to run the service:

```text
with vcc:     vcc node enable <site> --prefix=/ --siteaccess=<siteaccess> --entry=<ssr>/dist/server.js
with systemd: the unit template in <ssr>/systemd/ (README.md there), with EXP_SSR_SITEACCESS=<siteaccess> and EXP_SSR_PATH_PREFIX=/
```

## Where to get it

The package is in `sevenx-ezpackage` and on the Exponential package server, updated together with the extension.
Pick it by name in the installer or on the command line; the regular `sevenx_multisite` stays the PHP media site.

## After the install

```bash
curl -s http://127.0.0.1:7390/_ssr/health              # once the service runs
curl -sI https://www.example.com/ | grep -i '^x-exp-render'
./console exp:react:parity --url=https://www.example.com/ --min=96
```

## See also

- [Building the SSR service](building-the-ssr-service.md)
- [The prebuilt bundle and its pinned SHA-256](prebuilt-bundle.md)
- [site.config.json and exp:react:config](site-config-json.md)
- [Running the SSR service with vcc](running-with-vcc.md)
- [Packages](../../guides/packages.md)
