---
title: Run the SSR service with systemd and nginx
audience: admin, hosting
category: hosting
order: 63
summary: Run the SSR service on any Linux server with the shipped systemd unit template exp-react-ssr@.service and an environment file, and route the prefix with nginx, PHP as the fallback - the commands and the nginx block.
keywords: systemd, exp-react-ssr@.service, unit template, /etc/exp-react-ssr, example.env, EXP_SSR_NODE, EXP_SSR_ENTRY, nginx, location, proxy_pass, error_page, @php, proxy_intercept_errors, MemoryMax
type: help
---
# Run the SSR service with systemd and nginx

## The service

```bash
cp extension/sevenx_themes_react/ssr/systemd/exp-react-ssr@.service /etc/systemd/system/
mkdir -p /etc/exp-react-ssr /var/log/exp-react-ssr
cp extension/sevenx_themes_react/ssr/systemd/example.env /etc/exp-react-ssr/<site user>.env   # then edit it
chown <site user> /var/log/exp-react-ssr
systemctl daemon-reload
systemctl enable --now exp-react-ssr@<site user>
curl -s http://127.0.0.1:7390/_ssr/health
```

The instance name is the site's system user: the unit runs the service as that user. In the environment file set at
least `EXP_SSR_SITE_URL`, and `EXP_SSR_SITEACCESS` and `EXP_SSR_PATH_PREFIX` for your siteaccess
([SSR service settings](ssr-service-settings.md)). `EXP_SSR_NODE` names the Node.js binary, `EXP_SSR_ENTRY` the built
`server.js`. The unit limits the service's memory (`MemoryMax=512M`).

## nginx in front

Send the prefix's `GET` and `HEAD` requests to Node and keep PHP as the fallback:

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

When the service is down, nginx gets a refused connection (502) and serves PHP: the site never shows an error
because of Node.

## Everyday commands

```bash
systemctl restart exp-react-ssr@<site user>    # after a new build
journalctl -u exp-react-ssr@<site user> -n 50
```

## Related pages

- [Running the SSR service](running-the-ssr-service.md)
- [The PHP fallback](the-php-fallback.md)
