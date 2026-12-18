---
title: TLS passthrough or TLS termination in HAProxy for Exponential
audience: admin, hosting
summary: Where HTTPS ends when HAProxy is in front of Exponential - SNI passthrough in TCP mode (certificates on the web nodes, PROXY protocol for the visitor's address) or termination in HTTP mode (certificates on HAProxy, X-Forwarded-Proto and X-Forwarded-For, HTTP rules) - plus re-encryption to the nodes, certificates and their renewal, HTTP to HTTPS redirects and HSTS.
keywords: HAProxy, TLS, SSL, HTTPS, SNI, passthrough, mode tcp, req.ssl_sni, req.ssl_hello_type, tcp-request inspect-delay, TLS termination, mode http, bind ssl crt, crt-list, ALPN, h2, re-encryption, verify required, ca-file, sni, certificate, ACME, Let's Encrypt, X-Forwarded-Proto, redirect scheme https, HSTS, CookieSecure
type: guide
---
# TLS passthrough or termination

[HAProxy guide](README.md) · Previous: [Topologies](topologies.md) · Next: [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md)

## Contents

1. [The two choices](#the-two-choices)
2. [SNI passthrough in TCP mode](#sni-passthrough-in-tcp-mode)
3. [TLS termination in HTTP mode](#tls-termination-in-http-mode)
4. [Termination with re-encryption to the nodes](#termination-with-re-encryption-to-the-nodes)
5. [Port 80 and the redirect to HTTPS](#port-80-and-the-redirect-to-https)
6. [Certificates](#certificates)
7. [Exponential's side](#exponentials-side)

## The two choices

| | SNI passthrough (`mode tcp`) | Termination (`mode http`) |
|---|---|---|
| Where TLS ends | on each web node | on HAProxy |
| Certificates | on every node (the same one, synchronized) | on HAProxy only (and on the nodes too if you re-encrypt) |
| HAProxy sees | the SNI name and bytes | every request: method, path, headers, cookies |
| Routing | by SNI name | by `Host`, path, cookie, anything in the request |
| The visitor's address to the node | PROXY protocol (`send-proxy-v2`) | `X-Forwarded-For` (or the PROXY protocol) |
| `https` to the application | the node knows it: it ended TLS | `X-Forwarded-Proto: https`, believed from trusted proxies only |
| HTTP/2 to visitors | negotiated by the node | negotiated by HAProxy (`alpn h2,http/1.1`) |
| Rate limits, header rules, logs per request | by connection only | full HTTP rules and HTTP logs |
| HTTP/3 | needs a separate QUIC front that ends TLS ([HTTP/2 and HTTP/3](http2-and-http3.md)) | `bind quic4@:443` next to the TCP bind |

Both work well with Exponential. Passthrough suits a load balancer shared by many sites whose certificates are
managed on the nodes (as a hosting control panel does); termination suits an installation that wants one place for
certificates and HTTP rules. The production load balancer behind these pages uses passthrough on TCP 443 and ends
only QUIC itself.

## SNI passthrough in TCP mode

```haproxy
frontend fe_https
    mode tcp
    bind 203.0.113.10:443
    bind [2001:db8::10]:443
    tcp-request inspect-delay 5s
    tcp-request content accept if { req.ssl_hello_type 1 }
    tcp-request content reject
    use_backend be_example_https if { req.ssl_sni,lower -m str www.example.com } || { req.ssl_sni,lower -m str example.com }
    default_backend be_unknown_https

backend be_example_https
    mode tcp
    server node1 10.0.0.11:9444 send-proxy-v2 check
    server node2 10.0.0.12:9444 send-proxy-v2 check
```

- `tcp-request inspect-delay` lets HAProxy wait for the TLS ClientHello; `req.ssl_hello_type 1` accepts a connection
  once it has one; anything that is not TLS is rejected.
- A client without SNI (very old clients, some scanners) gets the `default_backend`. Make that a backend that closes
  the handshake, not an arbitrary site.
- The nodes must accept the PROXY header on the port HAProxy uses, and only from HAProxy
  ([PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md)).
- Health checks of a passthrough backend can still speak HTTPS to the node: `check check-ssl check-sni www.example.com
  check-alpn http/1.1 verify none` plus `check-send-proxy` when the port expects PROXY ([Health checks](health-checks.md)).

## TLS termination in HTTP mode

```haproxy
frontend fe_https
    mode http
    bind 203.0.113.10:443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1
    bind [2001:db8::10]:443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1
    http-request set-header X-Forwarded-Proto https
    http-request set-header X-Forwarded-Port 443
    option forwardfor
    http-request del-header X-Forwarded-Host
    use_backend be_example if { req.hdr(host),field(1,:),lower -m str www.example.com }
    default_backend be_unknown

backend be_example
    mode http
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com
    http-check expect status 200
    server node1 10.0.0.11:80 check
    server node2 10.0.0.12:80 check
```

- `crt /etc/haproxy/certs/` loads every PEM file in the directory (certificate, chain and key in one file, or a
  `.key` next to it) and chooses by SNI; a `crt-list` file does the same with per-name options.
- `http-request set-header X-Forwarded-Proto https` **sets** the header, replacing anything the visitor sent. Never
  pass a visitor's `X-Forwarded-Proto` through.
- `option forwardfor` appends the client address to `X-Forwarded-For`. The kernel reads that list from the right and
  skips trusted proxies, so appending is safe ([Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)).
- Remove `X-Forwarded-Host` unless you set it yourself: the kernel believes it from a trusted proxy and would use it
  for absolute URLs. HAProxy passes the original `Host` unchanged by default, which is what Exponential needs.
- `alpn h2,http/1.1` offers HTTP/2 to visitors; HAProxy speaks HTTP/1.1 to the nodes unless a server line says
  `proto h2`.

## Termination with re-encryption to the nodes

When the network between HAProxy and the nodes is not private, encrypt it again:

```haproxy
backend be_example
    mode http
    server node1 10.0.0.11:443 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) check check-sni www.example.com
```

- `verify required` with `ca-file @system-ca` checks the node's certificate against the system's trusted CAs (HAProxy
  2.8 and later); `sni req.hdr(host),field(1,:)` sends each request's host name, so the node presents the right
  certificate. The production HTTP/3 front reaches the nodes exactly like this.
- `verify none` turns the check off. Use it only for health checks on a private network, never for traffic over a
  network you do not control.

## Port 80 and the redirect to HTTPS

Two ways, both fine:

- **Let the node redirect.** HAProxy passes port 80 to the node (in TCP mode with an `HTTP` check of the first bytes, or
  in HTTP mode), and the site redirects to `https://` as it does without a load balancer. The production load
  balancer routes port 80 by the `Host` header in TCP mode (`tcp-request content accept if HTTP`, then `req.hdr(host)`)
  and the nodes answer with their redirect.
- **Let HAProxy redirect.** In an HTTP front: `http-request redirect scheme https code 301 unless { ssl_fc }`. Keep a
  path open for ACME HTTP-01 challenges if the nodes renew certificates that way
  (`unless { path_beg /.well-known/acme-challenge/ }`).

HSTS (`Strict-Transport-Security`) can be sent by HAProxy (`http-response set-header Strict-Transport-Security
"max-age=31536000"` in an HTTP front) or by the web server; send it from one place only.

## Certificates

- **Passthrough:** every node needs the same valid certificate for every name it serves. Renew on one node and copy to
  the others, or renew with DNS-01 challenges, which do not depend on which node an HTTP request reaches.
  Check each node and the load balancer: `openssl s_client -connect <address>:443 -servername www.example.com` must show
  the same serial and enough days left on all of them.
- **Termination:** HAProxy holds the certificates. HAProxy 3.x can load them from a `crt-store` and update them at
  runtime through the stats socket (`set ssl cert`, `commit ssl cert`) without a reload; or replace the files and
  reload gracefully. HAProxy 3.2 and later also has a built-in ACME client.
- An HTTP/3 front always ends TLS on HAProxy, so it needs the certificates even when TCP 443 is passthrough. Load them
  from the same files the nodes use, and advertise HTTP/3 only for names whose certificate HAProxy holds.

## Exponential's side

| Where TLS ends | What the kernel needs | What Velocity needs |
|---|---|---|
| On the node (passthrough) | nothing: the web server sets `HTTPS=on` | nothing on its TLS listener |
| On HAProxy, HTTP to the node | HAProxy's address in `TrustedProxies[]`; HAProxy sets `X-Forwarded-Proto: https` | HAProxy's address in `velocity.ini [ServerSettings] TrustedProxies[]` (engine 0.0.4.44 or later believes `X-Forwarded-Proto` only from trusted peers) |
| On HAProxy, then a local nginx or Apache, then PHP | the local proxy's address (loopback, trusted by default), and that proxy passes `https` on | the local proxy's address |

Signs that the kernel does not believe `https`: `http://` links and redirects in pages, a redirect loop between
`http` and `https`, the session cookie without `Secure` when `CookieSecure=auto`. See
[Troubleshooting](troubleshooting-and-checklist.md#redirect-loops-on-https).

For **Exponential Platform**, Symfony decides from `TRUSTED_PROXIES` (`framework.trusted_proxies`) and its trusted
headers `x-forwarded-for`, `x-forwarded-proto`, `x-forwarded-port`; list HAProxy's address there
([PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md#exponential-platform)).

## Related pages

- [TLS and HTTPS (hosting)](../../help/hosting/security/tls-and-https.md)
- [Varnish: TLS termination and forwarded headers](../varnish/tls-termination-and-forwarded-headers.md)
- [Velocity HTTPS certificates (hosting)](../../help/hosting/servers/velocity-https-certificates.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
