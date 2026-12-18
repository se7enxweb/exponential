# Velocity: protocols and features

Read this page to know which protocols Exponential Velocity speaks itself, which ones reach your visitors through
a server in front of it, and how to offer HTTP/2 and HTTP/3. It describes the `qbix` engine (Exponential Velocity
0.0.4.97, the engine `se7enxweb/exponential-velocity`); the FrankenPHP and `php -S` engines are covered at the end.
The engine's own page with the same matrix: [Protocols and features](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/protocols.md).

## In short

- **HTTP/1.1 and HTTP/2 are native.** HTTP/2 is negotiated over TLS through ALPN, by the engine's own HTTP/2
  implementation in PHP. Exponential ships it switched on (`velocity.ini [ServerSettings] HTTP2=enabled`).
- **HTTP/3 (QUIC) is provided by the front.** Velocity has no QUIC listener. A CDN, or nginx, HAProxy or Caddy with
  QUIC, answers visitors over HTTP/3 and passes each request on to Velocity.
- Behind a front, Velocity normally listens on `127.0.0.1:<port>` and speaks HTTP/1.1 to it.

## Support matrix

"Native" means Velocity does it on its own listener. "Through a front" means a CDN, load balancer, nginx, Apache or
LiteSpeed in front of Velocity does it for the visitor.

| Feature | Native in Velocity | Through a front | Notes |
|---|---|---|---|
| HTTP/1.1 (keep-alive, pipelining, chunked bodies) | yes | yes | keep-alive 15 s, 100 requests per connection by default |
| HTTP/1.0 | yes | yes | answered with `Connection: close` |
| HTTP/2 over TLS (h2, ALPN) | yes | yes | own implementation (frames, HPACK, flow control, RFC 9113), no nghttp2; `[ServerSettings] HTTP2` |
| HTTP/2 cleartext (h2c) | no | front's choice | the plain port speaks HTTP/1.1 only |
| HTTP/2 server push | no | front's choice | browsers have dropped push |
| HTTP/3 / QUIC | no | yes | see [Offering HTTP/3](#offering-http3) |
| TLS 1.2 and 1.3 | yes | yes | TLS 1.0 and 1.1 are not offered |
| SNI, a certificate per name | yes | yes | [Velocity HTTPS and certificates](../../features/6.0/velocity-https-certificates.md) |
| Let's Encrypt, self-signed fallback, live renewal | yes | front's choice | same page |
| TLS session resumption | no | yes | each TLS connection is a full handshake; a TLS front resumes sessions |
| WebSockets | yes (HTTP/1.1) | yes, when the front passes `Upgrade` | WebSockets over HTTP/2 (RFC 8441) are not offered |
| Server-Sent Events, streamed responses | yes | yes, when the front does not buffer | [Streaming responses](velocity-engines.md#streaming-responses) |
| gzip | yes | yes | text types, `Vary: Accept-Encoding` |
| brotli | yes, with the PHP `brotli` extension | yes | br is preferred to gzip when the client accepts it |
| zstd | no | front's choice | |
| Range requests (206) | not for static files | yes | static files are sent whole; Exponential's own download handlers answer `Range` |
| ETag, 304 | yes | yes | |
| Early Hints (103) | no | front's choice | |
| PROXY protocol | no | yes | Velocity reads `X-Forwarded-For`/`-Proto`/`-Host` from trusted addresses (`Q.webserver.proxy.trusted`) |
| Unix domain socket listener | yes | yes | `Q.webserver.socket` |

## Offering HTTP/3

Velocity does not implement HTTP/3: it has no UDP listener, and PHP has no QUIC stack to build one on. Put a server
that ends QUIC in front of it:

- **A CDN** such as Cloudflare: HTTP/3 is a switch in the CDN. The CDN answers the visitor over HTTP/3 and connects
  to your origin over HTTP/1.1 or HTTP/2.
- **nginx 1.25 or later**: `listen 443 quic reuseport;` and `http3 on;` next to `listen 443 ssl;`, `add_header
  Alt-Svc 'h3=":443"; ma=86400';`, and `proxy_pass http://127.0.0.1:<velocity port>;`.
- **HAProxy built with QUIC** (`USE_QUIC=1`, OpenSSL 3.5 or quictls): a `bind quic4@:443 ssl crt ... alpn h3` front
  and the Alt-Svc header on the TCP responses.
- **Caddy**, which speaks HTTP/3 by default, with `reverse_proxy 127.0.0.1:<velocity port>`.

Open UDP 443 in the firewall. Browsers try HTTP/3 only after an `Alt-Svc` header on an HTTPS answer, and fall back to
TCP when QUIC fails, so the header must only be sent for names whose certificate the QUIC front holds.

The application behind the front sees the same request over any protocol. List the front's addresses in
`velocity.ini [ServerSettings] TrustedProxies[]` (the engine's `Q.webserver.proxy.trusted`) so the visitor's address and `https` reach PHP.

## Recommended deployments

| Goal | Deployment |
|---|---|
| One server, HTTPS and HTTP/2, nothing in front | Velocity's own HTTPS port with `HTTP2=enabled` |
| HTTP/2 and HTTP/3 for visitors | a CDN, or nginx / HAProxy / Caddy with QUIC, ending TLS and QUIC, forwarding HTTP/1.1 to Velocity on loopback or a Unix socket |
| Many sites on one host (Plesk and similar) | the host's nginx (or Apache, LiteSpeed) in front with HTTP/2 and HTTP/3, one Velocity instance per site on `127.0.0.1:<port>` |

## The other engines

| | `qbix` (Velocity) | `frankenphp` | `php` |
|---|---|---|---|
| HTTP/1.1 | yes | yes | yes |
| HTTP/2 | yes, over TLS | yes (`protocols h1 h2` in the generated Caddyfile, from `HTTP2`) | no |
| HTTP/3 | through a front | not in the generated Caddyfile; through a front, or a Caddyfile of your own | no |

## Checking it yourself

```sh
# HTTP/2 negotiated by Velocity on its HTTPS port
curl -sk -o /dev/null -w '%{http_version}\n' --http2 https://127.0.0.1:8080/
openssl s_client -connect 127.0.0.1:8080 -alpn h2,http/1.1 </dev/null | grep ALPN

# HTTP/3 through the front: Alt-Svc over TCP, then a QUIC request
curl -sI https://www.example.com/ | grep -i alt-svc
curl -sI --http3 https://www.example.com/      # a curl built with HTTP/3
```

## Related pages

- [HAProxy in front of Exponential](../../guides/haproxy/README.md), with [HTTP/2 and HTTP/3](../../guides/haproxy/http2-and-http3.md) through an HAProxy front
- [Velocity engines](velocity-engines.md)
- [HTTP/2 and cache warming](http2-and-cache-warming.md)
- [Velocity HTTPS and certificates](../../features/6.0/velocity-https-certificates.md)
- [HTTP/2 and security](../../specifications/6.0/velocity-http2-and-security.md)
- [Application servers](../../help/software-engineers/application-servers.md)
