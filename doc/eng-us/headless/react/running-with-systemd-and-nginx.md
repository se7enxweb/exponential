# Running the SSR service with systemd and nginx

> Exponential React · developer and operations guide · [All pages](README.md)

For a server without vcc and without Velocity in front, the extension ships a systemd unit template and an nginx
snippet. The unit runs the service as the site's own user on 127.0.0.1 and restarts it when it stops; nginx sends the
React pages to it and keeps PHP as the fallback for everything else.

## Installing the unit

```bash
cp extension/sevenx_themes_react/ssr/systemd/exp-react-ssr@.service /etc/systemd/system/
mkdir -p /etc/exp-react-ssr /var/log/exp-react-ssr
cp extension/sevenx_themes_react/ssr/systemd/example.env /etc/exp-react-ssr/<site user>.env   # then edit it
chown <site user> /var/log/exp-react-ssr
systemctl daemon-reload
systemctl enable --now exp-react-ssr@<site user>
curl -s http://127.0.0.1:7390/_ssr/health
```

The instance name is the site's system user: `exp-react-ssr@example.service` runs as the user `example`, with the
settings of `/etc/exp-react-ssr/example.env`.

## The environment file

```ini
EXP_SSR_NODE=/usr/bin/node
EXP_SSR_ENTRY=/var/www/example/extension/sevenx_themes_react/ssr/dist/server.js
EXP_SSR_LISTEN=127.0.0.1:7390
EXP_SSR_SITE_URL=https://www.example.com
EXP_SSR_SITEACCESS=react
EXP_SSR_PATH_PREFIX=/react
EXP_SSR_LOG=/var/log/exp-react-ssr/example.log
#EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
#EXP_SSR_WEBHOOK_SECRET=
#EXP_SSR_API_KEY=
```

`EXP_SSR_NODE` (default `node`) and `EXP_SSR_ENTRY` are read by the unit's `ExecStart`; every other variable by the
service. The file holds secrets (webhook secret, public read key): keep it readable by root only, as systemd reads it
before it switches to the site's user.

## What the unit protects

`Restart=always` with `RestartSec=2`, and `NoNewPrivileges`, `PrivateTmp`, `ProtectSystem=strict`,
`ProtectHome=read-only`, `ProtectKernelTunables`, `ProtectKernelModules`, `ProtectControlGroups`,
`RestrictAddressFamilies=AF_INET AF_INET6 AF_UNIX`, `RestrictNamespaces`, `LockPersonality` and `MemoryMax=512M`.
`ReadWritePaths=-/var/log/exp-react-ssr` makes the log folder writable. The page cache is written to
`EXP_SSR_CACHE_DIR` (default the installation's `var/react-ssr-cache`); with `ProtectSystem=strict` add that folder
too:

```bash
systemctl edit exp-react-ssr@<site user>
# [Service]
# ReadWritePaths=/var/www/example/var/react-ssr-cache
```

## The nginx location

```nginx
location ^~ /react/ {
    if ($request_method !~ ^(GET|HEAD)$) { return 418; }   # straight to PHP
    if ($http_x_exp_ssr = "off") { return 418; }
    proxy_pass http://127.0.0.1:7390;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_connect_timeout 1s;
    proxy_read_timeout 5s;
    proxy_intercept_errors on;
    error_page 418 500 501 502 503 504 = @php;
}
location @php { ... the site's normal PHP handling ... }
```

A declined page answers 501 with `X-Exp-SSR: pass`, so `error_page` turns it into the PHP page. When the service is
down, nginx gets a refused connection (502) and serves PHP. Never route `/_ssr/purge` from the front; it is meant for
the host only.

## Apache sites

The shipped routes are nginx (this page, and vcc on Plesk) and Velocity's node module. A site served by Apache keeps
Apache for PHP and puts nginx or Velocity in front for the React prefix.

## Deploying a new build

```bash
systemctl restart exp-react-ssr@<site user>
journalctl -u exp-react-ssr@<site user> -n 20 --no-pager
```

## See also

- [Running the SSR service with vcc](running-with-vcc.md)
- [Running the SSR service behind Velocity](running-with-velocity.md)
- [Reference: environment variables](reference-environment.md)
- [Security model](security-model.md)
- [Building the SSR service](building-the-ssr-service.md)
