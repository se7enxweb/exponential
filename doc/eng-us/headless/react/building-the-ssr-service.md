# Building the SSR service (ssr/dist)

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service of the design `react_media` lives in `extension/sevenx_themes_react/ssr/`. Its sources are
TypeScript (strict) and React 19; Vite turns them into one folder, `ssr/dist`, that holds everything the running
service needs. This page shows how that build is made, what it contains, and how to check it before you deploy.

## What you need

| Tool | Version | Why |
|---|---|---|
| Node.js | 22 or later (`"engines": {"node": ">=22"}` in `ssr/package.json`); 24 recommended | runs Vite, the tests and later the service |
| npm | the one that comes with that Node.js | installs the dependencies, among them the `@exponentialcms/*` SDK packages from npm (`^1.0.2`, see [The TypeScript SDK](../typescript-sdk.md#site-packages-sevenx_themes_react)) |
| Network access to npm | at build time only | the running service needs no `node_modules` |

No PHP and no database are needed for the build itself.

## The commands

```bash
cd extension/sevenx_themes_react/ssr
npm run deps        # npm install --no-audit --no-fund
npm run typecheck   # tsc --noEmit -p tsconfig.json
npm test            # npm run build, then node --test test/*.test.mjs
npm run build       # the browser bundle, then the server bundle
```

`npm run build` runs two Vite builds, in this order:

1. `vite build --config vite.client.config.ts`: the browser bundle from `src/client.tsx` into `dist/client/`,
   with a manifest (`dist/client/.vite/manifest.json`) and hashed file names (`assets/[name]-[hash].js`). The
   folder is emptied first.
2. `vite build --config vite.server.config.ts`: the Node.js entries `server`, `lib`, `apicache`, `webhook`,
   `selfsign`, `loadmore` and `render` as ESM files (`dist/server.js`, `dist/lib.js` ...), with
   `ssr.noExternal: true`, so React and the SDK are bundled in. Target `node22`, no source maps.

## What ends up in ssr/dist

```text
ssr/dist/
  server.js            the service (node dist/server.js)
  lib.js, apicache.js, webhook.js, selfsign.js ...   the pure helpers, also imported by the tests
  chunks/              shared code of the server entries
  client/.vite/manifest.json
  client/assets/*.js   the browser bundle, served by the service below <prefix>/_ssr/assets/
```

The service finds its browser entry through the manifest at start. Without it pages still render, but they never
hydrate: `GET /_ssr/health` then answers `"client": false`.

## Checking a build

```bash
ls dist/server.js dist/client/.vite/manifest.json
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
  EXP_SSR_WARM=off EXP_SSR_CACHE_DIR="$PWD/../../../var/tmp/ssr-cache-test" node dist/server.js &
curl -s http://127.0.0.1:7399/_ssr/health
curl -sI http://127.0.0.1:7399/react/ | grep -i '^x-exp'
```

`EXP_SSR_WARM=off` keeps the test instance from crawling the site, and its own `EXP_SSR_CACHE_DIR` keeps it from
restoring the copies of the running service. Stop it with `kill %1` when you are done.

## Build or prebuilt bundle?

| Situation | Use |
|---|---|
| You changed the sources (a fork, a new component) | `npm run build` |
| A server with Node.js but no route to npm or GitHub | the [prebuilt bundle](prebuilt-bundle.md) of the installed release |
| An update through Composer or xne | the upgrade step puts the bundle of the release back ([upgrade step](upgrade-step-ssr-bundle.md)) |
| A fresh site from the package | the package builds it at install ([site package](site-package.md)) |

A build of your own carries no bundle mark (`ssr/dist/.bundle.sha256`), so the upgrade step never replaces it.

## After the build

A new `dist/` reaches visitors only after a restart of the service (`vcc node restart <site>`,
`systemctl restart exp-react-ssr@<site user>`, or the restart of your own unit). `ssr/site.config.json` is
different: the service reads it again whenever it changes. With several web nodes, copy the same `ssr/dist` to
every node before you restart any of them.

## See also

- [The prebuilt bundle and its pinned SHA-256](prebuilt-bundle.md)
- [site.config.json and exp:react:config](site-config-json.md)
- [Running the SSR service with vcc](running-with-vcc.md)
- [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md)
- [Deploy checklist](deploy-checklist.md)
