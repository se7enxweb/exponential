# The upgrade step expReactUpgradeStepSsrBundle (ExtensionStepList)

> Exponential React · developer and operations guide · [All pages](README.md)

An update through Composer or xne brings the new sources of `sevenx_themes_react`, but not its build: `ssr/dist` is
not part of the package. The extension therefore registers an upgrade step with the kernel's `exp:upgrade`, which
puts the prebuilt bundle of the installed release in place. This page explains how the step is found, what it does,
and what to check when the extension is switched on only in one siteaccess.

## The registration

```ini
# extension/sevenx_themes_react/settings/upgrade.ini.append.php
[UpgradeSettings]
# The prebuilt SSR service (ssr/dist) from the release bundle, checked against ssr/bundle.sha256
ExtensionStepList[]=expReactUpgradeStepSsrBundle
```

| Property | Value |
|---|---|
| Class | `expReactUpgradeStepSsrBundle` (`classes/expreactupgradestepssrbundle.php`), extends `expUpgradeBaseStep` |
| Id | `6.0.15-sevenx-themes-react-ssr-bundle` |
| Stage | `scripts` |
| Description | The prebuilt SSR service of sevenx_themes_react (ssr/dist), checked against its pinned SHA-256 |

## How the kernel finds extension steps

`expUpgradeRegistry::fromSettings()` reads `upgrade.ini [UpgradeSettings] StepList[]` and `ExtensionStepList[]`.
It reads `upgrade.ini` as the files on disk say now (past the INI cache), with the overrides and the settings of the
**active extensions of the console run**. That means:

- an extension in `ActiveExtensions[]` (`settings/override/site.ini.append.php`) is seen by every
  `./console exp:upgrade`, and its step runs;
- an extension switched on only in one siteaccess's `ActiveAccessExtensions[]` is not active in a plain console run:
  its `upgrade.ini.append.php` is not read, and its step is not listed.

`sevenx_themes_react` is a design extension (`DesignExtensions[]=sevenx_themes_react` in its `design.ini`). Activate
it in `ActiveExtensions[]`, as the site package does:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_react
```

If you keep it per siteaccess, put the pinned bundle in place by hand after every update
([The prebuilt bundle](prebuilt-bundle.md)).

## Checking that the step is listed

```bash
./console exp:upgrade --stages=scripts          # dry run of the scripts stage
./console exp:upgrade:steps | grep react         # every step in order
```

The dry run names the step and what it would do, for example
`download sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz, check its SHA-256 against ssr/bundle.sha256, unpack it into ssr/dist`.
A class listed in the settings that cannot be loaded is reported as
`the step class ... does not exist (autoloads not regenerated, or the extension is not active)`: regenerate the
extension autoloads (`php bin/php/ezpgenerateautoloads.php -e`) and check the activation.

## What the step does

1. **detect**: not applicable without `ssr/bundle.sha256` (a source checkout); missing without `ssr/dist/server.js`;
   present for a local build (no mark) or for the pinned bundle; missing for a bundle of another release.
2. **plan**: one line, the download and the check, or nothing.
3. **apply**: reads the version from `ezinfo.php`, downloads
   `https://github.com/se7enxweb/sevenx_themes_react/releases/download/v<version>/sevenx_themes_react-ssr-dist-<version>.tar.gz`,
   compares its SHA-256 with the pin (a mismatch stops the step: `nothing was changed`), unpacks it, copies `dist/`
   into `ssr/dist` and writes the mark `ssr/dist/.bundle.sha256`.

It answers `ssr/dist of <version> put in place (...)` and reminds you to restart the SSR service.

## Running it

```bash
./console exp:upgrade --stages=scripts --apply
vcc node restart <site>                    # or: systemctl restart exp-react-ssr@<site user>
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

`./console exp:upgrade --apply` runs it with every other pending step, and `xne upgrade` runs the kernel's
`exp:upgrade`, so the step is part of every regular upgrade.

## See also

- [The prebuilt bundle and its pinned SHA-256](prebuilt-bundle.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
- [Upgrade steps for extensions](../../guides/upgrade-steps-for-extensions.md)
- [Upgrading with the console](../../guides/upgrading-with-the-console.md)
- [Reference: INI settings](reference-ini-settings.md)
