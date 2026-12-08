---
title: Upgrading a React site with xne
audience: admin, hosting
category: hosting
order: 86
summary: Upgrade an installation with Exponential React through xne - plan, dry run, upgrade with backup and automatic rollback, bringing sevenx_themes_react to a release with --package, the upgrade step that puts the checked SSR bundle in place, and the restart afterwards.
keywords: upgrade, xne, xne plan, xne upgrade, xne rollback, --package, se7enxweb/sevenx-themes-react, exp:upgrade, expReactUpgradeStepSsrBundle, ssr/dist, bundle, restart, backup, Composer
type: help
---
# Upgrading a React site with xne

Upgrade Exponential installations with **xne**, never by hand: it plans the upgrade, makes a verified backup, applies
it, checks the result and rolls everything back by itself when a step fails.

## Steps

```bash
xne detect  --root=/var/www/vhosts/<account>/doc/<host>
xne plan    --root=/var/www/vhosts/<account>/doc/<host> --json
xne upgrade --root=/var/www/vhosts/<account>/doc/<host> --dry-run
xne upgrade --root=/var/www/vhosts/<account>/doc/<host> --json
```

Read `blocked` and `warnings` in the plan first.

## Bringing the React extension to a release

`--package` brings an installed extension package to one release tag in the same upgrade:

```bash
xne upgrade --root=/var/www/vhosts/<account>/doc/<host> --package=se7enxweb/sevenx-themes-react:0.0.1.6 --dry-run
```

The tag must exist in the extension's repository; xne checks `composer.lock` afterwards and rolls back otherwise.

## The SSR service after the upgrade

Composer brings the extension's sources, not its build (`ssr/dist`). The upgrade step
**`expReactUpgradeStepSsrBundle`** (`6.0.15-sevenx-themes-react-ssr-bundle`, stage scripts), which xne runs through the
kernel's `exp:upgrade`, puts it back:

- when `ssr/dist/server.js` is missing, or `ssr/dist` is an older release bundle;
- it downloads `sevenx_themes_react-ssr-dist-<version>.tar.gz` of the installed version and accepts it only when
  its SHA-256 equals `ssr/bundle.sha256`;
- a build of your own (`npm run build`, without the bundle mark) is never replaced.

Check it without changing anything: `./console exp:upgrade --stages=scripts`.

## Afterwards

1. Restart the SSR service: `vcc node restart <site>` or `systemctl restart exp-react-ssr@<user>`.
2. Run `exp:react:config` if the release changed the site settings, keeping your switches.
3. Check: `curl -sI https://<host>/ | grep -i '^x-exp-render'` and `exp:react:parity` on a few pages.

If something goes wrong: `xne rollback --root=...` returns files and database to the backup.

## Related pages

- [The prebuilt SSR bundle](the-prebuilt-ssr-bundle.md)
- [Updating with Git](../update-with-git.md)
