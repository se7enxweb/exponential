---
title: The PROXY protocol and the visitor's address behind HAProxy
audience: admin, hosting, developer
summary: How the visitor's real address and the https scheme travel from HAProxy to Exponential - the PROXY protocol v2 to nginx (real_ip_header proxy_protocol) and Apache (RemoteIPProxyProtocol), X-Forwarded-For and X-Forwarded-Proto in HTTP mode, the kernel's TrustedProxies[] and ClientIpByCustomHTTPHeader, Velocity's own trusted proxy list, Cloudflare's CF-Connecting-IP behind HAProxy, Exponential Platform's TRUSTED_PROXIES, and how to prove it.
keywords: PROXY protocol, send-proxy-v2, send-proxy, proxy_protocol, set_real_ip_from, real_ip_header, realip, mod_remoteip, RemoteIPProxyProtocol, RemoteIPHeader, RemoteIPInternalProxy, X-Forwarded-For, X-Forwarded-Proto, option forwardfor, TrustedProxies, ClientIpByCustomHTTPHeader, Q.webserver.proxy.trusted, velocity.ini, CF-Connecting-IP, Cloudflare ranges, TRUSTED_PROXIES, framework.trusted_proxies, REMOTE_ADDR, request shield, audit log
type: guide
---
# The PROXY protocol and the visitor's address

[HAProxy guide](README.md) · Previous: [TLS passthrough or termination](tls-passthrough-or-termination.md) · Next: [Health checks](health-checks.md)

## Contents

1. [Why it matters](#why-it-matters)
2. [Two ways to carry the address](#two-ways-to-carry-the-address)
3. [The PROXY protocol to nginx](#the-proxy-protocol-to-nginx)
4. [The PROXY protocol to Apache](#the-proxy-protocol-to-apache)
5. [X-Forwarded-For in HTTP mode](#x-forwarded-for-in-http-mode)
6. [The kernel's trusted proxies](#the-kernels-trusted-proxies)
7. [Velocity behind HAProxy](#velocity-behind-haproxy)
8. [Behind Cloudflare](#behind-cloudflare)
9. [Exponential Platform](#exponential-platform)
10. [Proving it](#proving-it)

## Why it matters

Behind a load balancer every connection to a web node comes from the load balancer. Unless the visitor's address is
carried through and believed, Exponential sees one visitor for everybody, which breaks:

- the request shield's per-client rules and limits, and the web server's connection limits;
- the sign-in lockout and `[UserSettings] TrustedIPList`, `DebugByIP`, request rules by network;
- the audit log, the consent log of the e-mail preferences and the access logs;
- `https` detection when TLS ends on the load balancer: links, redirects and `Secure` cookies.

The rule on every layer is the same: **believe the address or the scheme only from the proxy in front of you**, never
from whoever connects.

## Two ways to carry the address

| | PROXY protocol (`send-proxy-v2`) | `X-Forwarded-For` header |
|---|---|---|
| HAProxy mode | TCP or HTTP | HTTP only |
| What it carries | source and destination address and port, before the first byte of TLS or HTTP | the client address, appended to a header |
| Who reads it | the web server (nginx, Apache 2.4.31+, HAProxy itself); Velocity does not accept it on its own listener | the web server's real-IP module, or the kernel (`ClientIpByCustomHTTPHeader`) |
| A mismatch | a port that expects it refuses requests without it, and the other way round (see [Troubleshooting](troubleshooting-and-checklist.md#proxy-protocol-mismatch)) | silently wrong addresses |

Use the PROXY protocol with TLS passthrough (it is the only way there). With TLS termination either works; the
header is simpler when the node runs Velocity directly.

## The PROXY protocol to nginx

HAProxy:

```haproxy
backend be_example_https
    mode tcp
    server node1 10.0.0.11:9444 send-proxy-v2 check check-send-proxy check-ssl verify none
```

nginx on the node, a port that expects PROXY and believes it only from the load balancer:

```nginx
http {
    set_real_ip_from 10.0.0.5;        # the load balancer, private address
    set_real_ip_from 203.0.113.10;    # and its public address, if it connects from there
    real_ip_header   proxy_protocol;

    server {
        listen 10.0.0.11:9444 ssl proxy_protocol;
        http2 on;
        server_name www.example.com example.com;
        # ... certificate, root or proxy_pass ...
        location / {
            proxy_pass http://127.0.0.1:8088;                     # Velocity, or fastcgi_pass to PHP-FPM
            proxy_set_header Host              $host;
            proxy_set_header X-Forwarded-For   $remote_addr;      # the visitor, after realip
            proxy_set_header X-Forwarded-Proto https;
        }
    }
}
```

- `$remote_addr` is the visitor once `real_ip_header proxy_protocol` applied; `$proxy_protocol_addr` is always the
  address from the PROXY header; `$realip_remote_addr` is the peer that really connected (the load balancer).
- Refuse everybody else on that port: a firewall rule that admits only the load balancer, and in nginx a check of
  `$realip_remote_addr`. The production nodes answer `403` to any peer that is not the load balancer
  (`map $realip_remote_addr $from_lb { 10.0.0.5 1; default 0; }` and `if ($from_lb = 0) { return 403; }`).
- A `default_server` on the same port that does not know the name should close the connection
  (`ssl_reject_handshake on;` for TLS, `return 444;` for plain HTTP), so an unknown name never reaches a site.
- With PHP-FPM behind this nginx, `fastcgi_param REMOTE_ADDR $remote_addr;` (the default in `fastcgi_params`) gives
  PHP the visitor directly; the kernel then needs no forwarded header at all.

## The PROXY protocol to Apache

Apache 2.4.31 and later reads the PROXY protocol in `mod_remoteip`:

```apache
RemoteIPProxyProtocol On
RemoteIPProxyProtocolExceptions 127.0.0.1
```

`REMOTE_ADDR` is then the visitor for PHP, and the kernel needs no setting. `RemoteIPProxyProtocol On` applies to the
virtual host's whole listening address: every connection to it must start with a PROXY header. For HTTP mode
(`X-Forwarded-For`) use `RemoteIPHeader X-Forwarded-For` with `RemoteIPInternalProxy 10.0.0.5` instead.

## X-Forwarded-For in HTTP mode

```haproxy
frontend fe_https
    mode http
    option forwardfor
    http-request set-header X-Forwarded-Proto https
    http-request set-header X-Forwarded-Port 443
```

`option forwardfor` appends the connecting address to `X-Forwarded-For` (`option forwardfor except 127.0.0.0/8`
leaves out local peers). To drop whatever a visitor sent and start the list fresh, delete the header before:
`http-request del-header X-Forwarded-For` followed by `option forwardfor`; behind another proxy (Cloudflare), keep
it and trust that proxy too.

## The kernel's trusted proxies

When the web node's PHP sees the load balancer (or a local proxy) as the peer, the kernel decides from
`site.ini [HTTPHeaderSettings]` ([Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)):

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
TrustedProxies[]=10.0.0.5
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

- `X-Forwarded-Proto`, `X-Forwarded-Port`, `X-Forwarded-Host`, `X-Forwarded-Server` and the address header count only
  when `REMOTE_ADDR` is in the list. The default list is `127.0.0.1` and `::1`, so a proxy on the same machine is
  trusted out of the box and one on another machine is not.
- `X-Forwarded-For` is read **from the right**: trusted proxies are skipped and the first address that is not one is
  the visitor. Appending (`option forwardfor`, nginx `$proxy_add_x_forwarded_for`) is therefore safe.
- Entries are addresses or ranges (`10.0.0.0/24`, `2001:db8::/32`); host names are not resolved. A comment belongs on
  its own line.
- If the web server already restores the visitor (PROXY protocol, `realip`, `mod_remoteip`), `REMOTE_ADDR` is the
  visitor and `ClientIpByCustomHTTPHeader` can stay `false`. Still make sure `X-Forwarded-Proto` reaches PHP from a
  trusted peer if TLS ends before PHP.

## Velocity behind HAProxy

Velocity works out the visitor's address itself, before the kernel runs, from its own list: `velocity.ini
[ServerSettings] TrustedProxies[]` (the engine's `Q.webserver.proxy.trusted`, default `127.0.0.1` and `::1`). It then
passes the visitor to the application as `REMOTE_ADDR`, so the kernel's list does not matter for the address.

- **HAProxy in HTTP mode straight to Velocity:** list HAProxy's address in Velocity's `TrustedProxies[]`; Velocity
  believes `X-Forwarded-For` and, from engine 0.0.4.44 on, `X-Forwarded-Proto: https` from it and sets `HTTPS=on`.
  Velocity's own listener does not accept the PROXY protocol: do not use `send-proxy-v2` on a server line that points
  at Velocity's port.
- **HAProxy to nginx (PROXY protocol), nginx to Velocity on loopback:** nginx restores the visitor and passes
  `X-Forwarded-For $remote_addr` and `X-Forwarded-Proto https` on; loopback is in Velocity's default list. This is the
  production shape.
- Pass the original `Host` (`proxy_set_header Host $host`); Velocity does not use `X-Forwarded-Host` from the visitor's
  address.

## Behind Cloudflare

With Cloudflare in front of HAProxy, the PROXY address (or the connecting address in HTTP mode) is a Cloudflare edge
address. Cloudflare names the visitor in `CF-Connecting-IP`; believe it **only** when the connection comes from
Cloudflare's published ranges:

```nginx
# on the node, after real_ip_header proxy_protocol
geo $realip_from_cf {               # keep this list current from Cloudflare's published ranges
    default         0;
    173.245.48.0/20 1;
    2400:cb00::/32  1;
    # ...
}
map $realip_from_cf $client_addr {
    1       $http_cf_connecting_ip;
    default $remote_addr;
}
# then: proxy_set_header X-Forwarded-For $client_addr;  and log $client_addr
```

`geo` here reads `$remote_addr`, which is the PROXY address (the edge) after `real_ip_header proxy_protocol`. Check that
the header holds one valid address before using it; a header with extra characters must not be able to shift fields in
a map or a log format. In HTTP mode HAProxy can do the same with an ACL file of Cloudflare's ranges:

```haproxy
acl from_cf src -f /etc/haproxy/cloudflare-ranges.txt
http-request set-header X-Forwarded-For %[req.hdr(CF-Connecting-IP)] if from_cf { req.hdr(CF-Connecting-IP) -m found }
```

On the kernel side, list Cloudflare's ranges in `TrustedProxies[]` and set `ClientIpByCustomHTTPHeader=CF-Connecting-IP`
only if PHP itself sees Cloudflare as the peer; if nginx or HAProxy already restored the visitor, PHP sees the visitor
and nothing more is needed.

## Exponential Platform

Exponential Platform decides in Symfony. On the lines with the setting (Nexus branch heads, `v1.1.0.8`, `v1.2.0.1`,
`1.3.0.6` and later, and the DXP skeleton's `.env`), the framework reads `TRUSTED_PROXIES`:

```dotenv
# .env.local or the server environment
TRUSTED_PROXIES=127.0.0.1,10.0.0.5
```

```yaml
framework:
    trusted_proxies: '%env(default::TRUSTED_PROXIES)%'
    trusted_headers: ['x-forwarded-for', 'x-forwarded-proto', 'x-forwarded-port']
```

- `X-Forwarded-Host` is deliberately not trusted (it would let a client choose the host name used for siteaccess
  matching and absolute URLs). HAProxy should pass the original `Host`.
- The 1.0.0.x line (Symfony 3.4) reads `SYMFONY_TRUSTED_PROXIES` in `web/app.php`; `TRUST_REMOTE` trusts any peer and
  is safe only when nothing but the proxy can reach PHP.
- Lines that run the legacy kernel too need the same list in `site.ini [HTTPHeaderSettings] TrustedProxies[]`, and
  Velocity's list if Velocity serves the site. Configure every layer that is in the request path with the same list.

## Proving it

```bash
# 1. From outside, through the load balancer: the node's access log must show your own address.
curl -s -o /dev/null https://www.example.com/?addrcheck=$(date +%s)
#    on the node:  grep addrcheck= /var/log/nginx/access.log   (or the site's access log)

# 2. A forged header straight to a node must change nothing (and the port should refuse you anyway).
curl -s -o /dev/null -w '%{http_code}\n' -H 'X-Forwarded-For: 198.51.100.7' -H 'X-Forwarded-Proto: https' \
     --resolve www.example.com:80:10.0.0.11 http://www.example.com/user/login

# 3. A PROXY port without a PROXY header: the connection must fail, not serve.
curl -sk --max-time 5 --resolve www.example.com:9444:10.0.0.11 https://www.example.com:9444/ ; echo "exit $?"
```

In the administration, the debug bar's "Is my address listed?" shows `REMOTE_ADDR` and whether the proxy header was
read; the request shield's log shows the address it judged.

## Related pages

- [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)
- [Velocity protocols](../../bc/6.0/velocity-protocols.md)
- [Cloudflare: DNS, proxying and SSL/TLS](../cloudflare/dns-proxying-and-tls.md)
- [Varnish: TLS termination and forwarded headers](../varnish/tls-termination-and-forwarded-headers.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
