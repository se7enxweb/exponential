---
title: nginx microcache as an alternative to Varnish
audience: admin, hosting
summary: When a short-lived nginx proxy cache (a microcache) is enough instead of Varnish - the nginx configuration with the session and is_logged_in bypass, proxy_cache_use_stale and background updates, purging with exp_proxy_purge's nginx driver (Mode=purge, refresh or command), and what it cannot do compared to Varnish with xkey.
keywords: nginx, microcache, proxy_cache, proxy_cache_path, proxy_cache_key, proxy_cache_bypass, proxy_no_cache, proxy_cache_use_stale, proxy_cache_background_update, proxy_cache_lock, fastcgi_cache, ngx_cache_purge, proxy_cache_purge, exp_proxy_purge, Driver_nginx, Mode=purge, Mode=refresh, Mode=command, RefreshHeader, X-Exp-Refresh, PurgeLocation, is_logged_in, eZSESSID
type: guide
---
# nginx microcache instead of Varnish

[Varnish guide](README.md) · Previous: [Velocity and Varnish](velocity-and-varnish.md) · Next: [Cloudflare in front of Varnish](cloudflare-in-front-of-varnish.md)

A microcache keeps pages for seconds to a few minutes in the nginx that already terminates TLS. It needs no other
service and absorbs bursts well. It keys by URL only, so it cannot purge by tag.

## Contents

1. [When it is enough](#when-it-is-enough)
2. [The configuration](#the-configuration)
3. [Purging it](#purging-it)
4. [Limits](#limits)

## When it is enough

- One server, nginx in front of PHP-FPM or Velocity, and anonymous traffic peaks (a newsletter, a crawler).
- Lifetimes of 30 to 120 seconds are acceptable, or purges by URL are.
- No shared cache across several machines is needed.

Choose Varnish when you need tag purges, long lifetimes with exact purges, grace for outages, or one cache for several
web servers.

## The configuration

```nginx
proxy_cache_path /var/cache/nginx/microcache levels=1:2 keys_zone=microcache:50m max_size=1g inactive=10m use_temp_path=off;

map $http_cookie $exp_personal {
    default 0;
    "~*(^|;\s*)(eZSESSID[^=]*|PHPSESSID|is_logged_in)=[^;]" 1;
}
map $request_method $exp_not_get { default 1; GET 0; HEAD 0; }
map $request_uri $exp_module_view {
    default 0;
    "~^(/[a-z0-9_-]+)?/(user|shop|content/(edit|action|versionview|download)|notification|ezjscore/call)(/|\?|$)" 1;
}

server {
    listen 443 ssl;
    http2 on;
    server_name www.example.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;

        proxy_cache microcache;
        proxy_cache_key "$scheme://$host$request_uri";
        proxy_cache_bypass $exp_personal $exp_not_get $exp_module_view;
        proxy_no_cache     $exp_personal $exp_not_get $exp_module_view;
        proxy_cache_valid 200 60s;
        proxy_cache_use_stale updating error timeout http_500 http_502 http_503 http_504;
        proxy_cache_background_update on;
        proxy_cache_lock on;
        proxy_hide_header xkey;
        proxy_hide_header X-Exp-Cache;
        add_header X-Micro-Cache $upstream_cache_status always;
    }
}
```

- nginx honours the backend's `Cache-Control`: `private`, `no-store` and `no-cache` are not stored, and answers with
  `Set-Cookie` are not stored either. `proxy_cache_valid` only applies when the backend sends no lifetime.
- `proxy_cache_use_stale updating` with `proxy_cache_background_update on` is nginx's grace: an expired copy is served
  while one request refreshes it.
- With PHP-FPM directly (no proxy), the same works with `fastcgi_cache`, `fastcgi_cache_key`, `fastcgi_cache_bypass`
  and `fastcgi_no_cache`.

## Purging it

`exp_proxy_purge`'s nginx driver purges the changed URLs (tags are ignored):

| `Mode` | Needs | Setting |
|---|---|---|
| `purge` | the `ngx_cache_purge` module, a purge location allowed for the purging host only | `PurgeMethod=GET`, `PurgeLocation=/purge` |
| `refresh` | stock nginx: `proxy_cache_bypass` on a header from a trusted address | `RefreshHeader=X-Exp-Refresh` |
| `command` | a local tool that removes cache files (run by the cron part, never in a web request) | `Command=...`, `AllCommand=...` |

For `refresh`, add to the `http` block, and `$exp_refresh` to `proxy_cache_bypass` in the `location`:

```nginx
geo $exp_refresh_allowed { default 0; 127.0.0.1 1; }
map "$exp_refresh_allowed:$http_x_exp_refresh" $exp_refresh { default 0; "1:1" 1; }

```

```ini
[Driver_nginx]
Type=nginx
Mode=refresh
Servers[]
Servers[]=http://127.0.0.1
RefreshHeader=X-Exp-Refresh
```

The key in a `proxy_cache_purge` location must be the same expression as `proxy_cache_key`, or nothing matches.

## Limits

- No tags: a change that shows on many pages (a menu, a listing) purges only the URLs of the changed nodes; the rest
  waits for the lifetime. Keep lifetimes short.
- One copy per key: a key with more than the URL (a device class) needs a purge per variant.
- Each server has its own cache.

## Related pages

- [nginx with PHP-FPM (hosting)](../../help/hosting/servers/nginx-with-php-fpm.md)
- [exp_proxy_purge settings](exp-proxy-purge-settings.md)
- [Page caching with LiteSpeed](../litespeed-page-cache.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
