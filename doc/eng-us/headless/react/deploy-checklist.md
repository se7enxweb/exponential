# Deploy checklist

> Exponential React · developer and operations guide · [All pages](README.md)

A short list to go through for every React deploy: a new build, a new release of the extension, or a new page type
switched on. Each line has the command that proves it. Copy it into your change ticket and tick it off.

## Before

- [ ] The sources pass their checks:
      `cd extension/sevenx_themes_react/ssr && npm run typecheck && npm test && npm run build`
- [ ] The build is complete: `ls dist/server.js dist/client/.vite/manifest.json`
- [ ] A test instance renders the changed pages (`EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_WARM=off ...`,
      see [Building the SSR service](building-the-ssr-service.md)).
- [ ] Parity of the changed page types is at the floor or above:
      `./console exp:react:parity --url=<page> --ssr=http://127.0.0.1:7399 --min=96`
- [ ] The previous `ssr/dist` is kept (`cp -a dist dist.previous`) for a quick way back.
- [ ] For a release: `ssr/bundle.sha256` names the bundle of the new version, and `ezinfo.php`,
      `extension.xml` and `composer.json` carry the same version.

## PHP side (when PHP, INI, templates or the kernel changed)

- [ ] `./console exp:velocity deploy --dry-run --allow-root-user`, then without `--dry-run`
      (`--kernel` for a new kernel class, `--packer` for media's stylesheets or scripts).
- [ ] Every step PASS or SKIP.

## SSR side

- [ ] The same `ssr/dist` on every web node.
- [ ] Restart on every node: `vcc node restart <site>` or `systemctl restart exp-react-ssr@<site user>`.
- [ ] Health: `curl -s http://127.0.0.1:7390/_ssr/health` shows `"status":"ok"`, `"client":true` and, where set up,
      `"webhook":true` and the Valkey store in `apiCache`.
- [ ] `ssr/site.config.json` still holds your switches (a Composer run brings the shipped file back):
      `grep -A3 enabledTypes extension/sevenx_themes_react/ssr/site.config.json`.
- [ ] Purge: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## After

- [ ] The pages answer from React where intended:
      `curl -sI https://www.example.com/react/ | grep -i '^x-exp'` shows `X-Exp-Render: react-ssr`.
- [ ] The fallback still works: `curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/ | grep -i x-exp-render`
      shows `php-fallback`.
- [ ] No new errors in the log: `journalctl -u <unit> -n 50 --no-pager | grep -E '"status":503|render-failed'`.
- [ ] A form still posts (search, contact): its answer is the kernel's page.
- [ ] Parity on the live site: `./console exp:react:parity --url=https://www.example.com/react/ --min=96`.
- [ ] A browser look at one page per changed type, light and dark, phone and desktop; the console shows no
      `react_media: hydration` line.

## If something is wrong

Take the smallest step back that removes the problem ([Rolling back](rolling-back.md)): an address into
`holdAliases`, a class out of `enabledTypes`, the previous `dist/`, or the route to Node switched off. The PHP media
page answers in the meantime.

## Upgrades through xne

For a kernel upgrade, add:

- [ ] `xne plan --root=...` reviewed; `xne upgrade --root=...` ends with `PASS` and a backup id.
- [ ] `./console exp:upgrade --stages=scripts` lists `6.0.15-sevenx-themes-react-ssr-bundle` as done or present.
- [ ] The SSR service restarted after the upgrade (xne does not restart Node).

## See also

- [Building the SSR service](building-the-ssr-service.md)
- [exp:velocity deploy and restarting the services](velocity-deploy.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
- [Rolling back](rolling-back.md)
- [Health and monitoring](health-and-monitoring.md)
