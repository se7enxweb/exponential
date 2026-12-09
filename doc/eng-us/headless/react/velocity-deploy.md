# exp:velocity deploy and restarting the services

> Exponential React · developer and operations guide · [All pages](README.md)

A site with `react_media` has two kinds of server processes: the PHP side (PHP-FPM or Velocity), which renders the
media design, answers every form and serves the API, and the Node.js SSR service, which renders the React pages.
Each has its own deploy. This page tells you which one a change needs, and in which order.

## Which change needs what

| You changed | Deploy |
|---|---|
| PHP classes, operators, INI files, templates of the PHP side, translations | `./console exp:velocity deploy` |
| A kernel class added or renamed | `./console exp:velocity deploy --kernel` |
| A stylesheet or script of media (the packed CSS the React pages link too) | `./console exp:velocity deploy --packer` |
| The SSR sources (`ssr/src`), a new `ssr/dist` | restart the SSR service, then purge it |
| `ssr/site.config.json` | nothing: the service reads it again when it changes (purge for cached pages) |
| The API's answers (a kernel change of GraphQL or a feature set) | the PHP deploy, then purge the SSR service |

## The PHP side: exp:velocity deploy

One command runs every step a PHP change needs, in the order that works, and prints PASS, FAIL or SKIP for each:

```bash
./console exp:velocity deploy --dry-run --allow-root-user   # what it would do, nothing else
./console exp:velocity deploy --allow-root-user             # the usual case
./console exp:velocity deploy --kernel --allow-root-user    # a kernel class was added or renamed
```

The steps: extension autoloads (kernel autoloads too with `--kernel`), the INI caches, the template,
template-override, translation and design_base caches, the engine archive when Velocity runs from one, PHP-FPM
(wait for OPcache to revalidate, or reload the service named in `[DeploySettings] PhpFpmService`), a Velocity
restart, then the caches of rendered output (content, exphttpcache, template-block; ezjscore-packer with
`--packer`) and Velocity's response cache. Steps can be left out with `--no-autoload`, `--no-fpm` and
`--no-velocity`. The caches of rendered output are cleared only after the new code runs, so no page is rendered by
the old code and cached again.

Use `--no-velocity` on a node where Velocity is not the server of the site, or where the site's own tooling restarts
it.

## The SSR side

`exp:velocity deploy` does not touch the Node.js service. After a new build or a new bundle:

```bash
vcc node restart <site>                          # vcc: waits until /_ssr/health answers 200
systemctl restart exp-react-ssr@<site user>      # the shipped systemd unit
curl -s http://127.0.0.1:7390/_ssr/health
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

A restart keeps the page cache: every good render is on disk in `EXP_SSR_CACHE_DIR` (default
`var/react-ssr-cache`) and is read back at start, so visitors keep getting pages while the purge renders them again.

## Order when both sides change

1. PHP side first: `exp:velocity deploy` (the API the service reads and the PHP fallback both run the new code).
2. SSR side: copy the new `ssr/dist` to every node, restart the service on each.
3. Purge the SSR service (`/_ssr/purge`), or let the kernel's webhook do it on the next publish.
4. Check a few pages: `curl -sI https://www.example.com/react/ | grep -i '^x-exp'`.

The other way round, the new React code would read API answers of the old kernel for a moment; usually harmless,
but the order above never shows a mixed state.

## Velocity's own node module

When Velocity is the site's only web server, its `node` module sends the React prefix to the service. A Velocity
restart (part of `exp:velocity deploy`) reloads its configuration; the SSR service keeps running, and while Velocity
restarts nothing reaches it anyway. See [Running behind Velocity](running-with-velocity.md).

## See also

- [Deploy checklist](deploy-checklist.md)
- [Building the SSR service](building-the-ssr-service.md)
- [Running the SSR service with vcc](running-with-vcc.md)
- [Velocity engines: deploying a PHP change](../../bc/6.0/velocity-engines.md)
- [Upgrading an installation with React through xne](xne-upgrade.md)
