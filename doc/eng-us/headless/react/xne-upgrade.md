# Upgrading an installation with React through xne

> Exponential React · developer and operations guide · [All pages](README.md)

An installation that runs `react_media` is upgraded like any other Exponential installation: with **xne**, the
Exponential Network's upgrade tool, which plans the upgrade, makes a verified backup, runs the kernel's staged
upgrade and rolls everything back by itself when a step fails. This page shows the React-specific parts: the
extension package, the SSR bundle, and the service restart afterwards.

## The staged upgrade in one table

xne moves the files, then runs the kernel's `exp:upgrade`, whose steps are grouped in stages that always run in this
order (`expUpgradeRegistry::STAGES`):

| # | Stage | What it does | React part |
|---|---|---|---|
| 1 | `code` | the checkout moved to the target | the kernel's code |
| 2 | `libraries` | `vendor/` and the Composer packages as `composer.lock` names them | the new sources of `sevenx_themes_react` (not its build) |
| 3 | `database` | tables, columns, rows the release needs | nothing of React |
| 4 | `scripts` | the PHP upgrade steps, the kernel's and the extensions' | `expReactUpgradeStepSsrBundle` puts the pinned `ssr/dist` in place |
| 5 | `finish` | `exp:velocity deploy --kernel` and a request to the front page | PHP side only: the SSR service is a separate process |

## Step by step

```bash
xne detect --root=/var/www/vhosts/example.com/doc/www.example.com
xne traps  --root=...
xne plan   --root=...                         # changes nothing
xne upgrade --root=... --dry-run              # the same plan, through the upgrade command
xne upgrade --root=...                        # backup, files, stages, health check
```

The result is one line: `PASS: upgraded ... (backup <id>)`, `FAIL: <reason>; rolled back to backup <id>` or
`REFUSED: ...`. Note the backup id; `xne rollback <id>` takes files and database back to it later.

## Bringing the extension to a release

The extension is a Composer package (`se7enxweb/sevenx-themes-react`). The kernel's own `composer.json` pins the
version that goes with a release, for example `~0.0.1.5`. To move the extension to a newer release tag in the same
upgrade:

```bash
xne plan    --root=... --package=se7enxweb/sevenx-themes-react:0.0.1.5
xne upgrade --root=... --package=se7enxweb/sevenx-themes-react:0.0.1.5
```

The plan refuses a package that is not installed, not an extension, older than the installed version, or a tag the
repository does not have. After the upgrade `composer.lock` must name that version, else the health check fails and
everything rolls back.

An installation whose extensions are live git checkouts never has Composer run over them:
`--skip-stage=libraries --reason="<why>"`. Then update the extension's checkout yourself and let the scripts stage
install the bundle.

## The SSR bundle in the upgrade

The libraries stage replaces the extension's folder, so `ssr/dist` is gone after it. The scripts stage brings it back:
`expReactUpgradeStepSsrBundle` downloads the bundle of the installed version and accepts it only when its SHA-256
equals `ssr/bundle.sha256`. This works when the extension is active for the console run (in `ActiveExtensions[]`); see
[The upgrade step](upgrade-step-ssr-bundle.md) for the check and for an extension switched on per siteaccess.

## After the upgrade

xne reloads the PHP side (with `Restart=auto` the PHP-FPM that serves the site, and Velocity), but it does not
restart the Node.js service. Do it, then check:

```bash
vcc node restart <site>                         # or: systemctl restart exp-react-ssr@<site user>
curl -s http://127.0.0.1:7390/_ssr/health       # version, "client": true
./console exp:react:config --siteaccess=react --dry-run | head
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
```

`exp:react:config` is worth a look because Composer brings the shipped `site.config.json` back: put your switches
back, or keep the file outside the extension ([site.config.json](site-config-json.md)).

## Rolling back

```bash
xne backups  --root=...
xne rollback --root=... <backup id>
vcc node restart <site>
```

A rollback restores files (the extension folder included) and the database; restart the SSR service so it runs the
build of the restored version.

## See also

- [The upgrade step expReactUpgradeStepSsrBundle](upgrade-step-ssr-bundle.md)
- [exp:velocity deploy and restarting the services](velocity-deploy.md)
- [Rolling back](rolling-back.md)
- [Upgrading with the console](../../guides/upgrading-with-the-console.md)
- [Deploy checklist](deploy-checklist.md)
