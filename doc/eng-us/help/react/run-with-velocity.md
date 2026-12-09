---
title: Run the SSR service with Exponential Velocity
audience: admin, hosting
category: hosting
order: 62
summary: Serve React pages through Exponential Velocity (vc) with its node module - enabled Debian style from mods-available, the host's node option (upstream, prefix, timeout), when Velocity serves the request itself, and starting the service.
keywords: Velocity, vc, node module, mods-available, mods-enabled, node.conf, exp:velocity mod enable node, Q.webserver.hosts, upstream, prefix, timeout, Debian style, fallback, replay
type: help
---
# Run the SSR service with Exponential Velocity

Exponential Velocity (`vc`) gets a **node module** that sends a host's URL prefix to the SSR service and serves the
same request itself whenever the service cannot or will not answer. It comes with the next Velocity release (pull
request se7enxweb/exponential-velocity#22); until then, use vcc or systemd with nginx.

## Enable the module

Debian style, from `mods-available` (the module file is `node.conf`):

```bash
./console exp:velocity mod enable node
```

Per host, set the `node` option (`Q.webserver.hosts.<host>.node`):

| Key | Meaning |
|---|---|
| `upstream` | where the service listens, `127.0.0.1:7390` |
| `prefix` | the addresses sent to Node: `/react/`, or `/` for the whole site |
| `timeout` | how long Velocity waits for the answer's head before it serves the request itself |

## What goes to Node

`GET` and `HEAD` below the prefix, not a static file, not `X-Exp-SSR: off`, with `X-Forwarded-*` headers and an
`X-Request-Id`.

## When Velocity serves the request itself

The request is replayed through Velocity's normal path, on the same connection, when:

- the connection is refused or takes longer than 2 seconds;
- no answer head arrives within `timeout`;
- the answer is a 5xx, carries `X-Exp-SSR: pass` or `X-Accel-Redirect`, or the connection closes before the head.

## Starting the service

The module routes; the service itself runs as a systemd service (the unit template of
[Run with systemd and nginx](run-with-systemd-and-nginx.md)) or under vcc.

## Related pages

- [Velocity is part of Exponential 6.0.15](../velocity-is-part-of-exponential-6-0-15.md)
- [Running the SSR service](running-the-ssr-service.md)
