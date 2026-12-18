---
title: HTTP/2 and HTTP/3 with HAProxy in front of Exponential
audience: admin, hosting
summary: HTTP/2 and HTTP/3 (QUIC) for visitors of an Exponential site behind HAProxy - who negotiates HTTP/2 with TLS passthrough and with termination, an HTTP/3 front on UDP 443 next to TCP SNI passthrough with servers that track their TCP twins, Alt-Svc only for names whose certificate HAProxy holds, shared TLS session ticket keys across nodes, the firewall, and how to check it.
keywords: HAProxy, HTTP/2, h2, ALPN, HTTP/3, h3, QUIC, USE_QUIC, OpenSSL 3.5, quictls, bind quic4, bind quic6, alpn h3, Alt-Svc, crt-list, crt-store, 0-RTT, UDP 443, firewall, TLS session tickets, ssl_session_ticket_key, track, Velocity, curl --http3
type: guide
---
# HTTP/2 and HTTP/3

[HAProxy guide](README.md) · Previous: [Sessions, files and caches](sessions-files-and-caches.md) · Next: [Security, logging and monitoring](security-logging-and-monitoring.md)

## Contents

1. [What visitors get, and from whom](#what-visitors-get-and-from-whom)
2. [HTTP/2](#http2)
3. [HTTP/3 needs a QUIC-capable build](#http3-needs-a-quic-capable-build)
4. [An HTTP/3 front next to TCP passthrough](#an-http3-front-next-to-tcp-passthrough)
5. [Alt-Svc: advertise only what works](#alt-svc-advertise-only-what-works)
6. [Session resumption across nodes](#session-resumption-across-nodes)
7. [Checking it](#checking-it)

## What visitors get, and from whom

| Protocol | TLS passthrough | TLS termination on HAProxy |
|---|---|---|
| HTTP/1.1 | the node | HAProxy |
| HTTP/2 | the node's web server (nginx `http2 on;`, Apache `mod_http2`, Velocity with `HTTP2=enabled`) | HAProxy (`alpn h2,http/1.1` on the bind) |
| HTTP/3 | a separate QUIC front on HAProxy that ends TLS | HAProxy (`bind quic4@...`) |

The application sees the same request whatever the visitor's protocol. Velocity has no QUIC listener of its own: HTTP/3
always comes from a front ([Velocity protocols](../../bc/6.0/velocity-protocols.md)).

## HTTP/2

- **Passthrough:** offer HTTP/2 on the node's TLS port (nginx: `http2 on;` in the `server` that listens with
  `ssl proxy_protocol`). HAProxy only forwards bytes.
- **Termination:** `bind :443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1`. HAProxy speaks HTTP/1.1 to the nodes by
  default, which is what Velocity and PHP-FPM behind nginx expect; `proto h2` on a server line speaks HTTP/2 to a node
  that offers it.

## HTTP/3 needs a QUIC-capable build

HAProxy answers HTTP/3 when it is built with `USE_QUIC=1` and a TLS library with a QUIC API: OpenSSL 3.5 or later,
quictls, AWS-LC or wolfSSL. Check:

```bash
haproxy -vv | grep -E 'QUIC|OpenSSL'
# OPTIONS = ... USE_QUIC=1 ...
# Built with SSL library version : OpenSSL 3.5.x
```

The production load balancer runs HAProxy 3.4.9 built with `USE_QUIC=1` against OpenSSL 3.5. Some distribution packages
are built without QUIC; a build of your own, or a package from a repository that enables it, is needed then.

## An HTTP/3 front next to TCP passthrough

QUIC cannot be passed through by SNI like TCP TLS: the load balancer has to end it. With TCP 443 kept as passthrough,
add a second front in HTTP mode that ends QUIC and forwards each request to the **same node port** the TCP path uses,
over verified TLS with the PROXY header first:

```haproxy
frontend fe_h3
    mode http
    option httplog
    bind quic4@203.0.113.10:443 ssl crt-list /etc/haproxy/h3/crt-list alpn h3
    bind quic6@[2001:db8::10]:443 ssl crt-list /etc/haproxy/h3/crt-list alpn h3
    http-response set-header alt-svc "h3=\":443\"; ma=86400"
    use_backend h3_example if { req.hdr(host),field(1,:),lower -m str www.example.com }

backend h3_example
    mode http
    option redispatch
    retries 3
    server node1 10.0.0.11:9444 send-proxy-v2 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) weight 100 track be_example_https/node1
    server node2 10.0.0.12:9444 send-proxy-v2 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) weight 100 track be_example_https/node2
```

- The `use_backend` rules follow the TCP front's rules in the same order, by `Host` instead of SNI.
- Each HTTP/3 server **tracks** its TCP twin: drains, maintenance and failed checks of the TCP server apply to it too,
  so one set of operations covers both paths. A tool that renames or removes a TCP server must render the HTTP/3 front
  again, or `haproxy -c` fails on the stale `track`.
- The node sees the request over TLS with the PROXY header from the load balancer, exactly like a passthrough
  connection: nothing changes on the node or in Exponential.
- No 0-RTT (`allow-0rtt` is off by default): early data can be replayed, and pages that change state must not be.
- Open UDP 443 for both front addresses in the load balancer's firewall.

With TLS termination for everything, the QUIC binds go into the same HTTP front as the TCP binds, with the same
certificates, and the `alt-svc` header is added there.

## Alt-Svc: advertise only what works

Browsers try HTTP/3 only after an `Alt-Svc: h3=":443"` header on an HTTPS answer, and fall back to TCP when QUIC
fails. Send the header only for names whose certificate the QUIC front holds; otherwise browsers try QUIC, fail the
handshake and retry over TCP, which costs time on every new connection.

- With passthrough, the TCP answers come from the nodes, so the **nodes** add `Alt-Svc` (nginx:
  `add_header Alt-Svc 'h3=":443"; ma=86400' always;`), driven by a list of the names that have HTTP/3. In nginx,
  `add_header` is inherited only into blocks that set no headers of their own; repeat it in every block that does.
- The QUIC front adds the header to its own answers.
- In production, the list of names on the QUIC front is generated from the certificates synchronized to the load
  balancer, daily after the certificate sync: a name without a current certificate there gets neither HTTP/3 nor
  `Alt-Svc`.
- Names proxied by Cloudflare reach HAProxy over TCP from Cloudflare; HTTP/3 for their visitors is a Cloudflare setting.

## Session resumption across nodes

With passthrough, every node ends TLS for the same names. A visitor whose next connection reaches another node can
resume the TLS session only if all nodes use the **same TLS session ticket keys**. In nginx:

```nginx
ssl_session_ticket_key /etc/nginx/tickets/current.key;    # encrypts new tickets
ssl_session_ticket_key /etc/nginx/tickets/previous.key;   # still decrypts older ones
```

Generate a key with `openssl rand 80 > current.key` (mode `0600`), distribute the same files to every node, and rotate
regularly (production: every 12 hours, the old current key becoming the previous one). On the HAProxy QUIC front, a
`tune.ssl.cachesize` large enough for the session cache helps resumption there.

## Checking it

```bash
# UDP 443 is open and HAProxy listens on it
ss -lunp | grep ':443 '

# HTTP/3 answers (curl built with HTTP/3)
curl -sI --http3-only https://www.example.com/ | head -5

# TCP answers carry Alt-Svc for names that have HTTP/3, and none for names that do not
curl -sI https://www.example.com/ | grep -i alt-svc

# TLS resumption through the load balancer: "Reused" on the second connection
openssl s_client -connect www.example.com:443 -servername www.example.com -tls1_3 -sess_out /tmp/s </dev/null >/dev/null
openssl s_client -connect www.example.com:443 -servername www.example.com -tls1_3 -sess_in /tmp/s </dev/null | grep -E '^(New|Reused)'
```

In the browser's developer tools, the protocol column shows `h3` from the second page view on (the first view learns
`Alt-Svc`).

## Related pages

- [Velocity protocols](../../bc/6.0/velocity-protocols.md)
- [TLS passthrough or termination](tls-passthrough-or-termination.md)
- [Troubleshooting: HTTP/3](troubleshooting-and-checklist.md#http3-alt-svc-and-certificate-problems)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
