---
title: Setting up Varnish for Exponential, step by step
audience: admin, hosting
summary: Install Varnish 7 and the xkey vmod, put the shipped share/varnish/default.vcl in place, move the web server behind it, switch on the kernel's HTTP cache with TagHeader=xkey, configure exp_proxy_purge (shipped and activated, switched off until configured), and see the first hit and the first purge - each step with its check.
keywords: install Varnish, Varnish 7, varnish-modules, xkey, default.vcl, share/varnish, varnishd -C, varnishreload, systemctl edit varnish, -a, -s malloc, backend port 8080, httpcache.ini, Enabled, TagHeader, exp_proxy_purge, ActiveExtensions, Drivers[], Servers[], purge.token, step by step, setup
type: guide
---
# Setting up Varnish, step by step

[Varnish guide](README.md) · Previous: [TagHeader and xkey](tag-header-and-xkey.md) · Next: [The VCL explained](the-vcl-explained.md)

The steps below take a site served by Apache or nginx with PHP-FPM (or by Velocity) on one machine and put Varnish in
front of it. Each step ends with a check; do not go on while a check fails. Commands that change the server need root.

## Contents

1. [Install Varnish 7 and the xkey vmod](#1-install-varnish-7-and-the-xkey-vmod)
2. [Move the web server to a backend port](#2-move-the-web-server-to-a-backend-port)
3. [Install the reference VCL](#3-install-the-reference-vcl)
4. [Start Varnish on the public port](#4-start-varnish-on-the-public-port)
5. [Trust Varnish in Exponential](#5-trust-varnish-in-exponential)
6. [Switch on the HTTP cache and its tags](#6-switch-on-the-http-cache-and-its-tags)
7. [Configure exp_proxy_purge](#7-configure-exp_proxy_purge)
8. [See a hit and a purge](#8-see-a-hit-and-a-purge)
9. [Afterwards](#9-afterwards)

## 1. Install Varnish 7 and the xkey vmod

Use Varnish 7.x (the reference VCL was compiled with 7.7.3) and the **varnish-modules** build that matches it exactly;
a vmod built for another Varnish version does not load.

- Debian and Ubuntu: the distribution's `varnish` and `varnish-modules` packages, or the Varnish project's package
  repository with varnish-modules built from source for the same version.
- RHEL, AlmaLinux, Rocky: the Varnish project's package repository, and varnish-modules built from source
  (`./bootstrap && ./configure && make && make install` against the installed `varnish-devel`).
- A container: the official `varnish:7.x` image ships varnish-modules, xkey included.

Check:

```bash
varnishd -V                     # varnishd (varnish-7.x ...)
ls "$(pkg-config --variable=vmoddir varnishapi 2>/dev/null || echo /usr/lib64/varnish/vmods)" | grep xkey
# libvmod_xkey.so
```

## 2. Move the web server to a backend port

Varnish takes the public HTTP port; the web server moves to a port on loopback. The reference VCL expects
`127.0.0.1:8080`.

- Apache: `Listen 127.0.0.1:8080` and `<VirtualHost 127.0.0.1:8080>` for the site.
- nginx: `listen 127.0.0.1:8080;` in the site's `server` block.
- Velocity: its HTTP listener on `127.0.0.1:8080` ([Velocity and Varnish](velocity-and-varnish.md)).

HTTPS stays where it is today (the TLS terminator in front of Varnish: nginx, HAProxy, hitch or a load balancer), and
it now forwards to Varnish instead of to the site ([TLS termination and forwarded headers](tls-termination-and-forwarded-headers.md)).

Check: `curl -sI -H 'Host: www.example.com' http://127.0.0.1:8080/ | head -1` answers `HTTP/1.1 200 OK`.

## 3. Install the reference VCL

```bash
install -m 0644 share/varnish/default.vcl /etc/varnish/default.vcl
install -m 0640 -o root -g varnish /dev/null /etc/varnish/purge.token
openssl rand -hex 24 > /etc/varnish/purge.token     # the purge token (optional, recommended)
```

Edit `/etc/varnish/default.vcl` (from the installation root, the file is `share/varnish/default.vcl`):

| What | Where | Change to |
|---|---|---|
| backend address | `backend exponential { .host .port }` | the web server of step 2 |
| probe Host header | `.probe = { .request = ... "Host: www.example.com" }` | your site's host; a site whose `/` redirects needs the target |
| purge sources | `acl purgers` | every web server and cron host that runs Exponential |
| debug viewers | `acl debuggers` | your office or VPN address, or loopback only |
| admin host | `if (req.http.Host ~ "^(admin|edit)\.")` | the host of your administration siteaccess |
| session cookie | `PHPSESSID` in the cookie rule | the `session.name` of your PHP, if it is not PHPSESSID |

Check: `varnishd -C -f /etc/varnish/default.vcl > /dev/null && echo PASS` prints `PASS`. An error names the line.

## 4. Start Varnish on the public port

```bash
systemctl edit varnish
```

```ini
[Service]
ExecStart=
ExecStart=/usr/sbin/varnishd -F -a :80 -a 127.0.0.1:6081 -f /etc/varnish/default.vcl -s malloc,1G -p feature=+http2
```

`-a :80` is where the TLS terminator (or plain HTTP visitors) connects; `127.0.0.1:6081` is the address
`exp_proxy_purge` sends its purges to. Size `-s malloc` to the anonymous pages and static files you want in memory.

```bash
systemctl daemon-reload && systemctl restart varnish
```

Check: `curl -sI -H 'Host: www.example.com' http://127.0.0.1/ | head -1` answers `200`, and
`varnishadm backend.list` shows the backend `Healthy`.

Later VCL changes are loaded without a restart: `varnishreload` (it compiles, loads and switches to the new VCL; on a
compile error the running one stays).

## 5. Trust Varnish in Exponential

Varnish appends the visitor's address to `X-Forwarded-For`. On the same machine it connects from `127.0.0.1`, which the
kernel trusts by default. Under PHP-FPM, tell the kernel which header holds the visitor's address:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

Varnish on another machine must be listed in `TrustedProxies[]`
([TLS termination and forwarded headers](tls-termination-and-forwarded-headers.md)).

## 6. Switch on the HTTP cache and its tags

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
TagHeader=xkey
CachedSiteAccesses[]
CachedSiteAccesses[]=site
```

Use the name of your public siteaccess. Under Apache or PHP-FPM include the early exit in `config.php` and keep sessions
where every server can read them ([The role-aware HTTP cache, "Switching it on"](../../bc/6.0/httpcache.md#switching-it-on)).
Then:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
```

Check: `curl -sI -H 'Host: www.example.com' http://127.0.0.1:8080/` (the backend directly) shows `xkey:` and
`Cache-Control: public, max-age=300` on the second request.

## 7. Configure exp_proxy_purge

`exp_proxy_purge` ships with Exponential: the root `composer.json` requires `se7enxweb/exp_proxy_purge`, and a new
installation (setup wizard, kickstarter or any site package) has it in `ActiveExtensions[]`. It is installed and
active, but it does nothing yet: its own default is `Enabled=disabled` with no `Drivers[]`, so no purge leaves the
site, nothing is collected and nothing is queued until you configure a driver. Why switched off and not switched on
without a driver: switched on, it would collect every change and queue the large ones in `var/exp_proxy_purge/` with
nowhere to send them.

An installation made before the extension was part of the defaults gets the package with its next `composer update`
(or `xne upgrade`); activate it there yourself:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=exp_proxy_purge
```

Then name your Varnish server and switch it on:

```ini
# settings/override/exp_proxy_purge.ini.append.php
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=varnish
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://127.0.0.1:6081
TagMode=xkey
AuthHeaderName=X-Purge-Token
AuthHeaderValueFile=/etc/exponential/varnish-purge.token
```

`AuthHeaderValueFile` is a copy of `/etc/varnish/purge.token`, mode 0600, readable by the user PHP runs as. Then:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-all --allow-root-user
./console ext:exp_proxy_purge:test --dry-run
./console ext:exp_proxy_purge:test
```

Check: the test lists no problem for the driver `varnish`, and its probe request succeeds.

Add the cron part (`php runcronjobs.php exp_proxy_purge`) to a timer that runs every minute: it sends large batches
and retries failed sends ([exp_proxy_purge settings](exp-proxy-purge-settings.md)).

## 8. See a hit and a purge

From an address in the `debuggers` ACL:

```bash
curl -sI -H 'Host: www.example.com' http://127.0.0.1/news | grep -i -E 'x-cache|age|xkey'
curl -sI -H 'Host: www.example.com' http://127.0.0.1/news | grep -i -E 'x-cache|age'
# X-Cache: HIT   Age: 3
```

Publish the article in the administration, then request it again: `X-Cache: MISS` and the new text. The purge shows in
the log:

```bash
varnishlog -g request -q 'ReqMethod eq "PURGE"' -i ReqMethod,ReqHeader,RespReason
```

More checks: [Testing with curl, varnishlog and varnishstat](testing-with-curl-varnishlog-varnishstat.md).

## 9. Afterwards

- Read [Security](security.md) and narrow both ACLs.
- Make sure nobody reaches port 8080 or 6081 from outside (firewall).
- Decide on [grace](grace-and-stale-content.md) and on [ContentChangePurges](httpcache-ini-settings.md#contentchangepurges).
- Watch the hit rate for a day: `varnishstat -1 -f MAIN.cache_hit -f MAIN.cache_miss -f MAIN.cache_hitpass`.

## Related pages

- [The VCL explained](the-vcl-explained.md)
- [Troubleshooting](troubleshooting.md)
- [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
