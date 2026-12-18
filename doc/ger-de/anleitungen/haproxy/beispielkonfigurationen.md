---
title: Beispielkonfigurationen von HAProxy für Exponential und Exponential Platform
audience: admin, hosting, developer
summary: Drei vollständige, kommentierte haproxy.cfg-Dateien, geprüft mit haproxy -c - Exponential 6.x auf zwei Knoten mit auf HAProxy beendetem TLS, mehrere Exponential-Websites auf drei Knoten mit SNI-Durchreichen, PROXY-Protokoll, Agent-Gewichten, Last-Resort-Servern und einem HTTP/3-Frontend (die produktive Form), und Exponential Platform hinter HAProxy und einem gemeinsamen Varnish - jeweils mit den passenden Einstellungen für nginx, Exponential oder Symfony auf den Knoten.
keywords: Beispiel, Konfiguration, TLS beenden, SNI-Durchreichen, PROXY-Protokoll, Last Resort, haproxy.cfg, example, configuration, Exponential, Exponential Platform, Nexus, DXP, TLS termination, SNI passthrough, PROXY protocol, send-proxy-v2, HTTP/3, QUIC, agent-check, last resort, backup, track, stick-table, Varnish, TRUSTED_PROXIES, TrustedProxies, nginx proxy_protocol, set_real_ip_from, haproxy -c
type: guide
---
# Beispielkonfigurationen

[HAProxy-Anleitung](README.md) · Zurück: [Sicherheit, Logs und Überwachung](sicherheit-logs-und-ueberwachung.md) · Weiter: [Fehlersuche und Checkliste](fehlersuche-und-checkliste.md)

Jede der folgenden Konfigurationen wurde mit `haproxy -c` auf HAProxy 3.4 geprüft (die HTTP/3-Konfiguration auf einem
Build mit QUIC). Ersetzen Sie die Dokumentationsadressen (`203.0.113.10`, `2001:db8::10`, `10.0.0.x`) und Namen
(`www.example.com`) durch Ihre eigenen und prüfen Sie erneut, bevor Sie neu laden.

## Inhalt

1. [Exponential: zwei Knoten, TLS auf HAProxy beendet](#exponential-zwei-knoten-tls-auf-haproxy-beendet)
2. [Exponential: mehrere Websites, SNI-Durchreichen, PROXY-Protokoll und HTTP/3](#exponential-mehrere-websites-sni-durchreichen-proxy-protokoll-und-http3)
3. [Exponential Platform](#exponential-platform)
4. [Eine Konfiguration anwenden](#eine-konfiguration-anwenden)

## Exponential: zwei Knoten, TLS auf HAProxy beendet

Die einfachste vollständige Einrichtung: HAProxy hält die Zertifikate, spricht HTTP/1.1 mit den Knoten in einem
privaten Netz, setzt das Schema, hängt die Client-Adresse an und prüft die Health-Route der Content-API.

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

Auf jedem Knoten vertraut die Website dem Load Balancer und schaltet die Health-Route ein:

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

Lauscht Velocity direkt auf Port 80 des Knotens, tragen Sie `10.0.0.5` auch in `velocity.ini [ServerSettings]
TrustedProxies[]` ein ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)). Gespeicherte
Dateien kommen in den DFS-Cluster ([Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md#gespeicherte-dateien-der-dfs-cluster)).

## Exponential: mehrere Websites, SNI-Durchreichen, PROXY-Protokoll und HTTP/3

Die Form des produktiven Load Balancers hinter dieser Anleitung: TCP 443 per SNI durchgereicht, Port 80 nach `Host`
geroutet, ohne den TCP-Modus zu verlassen, das PROXY-Protokoll zu einem nginx auf jedem Knoten, der es nur vom Load
Balancer annimmt, eine lastunabhängige Knotenprüfung, die über den Verkehr entscheidet, PHP getrennt beobachtet,
CPU-Agent-Gewichte, Last-Resort-Server auf einer TCP-Untergrenze und ein HTTP/3-Frontend, dessen Server ihren
TCP-Zwillingen folgen. Fügen Sie je Website ein Paar `use_backend`-Zeilen und ein Backend-Paar (`be_<site>_http`,
`be_<site>_https`, `h3_<site>`) hinzu.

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

nginx auf jedem Knoten (hier Knoten 1), in einer eigenen Instanz oder als Teil des nginx des Knotens:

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

- Velocity auf `127.0.0.1:8088` vertraut Loopback standardmäßig, übernimmt also den Besucher aus `X-Forwarded-For` und
  `https` aus `X-Forwarded-Proto`; der Kernel sieht den Besucher als `REMOTE_ADDR` und braucht für die Adresse keine
  Einstellung.
- Der Agent auf Port 9777 ist nur von `10.0.0.5` aus erreichbar ([Zustandsprüfungen](zustandspruefungen.md)).
- Auf jedem Knoten liegt dasselbe Zertifikat, und HAProxy lädt es für das HTTP/3-Frontend ebenfalls.

## Exponential Platform

Exponential Platform (Nexus oder DXP) auf zwei Knoten, mit einem gemeinsamen Varnish, damit eine Leerung einen Cache
für alle Knoten erreicht. HAProxy schickt an Varnish; ist Varnish ausgefallen, dienen beide Knoten direkt (ohne Cache),
statt dass die Website ausfällt.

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

Auf jedem Knoten vertraut Symfony HAProxy und Varnish, und Sitzungen sowie der Inhalts-Cache sind geteilt:

```dotenv
# .env.local (or the server environment) on every node
TRUSTED_PROXIES=127.0.0.1,10.0.0.5,10.0.0.30
HTTPCACHE_PURGE_TYPE=varnish
HTTPCACHE_PURGE_SERVER=http://10.0.0.30:6081
```

- Sitzungen in einem Redis oder Valkey für alle Knoten: auf Nexus 1.0.0.x
  `SESSION_HANDLER_ID=ezplatform.core.session.handler.native_redis` mit `SESSION_SAVE_PATH=tcp://10.0.0.20:6379` (wie
  es das mitgelieferte Docker-Beispiel tut); auf Linien mit `framework.session.handler_id: null` die eigenen
  Einstellungen `session.save_handler = redis` und `session.save_path` von PHP im PHP-FPM-Pool
  ([Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md#exponential-platform)).
- Die Token-Datei `public/lb-health.txt` enthält `lb-health www.example.com` und wird vom Webserver ohne PHP
  ausgeliefert; nehmen Sie sie vom Cache in Varnish aus (`return (pass)` für diese URL), damit die Prüfung den Knoten
  dahinter erreicht.
- Linien mit einem Legacy-Kernel brauchen dieselben Adressen in `site.ini [HTTPHeaderSettings] TrustedProxies[]` des
  Legacy-Teils.
- Die Varnish-Konfiguration für Platform beschreibt [Varnish: Hinweise zu Platform und DXP](../varnish/hinweise-zu-platform-und-dxp.md).

## Eine Konfiguration anwenden

```bash
cp -p /etc/haproxy/haproxy.cfg /etc/haproxy/haproxy.cfg.before-$(date +%Y%m%d-%H%M)   # a dated copy
haproxy -c -f /etc/haproxy/haproxy.cfg.new && mv /etc/haproxy/haproxy.cfg.new /etc/haproxy/haproxy.cfg
echo "show servers state" | socat stdio /var/lib/haproxy/stats > /var/lib/haproxy/server-state
systemctl reload haproxy
echo "show stat" | socat stdio /var/lib/haproxy/stats | cut -d, -f1,2,18 | grep -v -E ',(UP|OPEN|no check)$'
```

Prüfen Sie jeweils die Backends einer Website, vergleichen Sie die Serverzustände vorher und nachher, und behalten Sie
die datierte Kopie, bis sich die Änderung bewährt hat
([Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md#haproxy-neu-laden-ohne-etwas-zu-verlieren)).

## Verwandte Seiten

- [Topologien](topologien.md)
- [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md)
- [Velocity-Protokolle](../../bc/6.0/velocity-protokolle.md)
- [Varnish vor Exponential](../varnish/README.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
