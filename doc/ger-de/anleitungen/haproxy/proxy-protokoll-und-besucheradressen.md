---
title: Das PROXY-Protokoll und die Adresse des Besuchers hinter HAProxy
audience: admin, hosting, developer
summary: Wie die echte Adresse des Besuchers und das Schema https von HAProxy zu Exponential gelangen - das PROXY-Protokoll v2 zu nginx (real_ip_header proxy_protocol) und Apache (RemoteIPProxyProtocol), X-Forwarded-For und X-Forwarded-Proto im HTTP-Modus, TrustedProxies[] und ClientIpByCustomHTTPHeader des Kernels, die eigene Liste vertrauenswürdiger Proxys von Velocity, CF-Connecting-IP von Cloudflare hinter HAProxy, TRUSTED_PROXIES von Exponential Platform und wie Sie es nachweisen.
keywords: PROXY-Protokoll, send-proxy-v2, send-proxy, proxy_protocol, set_real_ip_from, real_ip_header, realip, mod_remoteip, RemoteIPProxyProtocol, RemoteIPHeader, RemoteIPInternalProxy, X-Forwarded-For, X-Forwarded-Proto, option forwardfor, TrustedProxies, ClientIpByCustomHTTPHeader, Q.webserver.proxy.trusted, velocity.ini, CF-Connecting-IP, Cloudflare-Bereiche, TRUSTED_PROXIES, framework.trusted_proxies, REMOTE_ADDR, Request Shield, Audit-Log, Besucheradresse, PROXY protocol, Cloudflare ranges, request shield, audit log, client address
type: guide
---
# Das PROXY-Protokoll und die Adresse des Besuchers

[HAProxy-Anleitung](README.md) · Zurück: [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md) · Weiter: [Zustandsprüfungen](zustandspruefungen.md)

## Inhalt

1. [Warum es wichtig ist](#warum-es-wichtig-ist)
2. [Zwei Wege, die Adresse zu tragen](#zwei-wege-die-adresse-zu-tragen)
3. [Das PROXY-Protokoll zu nginx](#das-proxy-protokoll-zu-nginx)
4. [Das PROXY-Protokoll zu Apache](#das-proxy-protokoll-zu-apache)
5. [X-Forwarded-For im HTTP-Modus](#x-forwarded-for-im-http-modus)
6. [Die vertrauenswürdigen Proxys des Kernels](#die-vertrauenswürdigen-proxys-des-kernels)
7. [Velocity hinter HAProxy](#velocity-hinter-haproxy)
8. [Hinter Cloudflare](#hinter-cloudflare)
9. [Exponential Platform](#exponential-platform)
10. [Der Nachweis](#der-nachweis)

## Warum es wichtig ist

Hinter einem Load Balancer kommt jede Verbindung zu einem Web-Knoten vom Load Balancer. Wenn die Adresse des Besuchers
nicht mitgetragen und geglaubt wird, sieht Exponential einen einzigen Besucher für alle, und das bricht:

- die Regeln und Grenzen pro Client des Request Shields und die Verbindungsgrenzen des Webservers;
- die Anmeldesperre und `[UserSettings] TrustedIPList`, `DebugByIP`, Anfrageregeln nach Netz;
- das Audit-Log, das Einwilligungsprotokoll der E-Mail-Einstellungen und die Zugriffslogs;
- die Erkennung von `https`, wenn TLS auf dem Load Balancer endet: Links, Weiterleitungen und `Secure`-Cookies.

Die Regel ist auf jeder Ebene dieselbe: **Glauben Sie Adresse oder Schema nur dem Proxy direkt vor Ihnen**, nie dem,
der sich gerade verbindet.

## Zwei Wege, die Adresse zu tragen

| | PROXY-Protokoll (`send-proxy-v2`) | Header `X-Forwarded-For` |
|---|---|---|
| HAProxy-Modus | TCP oder HTTP | nur HTTP |
| Was es trägt | Quell- und Zieladresse und Port, vor dem ersten Byte von TLS oder HTTP | die Client-Adresse, an einen Header angehängt |
| Wer es liest | der Webserver (nginx, Apache 2.4.31+, HAProxy selbst); Velocity nimmt es auf seinem eigenen Listener nicht an | das Real-IP-Modul des Webservers oder der Kernel (`ClientIpByCustomHTTPHeader`) |
| Eine Abweichung | ein Port, der es erwartet, weist Anfragen ohne es ab und umgekehrt (siehe [Fehlersuche](fehlersuche-und-checkliste.md)) | stillschweigend falsche Adressen |

Verwenden Sie beim Durchreichen von TLS das PROXY-Protokoll (dort ist es der einzige Weg). Beim Beenden funktioniert
beides; der Header ist einfacher, wenn auf dem Knoten Velocity direkt läuft.

## Das PROXY-Protokoll zu nginx

HAProxy:

```haproxy
backend be_example_https
    mode tcp
    server node1 10.0.0.11:9444 send-proxy-v2 check check-send-proxy check-ssl verify none
```

nginx auf dem Knoten, ein Port, der PROXY erwartet und es nur vom Load Balancer glaubt:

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

- `$remote_addr` ist der Besucher, sobald `real_ip_header proxy_protocol` gegriffen hat; `$proxy_protocol_addr` ist
  immer die Adresse aus dem PROXY-Header; `$realip_remote_addr` ist die Gegenstelle, die sich wirklich verbunden hat
  (der Load Balancer).
- Weisen Sie auf diesem Port alle anderen ab: eine Firewall-Regel, die nur den Load Balancer zulässt, und in nginx eine
  Prüfung von `$realip_remote_addr`. Die Produktivknoten antworten jeder Gegenstelle, die nicht der Load Balancer ist,
  mit `403` (`map $realip_remote_addr $from_lb { 10.0.0.5 1; default 0; }` und `if ($from_lb = 0) { return 403; }`).
- Ein `default_server` auf demselben Port, der den Namen nicht kennt, sollte die Verbindung schließen
  (`ssl_reject_handshake on;` für TLS, `return 444;` für einfaches HTTP), damit ein unbekannter Name nie eine Website
  erreicht.
- Mit PHP-FPM hinter diesem nginx gibt `fastcgi_param REMOTE_ADDR $remote_addr;` (die Voreinstellung in
  `fastcgi_params`) PHP den Besucher direkt; der Kernel braucht dann überhaupt keinen weitergeleiteten Header.

## Das PROXY-Protokoll zu Apache

Apache 2.4.31 und neuer liest das PROXY-Protokoll in `mod_remoteip`:

```apache
RemoteIPProxyProtocol On
RemoteIPProxyProtocolExceptions 127.0.0.1
```

`REMOTE_ADDR` ist dann für PHP der Besucher, und der Kernel braucht keine Einstellung. `RemoteIPProxyProtocol On` gilt
für die ganze Listen-Adresse des virtuellen Hosts: Jede Verbindung dorthin muss mit einem PROXY-Header beginnen. Für
den HTTP-Modus (`X-Forwarded-For`) verwenden Sie stattdessen `RemoteIPHeader X-Forwarded-For` mit
`RemoteIPInternalProxy 10.0.0.5`.

## X-Forwarded-For im HTTP-Modus

```haproxy
frontend fe_https
    mode http
    option forwardfor
    http-request set-header X-Forwarded-Proto https
    http-request set-header X-Forwarded-Port 443
```

`option forwardfor` hängt die sich verbindende Adresse an `X-Forwarded-For` an (`option forwardfor except 127.0.0.0/8`
lässt lokale Gegenstellen aus). Um zu verwerfen, was ein Besucher geschickt hat, und die Liste neu zu beginnen,
löschen Sie den Header vorher: `http-request del-header X-Forwarded-For`, danach `option forwardfor`; hinter einem
weiteren Proxy (Cloudflare) behalten Sie ihn und vertrauen auch diesem Proxy.

## Die vertrauenswürdigen Proxys des Kernels

Wenn das PHP des Web-Knotens den Load Balancer (oder einen lokalen Proxy) als Gegenstelle sieht, entscheidet der Kernel
nach `site.ini [HTTPHeaderSettings]` ([Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)):

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
TrustedProxies[]=10.0.0.5
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

- `X-Forwarded-Proto`, `X-Forwarded-Port`, `X-Forwarded-Host`, `X-Forwarded-Server` und der Adress-Header zählen nur,
  wenn `REMOTE_ADDR` in der Liste steht. Die voreingestellte Liste ist `127.0.0.1` und `::1`, also ist ein Proxy auf
  derselben Maschine von Haus aus vertrauenswürdig und einer auf einer anderen Maschine nicht.
- `X-Forwarded-For` wird **von rechts** gelesen: Vertrauenswürdige Proxys werden übersprungen, und die erste Adresse,
  die keiner ist, ist der Besucher. Anhängen (`option forwardfor`, nginx `$proxy_add_x_forwarded_for`) ist daher sicher.
- Einträge sind Adressen oder Bereiche (`10.0.0.0/24`, `2001:db8::/32`); Host-Namen werden nicht aufgelöst. Ein
  Kommentar gehört in eine eigene Zeile.
- Stellt der Webserver den Besucher bereits wieder her (PROXY-Protokoll, `realip`, `mod_remoteip`), ist
  `REMOTE_ADDR` der Besucher und `ClientIpByCustomHTTPHeader` kann `false` bleiben. Sorgen Sie trotzdem dafür, dass
  `X-Forwarded-Proto` PHP von einer vertrauenswürdigen Gegenstelle erreicht, wenn TLS vor PHP endet.

## Velocity hinter HAProxy

Velocity ermittelt die Adresse des Besuchers selbst, bevor der Kernel läuft, aus seiner eigenen Liste: `velocity.ini
[ServerSettings] TrustedProxies[]` (`Q.webserver.proxy.trusted` der Engine, voreingestellt `127.0.0.1` und `::1`). Es
gibt den Besucher dann als `REMOTE_ADDR` an die Anwendung weiter, sodass die Liste des Kernels für die Adresse keine
Rolle spielt.

- **HAProxy im HTTP-Modus direkt zu Velocity:** Tragen Sie die Adresse von HAProxy in die `TrustedProxies[]` von
  Velocity ein; Velocity glaubt ihm `X-Forwarded-For` und, ab Engine 0.0.4.44, `X-Forwarded-Proto: https` und setzt
  `HTTPS=on`. Der eigene Listener von Velocity nimmt das PROXY-Protokoll nicht an: Verwenden Sie kein `send-proxy-v2`
  auf einer Server-Zeile, die auf den Port von Velocity zeigt.
- **HAProxy zu nginx (PROXY-Protokoll), nginx zu Velocity auf Loopback:** nginx stellt den Besucher wieder her und gibt
  `X-Forwarded-For $remote_addr` und `X-Forwarded-Proto https` weiter; Loopback steht in der voreingestellten Liste
  von Velocity. Das ist die Form im Produktivbetrieb.
- Geben Sie den ursprünglichen `Host` weiter (`proxy_set_header Host $host`); Velocity verwendet `X-Forwarded-Host`
  von der Adresse des Besuchers nicht.

## Hinter Cloudflare

Mit Cloudflare vor HAProxy ist die PROXY-Adresse (oder im HTTP-Modus die sich verbindende Adresse) eine Edge-Adresse
von Cloudflare. Cloudflare nennt den Besucher in `CF-Connecting-IP`; glauben Sie ihm **nur**, wenn die Verbindung aus
den veröffentlichten Bereichen von Cloudflare kommt:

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

`geo` liest hier `$remote_addr`, also nach `real_ip_header proxy_protocol` die PROXY-Adresse (die Edge). Prüfen Sie,
dass der Header genau eine gültige Adresse enthält, bevor Sie ihn verwenden; ein Header mit zusätzlichen Zeichen darf
keine Felder in einer Map oder einem Log-Format verschieben können. Im HTTP-Modus kann HAProxy dasselbe mit einer
ACL-Datei der Bereiche von Cloudflare tun:

```haproxy
acl from_cf src -f /etc/haproxy/cloudflare-ranges.txt
http-request set-header X-Forwarded-For %[req.hdr(CF-Connecting-IP)] if from_cf { req.hdr(CF-Connecting-IP) -m found }
```

Auf der Seite des Kernels tragen Sie die Bereiche von Cloudflare in `TrustedProxies[]` ein und setzen
`ClientIpByCustomHTTPHeader=CF-Connecting-IP` nur, wenn PHP selbst Cloudflare als Gegenstelle sieht; haben nginx oder
HAProxy den Besucher bereits wiederhergestellt, sieht PHP den Besucher und mehr ist nicht nötig.

## Exponential Platform

Exponential Platform entscheidet in Symfony. Auf den Linien mit der Einstellung (Nexus-Zweigspitzen, `v1.1.0.8`,
`v1.2.0.1`, `1.3.0.6` und neuer sowie die `.env` des DXP-Skeletons) liest das Framework `TRUSTED_PROXIES`:

```dotenv
# .env.local or the server environment
TRUSTED_PROXIES=127.0.0.1,10.0.0.5
```

```yaml
framework:
    trusted_proxies: '%env(default::TRUSTED_PROXIES)%'
    trusted_headers: ['x-forwarded-for', 'x-forwarded-proto', 'x-forwarded-port']
```

- `X-Forwarded-Host` ist absichtlich nicht vertrauenswürdig (es würde einem Client erlauben, den Host-Namen zu wählen,
  der für die Zuordnung des Siteaccess und für absolute URLs verwendet wird). HAProxy sollte den ursprünglichen `Host`
  weitergeben.
- Die Linie 1.0.0.x (Symfony 3.4) liest `SYMFONY_TRUSTED_PROXIES` in `web/app.php`; `TRUST_REMOTE` vertraut jeder
  Gegenstelle und ist nur sicher, wenn nichts außer dem Proxy PHP erreichen kann.
- Linien, die auch den Legacy-Kernel ausführen, brauchen dieselbe Liste in `site.ini [HTTPHeaderSettings]
  TrustedProxies[]`, und die Liste von Velocity, wenn Velocity die Website ausliefert. Konfigurieren Sie jede Ebene im
  Weg der Anfrage mit derselben Liste.

## Der Nachweis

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

In der Administration zeigt die Prüfung „Steht meine Adresse auf der Liste?" der Debug-Leiste `REMOTE_ADDR` und ob der
Proxy-Header gelesen wurde; das Log des Request Shields zeigt die Adresse, die er beurteilt hat.

## Verwandte Seiten

- [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)
- [Velocity-Protokolle](../../bc/6.0/velocity-protokolle.md)
- [Cloudflare: DNS, Proxy und SSL/TLS](../cloudflare/dns-proxy-und-tls.md)
- [Varnish: TLS-Terminierung und weitergeleitete Header](../varnish/tls-terminierung-und-weitergeleitete-header.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
