---
title: DNS, proxying and SSL/TLS with Cloudflare for Exponential
audience: admin, hosting
summary: Putting an Exponential site behind Cloudflare's proxy - proxied and DNS-only records, SSL/TLS mode Full (strict) with a Cloudflare origin certificate or a public one, Authenticated Origin Pulls, the visitor's real address through CF-Connecting-IP or X-Forwarded-For with TrustedProxies[] or the web server's real-IP module, HTTPS seen by the kernel, HTTP/3 and HSTS.
keywords: Cloudflare, DNS, proxied, DNS only, orange cloud, SSL/TLS, Full (strict), origin certificate, Origin CA, Authenticated Origin Pulls, mTLS, CF-Connecting-IP, X-Forwarded-For, X-Forwarded-Proto, CF-Visitor, TrustedProxies, ClientIpByCustomHTTPHeader, mod_remoteip, RemoteIPHeader, real_ip_header, set_real_ip_from, Velocity, HTTP/3, HSTS, Strict-Transport-Security, SecurityHeaders, HSTSMaxAge
type: guide
---
# DNS, proxying and SSL/TLS

[Cloudflare guide](README.md) · Next: [Caching pages at the edge](edge-caching-without-varnish.md)

## Contents

1. [Proxied or DNS only](#proxied-or-dns-only)
2. [SSL/TLS: Full (strict)](#ssltls-full-strict)
3. [Authenticated Origin Pulls](#authenticated-origin-pulls)
4. [The visitor's real address](#the-visitors-real-address)
5. [HTTPS as the kernel sees it](#https-as-the-kernel-sees-it)
6. [HTTP/3 and HSTS](#http3-and-hsts)
7. [Closing the origin](#closing-the-origin)
8. [Checking it](#checking-it)

## Proxied or DNS only

| Record | Proxied? | Why |
|---|---|---|
| The site's names (`www`, the apex, a separate admin host) | proxied | Cloudflare ends TLS, caches, filters; the origin's address stays hidden |
| `MX`, mail host names, `SPF`/`DKIM`/`DMARC` `TXT` records | DNS only | mail does not go through Cloudflare's HTTP proxy |
| A name for SSH, the database, a cluster node's private name | DNS only, or no public record at all | non-HTTP traffic; better reached through a VPN or [Tunnel](security.md#cloudflare-tunnel-instead-of-open-ports) |
| A name that must reach the origin directly (an ACME HTTP-01 check, a monitor that must bypass the edge) | DNS only, on a separate name | the edge would answer or block it otherwise |

Cloudflare proxies HTTP only on a fixed set of ports (80 and 443 among them). A site served by Exponential Velocity on
another port must be published on one of those ports, or sit behind Apache or nginx on 443.

## SSL/TLS: Full (strict)

Use the SSL/TLS encryption mode **Full (strict)**: Cloudflare connects to the origin over HTTPS and checks its
certificate. "Flexible" talks plain HTTP to the origin; the kernel then builds `http://` links and redirects unless it
trusts `X-Forwarded-Proto`, and a redirect from HTTP to HTTPS at the origin loops.

The origin's certificate can be:

- **A Cloudflare Origin CA certificate.** Long-lived, free, trusted only by Cloudflare. Install it as you would any
  certificate file: Apache `SSLCertificateFile`/`SSLCertificateKeyFile`, nginx `ssl_certificate`/`ssl_certificate_key`,
  or Velocity's "own certificate files" mode
  ([Velocity HTTPS certificates](../../help/hosting/servers/velocity-https-certificates.md)). A visitor who reaches the
  origin directly gets a certificate warning, which is one more reason to [close the origin](#closing-the-origin).
- **A public certificate** (Let's Encrypt through the hosting panel, Velocity's ACME client). Behind the proxy, an
  HTTP-01 check must reach the origin on port 80; use `dns-01` (Velocity supports it with a hook program) or a
  certificate from the panel when that is not the case.

## Authenticated Origin Pulls

With Authenticated Origin Pulls on, Cloudflare presents a client certificate to the origin, and the origin refuses
every TLS connection without it, so only Cloudflare can talk to it.

- **Apache:** `SSLVerifyClient require` with `SSLCACertificateFile` set to Cloudflare's origin-pull CA.
- **nginx:** `ssl_client_certificate` with that CA and `ssl_verify_client on;`.
- **Velocity** ending TLS itself: use the firewall to allow only Cloudflare's ranges, or put Apache, nginx or HAProxy
  with client-certificate checking in front of it.

This is a TLS setting of the web server; Exponential itself needs nothing for it.

## The visitor's real address

Behind Cloudflare, every connection comes from a Cloudflare address. The kernel reads the visitor's address from a
header **only** when the connection comes from a trusted proxy (`site.ini [HTTPHeaderSettings] TrustedProxies[]`,
[Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)). Choose **one** of two ways:

**A. The web server resolves the address** (recommended when you run Apache or nginx). `REMOTE_ADDR` is then the
visitor's address, and the kernel, the request shield and the logs see it without any setting:

```apache
# Apache, mod_remoteip
RemoteIPHeader CF-Connecting-IP
# one line per range from https://www.cloudflare.com/ips/
RemoteIPTrustedProxy 173.245.48.0/20
RemoteIPTrustedProxy 2400:cb00::/32
```

```nginx
# nginx, http block
real_ip_header CF-Connecting-IP;
# one line per range from https://www.cloudflare.com/ips/
set_real_ip_from 173.245.48.0/20;
set_real_ip_from 2400:cb00::/32;
```

**B. The kernel resolves the address** (PHP-FPM without a real-IP module, shared hosting):

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
# Cloudflare's published ranges, one per line, all of them
TrustedProxies[]=173.245.48.0/20
TrustedProxies[]=2400:cb00::/32
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

- `CF-Connecting-IP` (one address) works as `ClientIpByCustomHTTPHeader` too; `X-Forwarded-For` also works with
  another proxy (a load balancer) between Cloudflare and PHP, because the kernel walks it from the right and skips
  every trusted hop.
- Comments go on lines of their own; after a value, `#` is part of the value and the entry is ignored.
- Cloudflare's ranges change from time to time. Take them from Cloudflare's published list, and check them now and then.
- Under **Velocity**, the engine's own list `Q.webserver.proxy.trusted` decides
  ([CDN (hosting)](../../help/hosting/performance/cdn.md#trusting-the-cdn)).
- The **request shield** needs the same: either the web server sets `REMOTE_ADDR` (way A) or the shield's rules name
  Cloudflare with `trust` ([The request shield](../request-shield.md)). Without it every visitor shares one budget.

## HTTPS as the kernel sees it

With Full (strict) the origin connection is HTTPS, so the kernel sees HTTPS directly. Behind a TLS terminator that
talks plain HTTP to PHP, the kernel takes `X-Forwarded-Proto: https` only from a trusted proxy; Velocity also accepts
Cloudflare's `CF-Visitor: {"scheme":"https"}` from a trusted proxy. Signs of a missing trust: links and redirects with
`http://`, and the login cookie not kept.

## HTTP/3 and HSTS

- **HTTP/3 (QUIC)** and **HTTP/2** are settings of the zone and apply between the visitor and Cloudflare. The origin
  keeps speaking HTTP/1.1 or HTTP/2; Exponential needs nothing.
- **HSTS**: set it in **one** place. Exponential can send it itself
  (`site.ini [HTTPHeaderSettings] SecurityHeaders[Strict-Transport-Security]=max-age=31536000`, off by default; under
  Velocity `HSTSMaxAge`), and Cloudflare passes it on. Cloudflare's own HSTS setting does the same at the edge. Raise
  the lifetime, and add `includeSubDomains` or `preload`, only when every name of the domain is on HTTPS for good.
- **Always Use HTTPS** at Cloudflare redirects plain HTTP at the edge; with it on, the origin needs no redirect of its
  own.

## Closing the origin

The edge protects nothing if the origin answers everybody:

- allow ports 80 and 443 only from Cloudflare's ranges (firewall, security group, `firewalld` rich rules), or
- use [Cloudflare Tunnel](security.md#cloudflare-tunnel-instead-of-open-ports) and open no web port at all, and/or
- [Authenticated Origin Pulls](#authenticated-origin-pulls).

Keep the origin's address out of public DNS records that are not proxied (an old `A` record for `direct.` or `ftp.`
gives it away).

## Checking it

```bash
# Through Cloudflare: the answer names Cloudflare and carries a CF-Ray
curl -sI https://www.example.com/ | grep -i -E '^(server|cf-ray|cf-cache-status)'

# The origin refuses everybody else (expect a timeout or a refused connection)
curl -sI --max-time 5 --resolve www.example.com:443:203.0.113.10 https://www.example.com/
```

Then open a page yourself and look at the web server's access log (with way A) or at the address the request shield
logs: it must show your own address, not a Cloudflare one.

## Related pages

- [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)
- [CDN (hosting)](../../help/hosting/performance/cdn.md)
- [TLS termination and forwarded headers](../varnish/tls-termination-and-forwarded-headers.md)
- [Velocity HTTPS certificates](../../help/hosting/servers/velocity-https-certificates.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
