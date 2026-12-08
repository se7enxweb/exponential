---
title: Running the SSR service
audience: admin, hosting
category: hosting
order: 60
summary: The Node.js service that renders React pages - what it needs (Node.js 22 or later, the built ssr/dist), the three ways to run it (vcc, the Velocity node module, systemd with nginx), the routing rules every way shares, and the first checks.
keywords: SSR service, Node.js, server.js, ssr/dist, vcc, Velocity, vc, systemd, nginx, 127.0.0.1:7390, routing, GET, HEAD, X-Accel-Redirect, @exp_ssr_php, health, run, start
type: help
---
# Running the SSR service

## What it is

A small Node.js program, `extension/sevenx_themes_react/ssr/dist/server.js`. It needs **Node.js 22 or later** (24
recommended) and nothing else: React and the SDK are bundled into `dist/`, so the running service needs no
`node_modules`. It listens on **127.0.0.1:7390** by default and runs as the site's own system user.

## Three ways to run it

| Way | For | Page |
|---|---|---|
| vcc node engine | servers with Plesk and Velocity, managed by vcc | [Run with vcc](run-with-vcc.md) |
| Velocity `node` module | sites served by Exponential Velocity (`vc`), with the next Velocity release | [Run with Velocity](run-with-velocity.md) |
| systemd unit + nginx | any Linux server | [Run with systemd and nginx](run-with-systemd-and-nginx.md) |

## The routing every way shares

- `GET` and `HEAD` below the siteaccess's prefix go to Node.
- Node answers a page it renders with `X-Exp-Render: react-ssr`.
- Node declines any other page with status 501, `X-Exp-SSR: pass` and `X-Accel-Redirect: @exp_ssr_php`; the front
  serves PHP media instead.
- A refused connection, a timeout, a 5xx answer, any other method, and a request with `X-Exp-SSR: off` go to PHP.
- Static files never reach Node, except the service's own browser bundle below `<prefix>/_ssr/`.

## First checks

```bash
curl -s http://127.0.0.1:7390/_ssr/health          # {"status":"ok", ...}
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
```

## After a new build or release

Restart the service so it loads the new `ssr/dist`: `vcc node restart <site>`, or
`systemctl restart exp-react-ssr@<user>`. Its page cache is kept on disk and restored at start, so visitors get
pages at once after a restart.

## Related pages

- [SSR service settings](ssr-service-settings.md)
- [Health check and logs](health-check-and-logs.md)
