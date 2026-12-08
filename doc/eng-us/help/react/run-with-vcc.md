---
title: Run the SSR service with vcc
audience: admin, hosting
category: hosting
order: 61
summary: Run and look after the SSR service with vcc on a Plesk server - vcc node enable with prefix, siteaccess, port and entry, what vcc writes, routing through Plesk's nginx with the PHP fallback, restarts and self-healing.
keywords: vcc, vcc node enable, vcc node restart, vcc check, Plesk, nginx, node engine, --prefix, --siteaccess, --port, --entry, self-healing, health check, systemd unit
type: help
---
# Run the SSR service with vcc

On a server managed by vcc (Plesk with Velocity), one command sets up the service for a site:

```bash
vcc node enable www.example.com --prefix=/react/ --siteaccess=react --port=7390 \
    --entry=/var/www/vhosts/<account>/doc/www.example.com/extension/sevenx_themes_react/ssr/dist/server.js
```

| Option | Meaning |
|---|---|
| `--prefix` | the addresses sent to Node: `/react/` for a test siteaccess, `/` when React serves the whole site |
| `--siteaccess` | the siteaccess the service renders (`EXP_SSR_SITEACCESS`) |
| `--port` | the loopback port (7390 by default; a second site on the same server takes another, such as 7391) |
| `--entry` | the built `server.js` |

## What vcc does

- Writes and starts a systemd unit for the service, running as the site's own user.
- Routes the prefix through Plesk's nginx to Node, with the PHP fallback for declined pages, timeouts and errors.
- Checks the service's health regularly and restarts it when it does not answer.

## Everyday commands

```bash
vcc node restart www.example.com     # after a new build or extension release
vcc check                            # health of the site's engines, the node service included
```

## The fallback

Stop the service and the site keeps answering, from PHP media. vcc starts it again by itself within seconds.

## Related pages

- [Running the SSR service](running-the-ssr-service.md)
- [The PHP fallback](the-php-fallback.md)
