---
title: The Node.js service is down
audience: admin, hosting
category: support
order: 94
summary: Every page of the React site says php-fallback - the site still works on PHP; check the service, its routing, Node.js, the build and the API, and bring React back.
keywords: service down, Node down, php-fallback everywhere, connection refused, 502, vcc node restart, systemctl, health, ssr/dist missing, Node.js version, port in use, EXP_SSR_SITE_URL, GraphQL off
type: help
---
# The Node.js service is down

**Symptom:** every page answers `X-Exp-Render: php-fallback`. Visitors still get the whole site, from PHP: there is
no hurry, but React should come back.

## Checks, in order

1. **Is it running?**

   ```bash
   curl -s http://127.0.0.1:7390/_ssr/health
   systemctl status exp-react-ssr@<site user>        # systemd
   vcc check                                         # vcc
   ```

2. **Did it fail to start?** Read its output: `journalctl -u exp-react-ssr@<site user> -n 50` (or the vcc unit).
   Common causes:
   - `ssr/dist/server.js` is missing (a Composer update without the upgrade step): run
     `./console exp:upgrade --apply` (or xne), or build with `npm run deps && npm run build`.
   - Node.js older than 22: `node --version`.
   - `EXP_SSR_SITE_URL` not set.
   - The port is taken by another service: change `EXP_SSR_LISTEN`.
3. **Is it routed?** The service answers but pages still fall back: check that the front sends the prefix to it (the
   vcc node route, the Velocity node option, or the nginx `location`).
4. **Does it render?** `curl -sI http://127.0.0.1:7390/react/` answers `X-Exp-SSR-Reason: error`: the API is off for the
   siteaccess or refuses the service ([the GraphQL API](graphql-api-for-the-siteaccess.md)).

## Bring it back

```bash
vcc node restart <site>                       # vcc
systemctl restart exp-react-ssr@<site user>   # systemd
```

The page cache is restored from disk at start, so React pages are back at once.

## Related pages

- [The PHP fallback](the-php-fallback.md)
- [Running the SSR service](running-the-ssr-service.md)
