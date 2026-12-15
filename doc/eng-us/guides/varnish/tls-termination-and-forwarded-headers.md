---
title: TLS termination and forwarded headers with Varnish
audience: admin, hosting
summary: Varnish speaks no HTTPS itself - put nginx, HAProxy, hitch or a load balancer in front, set X-Forwarded-Proto there, let Varnish append X-Forwarded-For, trust the proxies in site.ini [HTTPHeaderSettings] TrustedProxies[] (or Q.webserver.proxy.trusted for Velocity), and check that a visitor cannot fake the scheme.
keywords: TLS, HTTPS, TLS termination, hitch, HAProxy, nginx, load balancer, PROXY protocol, X-Forwarded-Proto, X-Forwarded-For, X-Forwarded-Host, TrustedProxies, ClientIpByCustomHTTPHeader, Q.webserver.proxy.trusted, redirect loop, http2, port 443
type: guide
---
# TLS termination and forwarded headers

[Varnish guide](README.md) · Previous: [Grace and stale content](grace-and-stale-content.md) · Next: [Testing](testing-with-curl-varnishlog-varnishstat.md)

Varnish Cache does not speak HTTPS. The usual shape:

```
visitor --HTTPS--> TLS terminator :443 --HTTP--> Varnish :80 --HTTP--> web server 127.0.0.1:8080
```

## Contents

1. [The TLS terminator](#the-tls-terminator)
2. [What Varnish adds](#what-varnish-adds)
3. [Trusting the chain](#trusting-the-chain)
4. [Checks](#checks)

## The TLS terminator

It must **set** `X-Forwarded-Proto` (never pass on a visitor's own) and send the original `Host`. nginx:

```nginx
server {
    listen 443 ssl;
    http2 on;
    server_name www.example.com;
    # ssl_certificate ...
    location / {
        proxy_pass http://127.0.0.1:80;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto https;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_http_version 1.1;
        proxy_set_header Connection "";
    }
}
```

HAProxy: `http-request set-header X-Forwarded-Proto https` in the HTTPS frontend; hitch: `write-proxy-v2 = on` with
Varnish listening `-a :8443,PROXY`, in which case set `X-Forwarded-Proto` in VCL from the PROXY port
(`if (std.port(server.ip) == 8443) { set req.http.X-Forwarded-Proto = "https"; }`).

Plain HTTP requests to Varnish's `:80` carry no `X-Forwarded-Proto`; the reference VCL sets `http` for them. A visitor
who reaches `:80` directly and sends `X-Forwarded-Proto: https` would be believed: redirect all HTTP to HTTPS at the
terminator and do not expose Varnish's port to the internet, or remove the header in `vcl_recv` for requests that did
not come from the terminator.

## What Varnish adds

Varnish appends the client address to `X-Forwarded-For` by itself. It keeps `Host` and `X-Forwarded-Proto` as they
arrive. The reference VCL makes the scheme part of the cache key (`vcl_hash`).

## Trusting the chain

The kernel believes forwarded headers only from trusted peers. The peer of the web server is Varnish:

| Web server behind Varnish | List | Default |
|---|---|---|
| Apache or nginx with PHP-FPM | `site.ini [HTTPHeaderSettings] TrustedProxies[]` | `127.0.0.1`, `::1` |
| Velocity | `Q.webserver.proxy.trusted` | `127.0.0.1`, `::1` |

Varnish on another machine:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
TrustedProxies[]=10.0.0.21
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

The kernel reads `X-Forwarded-For` from the right, skipping trusted addresses, so the visitor's address is found even
with the terminator and Varnish in the chain, as long as both are trusted. Details:
[Forwarded headers are trusted only from configured proxies](../../bc/6.0/trusted-proxies.md).

## Checks

```bash
# through the chain: absolute links and redirects use https
curl -s https://www.example.com/ | grep -o 'https://www.example.com[^"]*' | head -3
# directly at the backend, a forged header must change nothing
curl -s -o /dev/null -w '%{redirect_url}\n' -H 'X-Forwarded-Proto: https' -H 'Host: www.example.com' \
  http://127.0.0.1:8080/user/logout
```

| Symptom | Cause |
|---|---|
| redirect loop after switching to HTTPS | the terminator sends no `X-Forwarded-Proto`, or Varnish is not trusted |
| every visitor has the address `127.0.0.1` | `ClientIpByCustomHTTPHeader` not set under PHP-FPM |
| `http://` links in pages served over HTTPS | as the first row; then purge, the wrong copies are cached |

## Related pages

- [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md)
- [Security](security.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
