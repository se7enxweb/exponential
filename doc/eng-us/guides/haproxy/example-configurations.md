---
title: Example HAProxy configurations for Exponential and Exponential Platform
audience: admin, hosting, developer
summary: Three complete, annotated haproxy.cfg files checked with haproxy -c - Exponential 6.x on two nodes with TLS ended on HAProxy, several Exponential sites on three nodes with SNI passthrough, the PROXY protocol, agent weights, last-resort servers and an HTTP/3 front (the production shape), and Exponential Platform behind HAProxy and a shared Varnish - each with the matching nginx, Exponential or Symfony settings on the nodes.
keywords: haproxy.cfg, example, configuration, Exponential, Exponential Platform, Nexus, DXP, TLS termination, SNI passthrough, PROXY protocol, send-proxy-v2, HTTP/3, QUIC, agent-check, last resort, backup, track, stick-table, Varnish, TRUSTED_PROXIES, TrustedProxies, nginx proxy_protocol, set_real_ip_from, haproxy -c
type: guide
---
# Example configurations

[HAProxy guide](README.md) · Previous: [Security, logging and monitoring](security-logging-and-monitoring.md) · Next: [Troubleshooting and checklist](troubleshooting-and-checklist.md)

Each configuration below was checked with `haproxy -c` on HAProxy 3.4 (the HTTP/3 one on a build with QUIC). Replace
the documentation addresses (`203.0.113.10`, `2001:db8::10`, `10.0.0.x`) and names (`www.example.com`) with your own,
and check again before you reload.

## Contents

1. [Exponential: two nodes, TLS ended on HAProxy](#exponential-two-nodes-tls-ended-on-haproxy)
2. [Exponential: several sites, SNI passthrough, PROXY protocol and HTTP/3](#exponential-several-sites-sni-passthrough-proxy-protocol-and-http3)
3. [Exponential Platform](#exponential-platform)
4. [Applying a configuration](#applying-a-configuration)

## Exponential: two nodes, TLS ended on HAProxy

The simplest complete setup: HAProxy holds the certificates, speaks HTTP/1.1 to the nodes on a private network, sets
the scheme and appends the client address, and checks the content API's health route.

```haproxy
# /etc/haproxy/haproxy.cfg - Exponential 6.x on two web nodes, TLS ended on HAProxy.
# Load balancer 203.0.113.10 (public), 10.0.0.5 (private); web nodes 10.0.0.11 and 10.0.0.12 serve
# the site with nginx + PHP-FPM or Velocity on port 80 of the private network.

global
    log stdout format short daemon
    maxconn 20000
    user haproxy
    group haproxy
    stats socket /var/lib/haproxy/stats mode 600 level admin
    server-state-file /var/lib/haproxy/server-state
    ssl-default-bind-options ssl-min-ver TLSv1.2
    ssl-default-server-options ssl-min-ver TLSv1.2

defaults
    mode http
    log global
    option httplog
    option dontlognull
    option dontlog-normal                 # errors and abnormal sessions only
    load-server-state-from-file global    # drains and runtime weights survive a reload
    timeout connect 5s
    timeout client 120s
    timeout server 120s                   # longer than the slowest legitimate request
    timeout http-request 10s
    timeout http-keep-alive 10s
    timeout queue 30s
    timeout check 10s
    retries 3
    option redispatch                     # a refused connection is retried on another node
    default-server inter 3s fastinter 1s downinter 3s fall 5 rise 2

frontend fe_http
    bind 203.0.113.10:80
    bind [2001:db8::10]:80
    # ACME HTTP-01 stays on the nodes; everything else goes to HTTPS
    http-request redirect scheme https code 301 unless { path_beg /.well-known/acme-challenge/ }
    default_backend be_example

frontend fe_https
    bind 203.0.113.10:443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1
    bind [2001:db8::10]:443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1
    # the scheme and port are set here, never taken from the visitor
    http-request set-header X-Forwarded-Proto https
    http-request set-header X-Forwarded-Port 443
    http-request del-header X-Forwarded-Host
    option forwardfor                     # appends the client address; the kernel reads it from the right
    http-response set-header Strict-Transport-Security "max-age=31536000"
    # request rate per client; search, sign-in and language switching get a stricter limit
    stick-table type ipv6 size 200k expire 120s store http_req_rate(10s)
    http-request track-sc0 src
    acl expensive path_beg /content/search /user/login /switchlanguage
    http-request deny deny_status 429 if { sc0_http_req_rate gt 300 }
    http-request deny deny_status 429 if expensive { sc0_http_req_rate gt 60 }
    use_backend be_example if { req.hdr(host),field(1,:),lower -m str www.example.com } || { req.hdr(host),field(1,:),lower -m str example.com }
    default_backend be_unknown

backend be_example
    balance roundrobin
    # PHP, database, var, cache and storage: 200, else 503 (rest.ini EnabledSetList[]=health)
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com hdr User-Agent haproxy-check
    http-check expect status 200
    server node1 10.0.0.11:80 check weight 100
    server node2 10.0.0.12:80 check weight 100
    # last resort: used only when every checked server is down (all checks timing out under load)
    server lastresort_node1 10.0.0.11:80 backup track be_node_floor/node1
    server lastresort_node2 10.0.0.12:80 backup track be_node_floor/node2

backend be_node_floor
    # no traffic: a plain TCP connect to each node's web server
    default-server inter 3s fastinter 1s downinter 3s fall 3 rise 2
    timeout check 5s
    server node1 10.0.0.11:80 check
    server node2 10.0.0.12:80 check

backend be_unknown
    http-request deny deny_status 404

listen stats_local
    bind 127.0.0.1:8404
    stats enable
    stats uri /stats
    stats refresh 10s
```

On every node, the site trusts the load balancer and switches the health route on:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
TrustedProxies[]=10.0.0.5
ClientIpByCustomHTTPHeader=X-Forwarded-For

[Session]
Handler=ezpSessionHandlerDB
```

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

If Velocity listens on the node's port 80 directly, list `10.0.0.5` in `velocity.ini [ServerSettings]
TrustedProxies[]` as well ([PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md#velocity-behind-haproxy)).
Stored files go on the DFS cluster ([Sessions, files and caches](sessions-files-and-caches.md#stored-files-the-dfs-cluster)).

## Exponential: several sites, SNI passthrough, PROXY protocol and HTTP/3

The shape of the production load balancer behind this guide: TCP 443 passed through by SNI, port 80 routed by `Host`
without leaving TCP mode, the PROXY protocol to an nginx on each node that accepts it only from the load balancer, a
load-independent node check that decides traffic, PHP watched separately, CPU agent weights, last-resort servers on a
TCP floor, and an HTTP/3 front whose servers track their TCP twins. Add one `use_backend` line pair and one backend
pair (`be_<site>_http`, `be_<site>_https`, `h3_<site>`) per site.

```haproxy
# /etc/haproxy/haproxy.cfg - several Exponential sites on three web nodes, TLS passed through by SNI,
# the visitor's address in the PROXY protocol, an HTTP/3 front that ends QUIC. The production shape.
# Each node runs nginx with two ports for the load balancer only: 9444 (TLS + PROXY) and 9081 (HTTP + PROXY).

global
    log stdout format short daemon
    maxconn 20000
    user haproxy
    group haproxy
    stats socket /var/lib/haproxy/stats mode 600 level admin
    server-state-file /var/lib/haproxy/server-state
    ssl-default-server-options ssl-min-ver TLSv1.2
    tune.ssl.cachesize 100000             # TLS session cache of the QUIC front

defaults
    mode tcp
    log global
    option tcplog
    option dontlognull
    option dontlog-normal
    load-server-state-from-file global
    timeout connect 5s
    timeout client 120s
    timeout server 120s
    timeout check 5s
    retries 2
    default-server inter 10s fall 3 rise 2

# ---- port 80: routed by the Host header without leaving TCP mode; the nodes redirect to HTTPS
frontend fe_http
    bind 203.0.113.10:80
    bind [2001:db8::10]:80
    tcp-request inspect-delay 5s
    tcp-request content accept if HTTP
    use_backend be_example_http if { req.hdr(host),field(1,:),lower -m str www.example.com } || { req.hdr(host),field(1,:),lower -m str example.com }
    default_backend be_closed

# ---- TCP 443: SNI passthrough, certificates stay on the nodes
frontend fe_https
    bind 203.0.113.10:443
    bind [2001:db8::10]:443
    stick-table type ipv6 size 200k expire 60s store conn_cur,conn_rate(10s)
    tcp-request connection track-sc0 src
    tcp-request connection reject if { sc0_conn_cur gt 100 }
    tcp-request inspect-delay 5s
    tcp-request content accept if { req.ssl_hello_type 1 }
    tcp-request content reject
    use_backend be_example_https if { req.ssl_sni,lower -m str www.example.com } || { req.ssl_sni,lower -m str example.com }
    default_backend be_closed

# ---- the site: decided by a load-independent node check, PHP watched separately
backend be_example_http
    option redispatch
    retries 3
    default-server inter 3s fastinter 1s downinter 3s fall 5 rise 2
    timeout check 10s
    option httpchk
    http-check send meth GET uri /lb-health.txt ver HTTP/1.1 hdr Host lb-health.invalid hdr User-Agent haproxy-check
    http-check expect string "lb-health"
    server node1 10.0.0.11:9081 send-proxy-v2 check-send-proxy check weight 100
    server node2 10.0.0.12:9081 send-proxy-v2 check-send-proxy check weight 100
    server node3 10.0.0.13:9081 send-proxy-v2 check-send-proxy check weight 30
    server lastresort_node1 10.0.0.11:9081 send-proxy-v2 backup track be_node_floor/node1
    server lastresort_node2 10.0.0.12:9081 send-proxy-v2 backup track be_node_floor/node2

backend be_example_https
    option redispatch
    retries 3
    # the HTTPS servers follow the HTTP servers' checks; the agent sets the weight from the node's CPU
    server node1 10.0.0.11:9444 send-proxy-v2 track be_example_http/node1 weight 100 agent-check agent-addr 10.0.0.11 agent-port 9777 agent-inter 15s
    server node2 10.0.0.12:9444 send-proxy-v2 track be_example_http/node2 weight 100 agent-check agent-addr 10.0.0.12 agent-port 9777 agent-inter 15s
    server node3 10.0.0.13:9444 send-proxy-v2 track be_example_http/node3 weight 30
    server lastresort_node1 10.0.0.11:9444 send-proxy-v2 backup track be_node_floor/node1
    server lastresort_node2 10.0.0.12:9444 send-proxy-v2 backup track be_node_floor/node2

backend watch_example
    # no traffic: PHP through the site's own TLS port; alert when DOWN while the node's traffic server is UP
    default-server inter 10s fastinter 5s downinter 10s fall 3 rise 2
    timeout check 10s
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com hdr User-Agent haproxy-check
    http-check expect status 200
    server node1 10.0.0.11:9444 check check-send-proxy check-ssl check-sni www.example.com check-alpn http/1.1 verify none
    server node2 10.0.0.12:9444 check check-send-proxy check-ssl check-sni www.example.com check-alpn http/1.1 verify none
    server node3 10.0.0.13:9444 check check-send-proxy check-ssl check-sni www.example.com check-alpn http/1.1 verify none

backend be_node_floor
    # no traffic: a TCP connect (with the PROXY header) to each node's nginx
    default-server inter 3s fastinter 1s downinter 3s fall 3 rise 2
    server node1 10.0.0.11:9081 check check-send-proxy
    server node2 10.0.0.12:9081 check check-send-proxy

backend be_closed
    tcp-request content reject

# ---- UDP 443: HTTP/3 ends here and goes on over verified TLS to the same node port
frontend fe_h3
    mode http
    option httplog
    bind quic4@203.0.113.10:443 ssl crt-list /etc/haproxy/h3/crt-list alpn h3
    bind quic6@[2001:db8::10]:443 ssl crt-list /etc/haproxy/h3/crt-list alpn h3
    http-response set-header alt-svc "h3=\":443\"; ma=86400"
    use_backend h3_example if { req.hdr(host),field(1,:),lower -m str www.example.com } || { req.hdr(host),field(1,:),lower -m str example.com }

backend h3_example
    mode http
    option redispatch
    retries 3
    server node1 10.0.0.11:9444 send-proxy-v2 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) weight 100 track be_example_https/node1
    server node2 10.0.0.12:9444 send-proxy-v2 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) weight 100 track be_example_https/node2
    server node3 10.0.0.13:9444 send-proxy-v2 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) weight 30 track be_example_https/node3

listen stats_local
    mode http
    bind 127.0.0.1:8404
    stats enable
    stats uri /stats
    stats refresh 10s
```

nginx on each node (here node 1), in its own instance or as part of the node's nginx:

```nginx
http {
    set_real_ip_from 10.0.0.5;
    real_ip_header   proxy_protocol;
    map $realip_remote_addr $from_lb { 10.0.0.5 1; default 0; }

    # names nobody configured: closed
    server { listen 10.0.0.11:9444 ssl proxy_protocol default_server; ssl_reject_handshake on; }
    server { listen 10.0.0.11:9081 proxy_protocol default_server; return 444; }

    # the load balancer's node check, answered by nginx itself, never cached
    server {
        listen 10.0.0.11:9081 proxy_protocol;
        server_name lb-health.invalid;
        access_log off;
        location = /lb-health.txt { add_header Cache-Control "no-store" always; return 200 "lb-health\n"; }
        location / { return 404; }
    }

    server {
        listen 10.0.0.11:9444 ssl proxy_protocol;
        http2 on;
        server_name www.example.com example.com;
        ssl_certificate     /etc/ssl/example/fullchain.pem;
        ssl_certificate_key /etc/ssl/example/key.pem;
        ssl_session_ticket_key /etc/nginx/tickets/current.key;
        ssl_session_ticket_key /etc/nginx/tickets/previous.key;
        if ($from_lb = 0) { return 403; }
        add_header Alt-Svc 'h3=":443"; ma=86400' always;
        location / {
            proxy_pass http://127.0.0.1:8088;               # Velocity; or the PHP-FPM site of the node
            proxy_http_version 1.1;
            proxy_set_header Connection        "";
            proxy_set_header Host              $host;
            proxy_set_header X-Forwarded-For   $remote_addr;
            proxy_set_header X-Real-IP         $remote_addr;
            proxy_set_header X-Forwarded-Proto https;
        }
    }

    server {
        listen 10.0.0.11:9081 proxy_protocol;
        server_name www.example.com example.com;
        if ($from_lb = 0) { return 403; }
        location / { return 301 https://$host$request_uri; }
    }
}
```

- Velocity on `127.0.0.1:8088` trusts loopback by default, so it takes the visitor from `X-Forwarded-For` and `https`
  from `X-Forwarded-Proto`; the kernel sees the visitor as `REMOTE_ADDR` and needs no setting for the address.
- The agent on port 9777 is reachable from `10.0.0.5` only ([Health checks](health-checks.md#agent-checks-weight-from-the-nodes-cpu)).
- The same certificate is on every node, and HAProxy loads it too for the HTTP/3 front.

## Exponential Platform

Exponential Platform (Nexus or DXP) on two nodes, with one shared Varnish so that a purge reaches one cache for all
nodes. HAProxy sends to Varnish; when Varnish is down, both nodes serve directly (uncached) instead of the site going
down.

```haproxy
# /etc/haproxy/haproxy.cfg - Exponential Platform (Nexus or DXP) on two web nodes behind one shared Varnish.
# HAProxy ends TLS and sends to Varnish (10.0.0.30:6081); Varnish sends to the nodes; a backup path goes
# straight to the nodes when Varnish is down. Symfony trusts HAProxy and Varnish in TRUSTED_PROXIES.

global
    log stdout format short daemon
    maxconn 20000
    user haproxy
    group haproxy
    stats socket /var/lib/haproxy/stats mode 600 level admin
    server-state-file /var/lib/haproxy/server-state
    ssl-default-bind-options ssl-min-ver TLSv1.2

defaults
    mode http
    log global
    option httplog
    option dontlognull
    option dontlog-normal
    load-server-state-from-file global
    timeout connect 5s
    timeout client 120s
    timeout server 120s
    timeout http-request 10s
    timeout http-keep-alive 10s
    timeout check 10s
    retries 3
    option redispatch
    default-server inter 3s fastinter 1s downinter 3s fall 5 rise 2

frontend fe_http
    bind 203.0.113.10:80
    http-request redirect scheme https code 301 unless { path_beg /.well-known/acme-challenge/ }
    default_backend be_platform

frontend fe_https
    bind 203.0.113.10:443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1
    http-request set-header X-Forwarded-Proto https
    http-request set-header X-Forwarded-Port 443
    http-request del-header X-Forwarded-Host     # Symfony does not trust it, and nobody should send it on
    option forwardfor
    # purge requests never come from outside
    http-request deny deny_status 405 if { method PURGE BAN }
    use_backend be_platform if { req.hdr(host),field(1,:),lower -m str www.example.com } || { req.hdr(host),field(1,:),lower -m str admin.example.com }
    default_backend be_unknown

backend be_platform
    # Varnish first; the nodes directly only when Varnish is down (the site stays up, uncached)
    option httpchk
    http-check send meth GET uri /lb-health.txt ver HTTP/1.1 hdr Host www.example.com hdr User-Agent haproxy-check
    http-check expect string "lb-health www.example.com"
    server varnish 10.0.0.30:6081 check
    server node1 10.0.0.11:80 check backup
    server node2 10.0.0.12:80 check backup
    option allbackups                     # both nodes share the load while Varnish is down

backend be_unknown
    http-request deny deny_status 404

listen stats_local
    bind 127.0.0.1:8404
    stats enable
    stats uri /stats
    stats refresh 10s
```

On each node, Symfony trusts HAProxy and Varnish, and sessions and the content cache are shared:

```dotenv
# .env.local (or the server environment) on every node
TRUSTED_PROXIES=127.0.0.1,10.0.0.5,10.0.0.30
HTTPCACHE_PURGE_TYPE=varnish
HTTPCACHE_PURGE_SERVER=http://10.0.0.30:6081
```

- Sessions in one Redis or Valkey for all nodes: on Nexus 1.0.0.x `SESSION_HANDLER_ID=ezplatform.core.session.handler.native_redis`
  with `SESSION_SAVE_PATH=tcp://10.0.0.20:6379` (as the shipped Docker example does); on lines with
  `framework.session.handler_id: null`, PHP's own `session.save_handler = redis` and `session.save_path` in the PHP-FPM
  pool ([Sessions, files and caches](sessions-files-and-caches.md#exponential-platform)).
- The token file `public/lb-health.txt` holds `lb-health www.example.com` and is served by the web server without PHP;
  exclude it from Varnish's cache (`return (pass)` for that URL) so the check reaches the node behind it.
- Lines with a legacy kernel need the same addresses in the legacy `site.ini [HTTPHeaderSettings] TrustedProxies[]`.
- The Varnish configuration for Platform is described in [Varnish: Platform and DXP notes](../varnish/platform-and-dxp-notes.md).

## Applying a configuration

```bash
cp -p /etc/haproxy/haproxy.cfg /etc/haproxy/haproxy.cfg.before-$(date +%Y%m%d-%H%M)   # a dated copy
haproxy -c -f /etc/haproxy/haproxy.cfg.new && mv /etc/haproxy/haproxy.cfg.new /etc/haproxy/haproxy.cfg
echo "show servers state" | socat stdio /var/lib/haproxy/stats > /var/lib/haproxy/server-state
systemctl reload haproxy
echo "show stat" | socat stdio /var/lib/haproxy/stats | cut -d, -f1,2,18 | grep -v -E ',(UP|OPEN|no check)$'
```

Check one site's backends at a time, compare the server states before and after, and keep the dated copy until the
change has proven itself ([Weights, draining and deploys](weights-draining-and-deploys.md#reloading-haproxy-without-losing-anything)).

## Related pages

- [Topologies](topologies.md)
- [TLS passthrough or termination](tls-passthrough-or-termination.md)
- [Velocity protocols](../../bc/6.0/velocity-protocols.md)
- [Varnish in front of Exponential](../varnish/README.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
