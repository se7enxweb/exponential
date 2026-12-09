# Running the SSR service with vcc

> Exponential React · developer and operations guide · [All pages](README.md)

On a Plesk server managed by **vcc**, one command runs the SSR service of a site and routes a URL prefix to it
through Plesk's nginx, with the site's normal PHP answering whenever Node cannot or will not. vcc writes the systemd
unit, picks a free port and a suitable Node.js, waits for the service to be healthy, and keeps it healthy afterwards.

## Enabling it

```sh
vcc node enable www.example.com --prefix=/react/ --siteaccess=react \
    --entry=/var/www/vhosts/example.com/doc/www.example.com/extension/sevenx_themes_react/ssr/dist/server.js
vcc node status              # every service: port, health, Node version, routed or not, where PHP answers
vcc node restart <site>      # restarted and waited for until GET /_ssr/health answers 200
vcc node disable <site>      # route removed (file back byte for byte), unit stopped
```

Options of `enable`:

| Option | Meaning |
|---|---|
| `--prefix` | the URL prefix routed to Node (`/react/`), or `/` for the whole site; kept from the last enable when left out |
| `--entry` | the built `ssr/dist/server.js`; kept from the last enable |
| `--port=N` | the port, else the one it has, else the first free one of 7390-7479 |
| `--siteaccess=NAME` | becomes `EXP_SSR_SITEACCESS` |
| `--node=<binary>` | a Node.js of your choice; else Plesk's builds, 24 first, then 22, at least 22 |
| `--timeout=S` | how long nginx waits for Node's answer (default `node_timeout`, 5 s) |
| `--env=EXP_SSR_NAME=value,...` | the service's own settings, e.g. `EXP_SSR_API_TIMEOUT_MS=15000`, `EXP_SSR_WEBHOOK_SECRET=...` |
| `--dry-run`, `--json` | on every subcommand |

`enable` waits up to 20 s for `GET /_ssr/health` to answer 200; when it does not, everything goes back as it was and no
route is written.

## The service vcc writes

`vcc-node@<site>.service`, with a drop-in that sets the site's system user and group (never root), the working
directory and `<node> <entry>`, with `EXP_SSR_LISTEN=127.0.0.1:<port>`, `EXP_SSR_SITE_URL=https://<site>`,
`EXP_SSR_SITEACCESS`, `EXP_SSR_PATH_PREFIX` and `NODE_ENV=production`. Logs go to the journal:

```bash
journalctl -u vcc-node@www.example.com -n 50 --no-pager
```

## The route

vcc puts a block `# BEGIN node-ssr` ... `# END node-ssr` into the site's `vhost_nginx.conf`:

- `location ^~ /react/`: GET and HEAD go to `http://127.0.0.1:<port>` with `Host`, `X-Real-IP`, `X-Forwarded-For`,
  `X-Forwarded-Proto`, `X-Forwarded-Host`, `X-Request-Id` and the visitor's own headers. Node's answers are never kept
  by a front cache (`proxy_cache off`).
- PHP answers the same request (`@exp_ssr_php`, marked `X-Exp-Render: php-fallback`) when the method is not GET or
  HEAD, the request has `X-Exp-SSR: off`, Node refuses or does not connect within 2 s or answer within the timeout,
  Node answers 5xx, or Node declines with `X-Accel-Redirect: @exp_ssr_php`.
- Static files that exist are sent by nginx; only `<prefix>_ssr/` (the browser bundle) goes to Node.

With `--prefix=/` every page path goes to Node except Plesk's paths, the installation's code and file folders, any path
whose first or second segment is `api` or `graphql`, dot files, PHP scripts and static files. The public React demo,
react.demo.exponential.earth, runs that way.

## Health and healing

`vcc check` (every 30 s) asks each service `GET /_ssr/health`; with `--heal` a service that does not answer 200 is
restarted, and a route block that differs from what it should be is written again. Visitors never wait for it: while
Node is down nginx hands each request to PHP at once.

## Settings of the service

Put the service's own settings through `--env=` (kept from the last enable): the webhook secret, the Valkey address
for the API answer cache, a public read key, longer timeouts. vcc never lets `--env` override what it sets itself
(listen address, site URL, siteaccess, prefix).

```sh
vcc node enable www.example.com --env=EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0,EXP_SSR_WEBHOOK_SECRET=<secret>
```

## See also

- [Running the SSR service behind Velocity](running-with-velocity.md)
- [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md)
- [The decline contract and the PHP fallback](decline-and-fallback.md)
- [Health and monitoring](health-and-monitoring.md)
- [Reference: environment variables](reference-environment.md)
