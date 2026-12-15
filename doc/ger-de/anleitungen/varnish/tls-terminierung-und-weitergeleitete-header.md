---
title: TLS-Terminierung und weitergeleitete Header mit Varnish
audience: admin, hosting
summary: Varnish spricht selbst kein HTTPS - stellen Sie nginx, HAProxy, hitch oder einen Load Balancer davor, setzen Sie dort X-Forwarded-Proto, lassen Sie Varnish X-Forwarded-For ergänzen, vertrauen Sie den Proxys in site.ini [HTTPHeaderSettings] TrustedProxies[] (oder Q.webserver.proxy.trusted für Velocity) und prüfen Sie, dass ein Besucher das Schema nicht fälschen kann.
keywords: TLS, HTTPS, TLS-Terminierung, hitch, HAProxy, nginx, Load Balancer, PROXY-Protokoll, X-Forwarded-Proto, X-Forwarded-For, X-Forwarded-Host, TrustedProxies, ClientIpByCustomHTTPHeader, Q.webserver.proxy.trusted, Weiterleitungsschleife, http2, Port 443, TLS termination, redirect loop, port 443
type: guide
---
# TLS-Terminierung und weitergeleitete Header

[Varnish-Anleitung](README.md) · Zurück: [Grace und veraltete Inhalte](grace-und-veraltete-inhalte.md) · Weiter: [Testen](testen-mit-curl-varnishlog-varnishstat.md)

Varnish Cache spricht kein HTTPS. Der übliche Aufbau:

```
visitor --HTTPS--> TLS terminator :443 --HTTP--> Varnish :80 --HTTP--> web server 127.0.0.1:8080
```

## Inhalt

1. [Der TLS-Terminator](#der-tls-terminator)
2. [Was Varnish ergänzt](#was-varnish-ergänzt)
3. [Der Kette vertrauen](#der-kette-vertrauen)
4. [Prüfungen](#prüfungen)

## Der TLS-Terminator

Er muss `X-Forwarded-Proto` **setzen** (nie den eines Besuchers weiterreichen) und den ursprünglichen `Host` senden.
nginx:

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

HAProxy: `http-request set-header X-Forwarded-Proto https` im HTTPS-Frontend; hitch: `write-proxy-v2 = on`, wobei
Varnish mit `-a :8443,PROXY` lauscht. Setzen Sie dann `X-Forwarded-Proto` in der VCL anhand des PROXY-Ports
(`if (std.port(server.ip) == 8443) { set req.http.X-Forwarded-Proto = "https"; }`).

Einfache HTTP-Anfragen an Varnishs `:80` tragen kein `X-Forwarded-Proto`; die Referenz-VCL setzt für sie `http`. Ein
Besucher, der `:80` direkt erreicht und `X-Forwarded-Proto: https` sendet, würde geglaubt: Leiten Sie am Terminator
jedes HTTP auf HTTPS um und geben Sie den Port von Varnish nicht ins Internet frei, oder entfernen Sie den Header in
`vcl_recv` für Anfragen, die nicht vom Terminator kommen.

## Was Varnish ergänzt

Varnish hängt die Adresse des Clients von sich aus an `X-Forwarded-For` an. `Host` und `X-Forwarded-Proto` lässt es so,
wie sie ankommen. Die Referenz-VCL macht das Schema zum Teil des Cache-Schlüssels (`vcl_hash`).

## Der Kette vertrauen

Der Kernel glaubt weitergeleiteten Headern nur von vertrauenswürdigen Gegenstellen. Die Gegenstelle des Webservers ist
Varnish:

| Webserver hinter Varnish | Liste | Standard |
|---|---|---|
| Apache oder nginx mit PHP-FPM | `site.ini [HTTPHeaderSettings] TrustedProxies[]` | `127.0.0.1`, `::1` |
| Velocity | `Q.webserver.proxy.trusted` | `127.0.0.1`, `::1` |

Varnish auf einem anderen Rechner:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
TrustedProxies[]
TrustedProxies[]=127.0.0.1
TrustedProxies[]=::1
TrustedProxies[]=10.0.0.21
ClientIpByCustomHTTPHeader=X-Forwarded-For
```

Der Kernel liest `X-Forwarded-For` von rechts und überspringt vertrauenswürdige Adressen. So wird die Adresse des
Besuchers auch mit Terminator und Varnish in der Kette gefunden, solange beiden vertraut wird. Einzelheiten:
[Weitergeleiteten Headern wird nur von konfigurierten Proxys vertraut](../../bc/6.0/vertrauenswuerdige-proxys.md).

## Prüfungen

```bash
# through the chain: absolute links and redirects use https
curl -s https://www.example.com/ | grep -o 'https://www.example.com[^"]*' | head -3
# directly at the backend, a forged header must change nothing
curl -s -o /dev/null -w '%{redirect_url}\n' -H 'X-Forwarded-Proto: https' -H 'Host: www.example.com' \
  http://127.0.0.1:8080/user/logout
```

| Symptom | Ursache |
|---|---|
| Weiterleitungsschleife nach dem Wechsel auf HTTPS | der Terminator sendet kein `X-Forwarded-Proto`, oder Varnish wird nicht vertraut |
| jeder Besucher hat die Adresse `127.0.0.1` | `ClientIpByCustomHTTPHeader` unter PHP-FPM nicht gesetzt |
| `http://`-Links in Seiten, die über HTTPS kommen | wie in der ersten Zeile; danach leeren, die falschen Kopien liegen im Cache |

## Verwandte Seiten

- [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md)
- [Sicherheit](sicherheit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
