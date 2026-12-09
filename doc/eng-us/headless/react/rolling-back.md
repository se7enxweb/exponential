# Rolling back: per page type, per siteaccess, per release

> Exponential React · developer and operations guide · [All pages](README.md)

Every step of a React rollout can be taken back, and the PHP media page is always there to answer in its place.
This page lists the ways back, from the smallest (one address) to the largest (a whole upgrade), with the command for
each and how to confirm it worked.

## The ladder

| Scope | How | Takes effect |
|---|---|---|
| One address | add it to `holdAliases` in `site.config.json` | next render; purge for at once |
| One page type (class) | take it out of `enabledTypes` | next render; purge for at once |
| One module page or node view | take it out of `enabledModules` | the next request |
| The SSR build | put the previous `ssr/dist` back, restart the service | after the restart |
| The extension release | install the previous release (Composer, or the upgrade's backup), restart | after the restart |
| The whole siteaccess | stop routing it to Node, or set `SiteDesign=media` | at once / after the cache clear |
| A whole upgrade | `xne rollback <backup id>` | after the rollback and a restart |

## One address or one page type

```json
"holdAliases": { "recipes/power-up-smoothie": "meta description differs from media" },
"enabledTypes": ["ng_frontpage", "ng_article", "ng_category"]
```

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
curl -sI http://127.0.0.1:7390/react/recipes/power-up-smoothie | grep -i '^x-exp-ssr-reason'
# X-Exp-SSR-Reason: held back: meta description differs from media
```

The file is read again when it changes; no restart. With several web nodes, change every node's file.

## The SSR build

A build is one folder. Keep the previous one next to it before you deploy:

```bash
cd extension/sevenx_themes_react/ssr
cp -a dist dist.previous        # before the new build
# ... the new build misbehaves:
mv dist dist.failed && mv dist.previous dist
vcc node restart <site>         # or: systemctl restart exp-react-ssr@<site user>
```

A bundle installed by the upgrade step carries its mark (`dist/.bundle.sha256`); after a rollback to a release
bundle the step finds the mark of that release and leaves it alone as long as the installed version pins it.

## The extension release

Releases are permanent; a rollback installs the earlier version, it never changes a tag. With xne, an extension
package moves only forward (`--package=` refuses an older version), so to go back to the release before an upgrade
use the upgrade's backup (below), or Composer with an exact version and then the upgrade step:

```bash
composer require se7enxweb/sevenx-themes-react:0.0.1.4
./console exp:upgrade --stages=scripts --apply      # puts the pinned bundle of 0.0.1.4 in place
vcc node restart <site>
```

## The whole siteaccess

Fastest: stop routing to Node. `vcc node disable <site>` (the nginx file goes back byte for byte), remove the
`node` option of the Velocity site, or comment out the nginx location. The siteaccess then renders with PHP media at
once, because `react_media` falls through to `media`. To switch the design itself back, see
[Switching a siteaccess](switching-a-siteaccess.md).

Even without any of this: stop the service, and every request goes to PHP.

## A whole upgrade

```bash
xne backups  --root=...
xne rollback --root=... <backup id>      # files (the extension folder included) and database
vcc node restart <site>
```

## Confirming

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'   # php-fallback or react-ssr, as intended
curl -s http://127.0.0.1:7390/_ssr/health
```

## See also

- [The switches](switches.md)
- [Switching a siteaccess](switching-a-siteaccess.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
- [Deploy checklist](deploy-checklist.md)
- [Why did PHP answer?](why-php-answered.md)
