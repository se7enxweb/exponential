# Velocity: Protokolle und Funktionen

Lesen Sie diese Seite, um zu erfahren, welche Protokolle Exponential Velocity selbst spricht, welche Ihre Besucher
über einen vorgeschalteten Server erreichen und wie Sie HTTP/2 und HTTP/3 anbieten. Sie beschreibt die Engine `qbix`
(Exponential Velocity 0.0.4.97, die Engine `se7enxweb/exponential-velocity`); die Engines FrankenPHP und `php -S`
folgen am Ende. Die Seite der Engine mit derselben Übersicht: [Protocols and features](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/protocols.md).

## Kurz gesagt

- **HTTP/1.1 und HTTP/2 sind eingebaut.** HTTP/2 wird über TLS per ALPN ausgehandelt, von der eigenen
  HTTP/2-Implementierung der Engine in PHP. Exponential liefert es eingeschaltet aus
  (`velocity.ini [ServerSettings] HTTP2=enabled`).
- **HTTP/3 (QUIC) liefert der vorgeschaltete Server.** Velocity hat keinen QUIC-Listener. Ein CDN oder nginx, HAProxy
  oder Caddy mit QUIC beantwortet Besucher über HTTP/3 und reicht jede Anfrage an Velocity weiter.
- Hinter einem solchen Server lauscht Velocity in der Regel auf `127.0.0.1:<Port>` und spricht mit ihm HTTP/1.1.

## Übersicht

„Eingebaut" heißt: Velocity leistet es auf seinem eigenen Listener. „Über den vorgeschalteten Server" heißt: ein CDN,
ein Load Balancer, nginx, Apache oder LiteSpeed vor Velocity leistet es für den Besucher.

| Funktion | Eingebaut in Velocity | Über den vorgeschalteten Server | Hinweise |
|---|---|---|---|
| HTTP/1.1 (Keep-Alive, Pipelining, Chunked-Bodies) | ja | ja | Keep-Alive standardmäßig 15 s, 100 Anfragen je Verbindung |
| HTTP/1.0 | ja | ja | beantwortet mit `Connection: close` |
| HTTP/2 über TLS (h2, ALPN) | ja | ja | eigene Implementierung (Frames, HPACK, Flusskontrolle, RFC 9113), kein nghttp2; `[ServerSettings] HTTP2` |
| HTTP/2 im Klartext (h2c) | nein | Sache des Servers davor | der Klartext-Port spricht nur HTTP/1.1 |
| HTTP/2 Server Push | nein | Sache des Servers davor | Browser haben Push abgeschafft |
| HTTP/3 / QUIC | nein | ja | siehe [HTTP/3 anbieten](#http3-anbieten) |
| TLS 1.2 und 1.3 | ja | ja | TLS 1.0 und 1.1 werden nicht angeboten |
| SNI, ein Zertifikat je Name | ja | ja | [Velocity: HTTPS und Zertifikate](../../funktionen/6.0/velocity-https-zertifikate.md) |
| Let's Encrypt, selbstsigniertes Ersatzzertifikat, Erneuerung im Betrieb | ja | Sache des Servers davor | dieselbe Seite |
| Wiederaufnahme von TLS-Sitzungen | nein | ja | jede TLS-Verbindung ist ein vollständiger Handshake; ein TLS-Server davor nimmt Sitzungen wieder auf |
| WebSockets | ja (HTTP/1.1) | ja, wenn der Server davor `Upgrade` weiterreicht | WebSockets über HTTP/2 (RFC 8441) werden nicht angeboten |
| Server-Sent Events, gestreamte Antworten | ja | ja, wenn der Server davor nicht puffert | [Gestreamte Antworten](velocity-engines.md#gestreamte-antworten) |
| gzip | ja | ja | Texttypen, `Vary: Accept-Encoding` |
| brotli | ja, mit der PHP-Erweiterung `brotli` | ja | br hat Vorrang vor gzip, wenn der Client es annimmt |
| zstd | nein | Sache des Servers davor | |
| Range-Anfragen (206) | nicht für statische Dateien | ja | statische Dateien gehen vollständig hinaus; die Download-Handler von Exponential beantworten `Range` selbst |
| ETag, 304 | ja | ja | |
| Early Hints (103) | nein | Sache des Servers davor | |
| PROXY-Protokoll | nein | ja | Velocity liest `X-Forwarded-For`/`-Proto`/`-Host` von vertrauenswürdigen Adressen (`Q.webserver.proxy.trusted`) |
| Listener auf einem Unix-Domain-Socket | ja | ja | `Q.webserver.socket` |

## HTTP/3 anbieten

Velocity implementiert HTTP/3 nicht: Es hat keinen UDP-Listener, und PHP bringt keinen QUIC-Stack mit, auf dem sich
einer bauen ließe. Stellen Sie einen Server davor, der QUIC beendet:

- **Ein CDN** wie Cloudflare: HTTP/3 ist dort ein Schalter. Das CDN beantwortet den Besucher über HTTP/3 und verbindet
  sich über HTTP/1.1 oder HTTP/2 mit Ihrem Ursprungsserver.
- **nginx ab 1.25**: `listen 443 quic reuseport;` und `http3 on;` neben `listen 443 ssl;`, `add_header Alt-Svc
  'h3=":443"; ma=86400';` und `proxy_pass http://127.0.0.1:<Velocity-Port>;`.
- **HAProxy mit QUIC** (`USE_QUIC=1`, OpenSSL 3.5 oder quictls): ein Frontend `bind quic4@:443 ssl crt ... alpn h3`
  und der Alt-Svc-Header auf den TCP-Antworten.
- **Caddy**, das HTTP/3 von Haus aus spricht, mit `reverse_proxy 127.0.0.1:<Velocity-Port>`.

Öffnen Sie UDP 443 in der Firewall. Browser versuchen HTTP/3 erst nach einem `Alt-Svc`-Header auf einer HTTPS-Antwort
und fallen auf TCP zurück, wenn QUIC scheitert; senden Sie den Header daher nur für Namen, deren Zertifikat der
QUIC-Server besitzt.

Die Anwendung dahinter sieht über jedes Protokoll dieselbe Anfrage. Tragen Sie die Adressen des vorgeschalteten Servers
in `velocity.ini [ServerSettings] TrustedProxies[]` ein (in der Engine `Q.webserver.proxy.trusted`), damit die Adresse
des Besuchers und `https` bei PHP ankommen.

## Empfohlene Aufstellungen

| Ziel | Aufstellung |
|---|---|
| Ein Server, HTTPS und HTTP/2, nichts davor | der eigene HTTPS-Port von Velocity mit `HTTP2=enabled` |
| HTTP/2 und HTTP/3 für Besucher | ein CDN oder nginx / HAProxy / Caddy mit QUIC, die TLS und QUIC beenden und HTTP/1.1 an Velocity auf Loopback oder einem Unix-Socket weiterreichen |
| Viele Sites auf einem Host (Plesk und ähnliche) | der nginx (oder Apache, LiteSpeed) des Hosts davor mit HTTP/2 und HTTP/3, je Site eine Velocity-Instanz auf `127.0.0.1:<Port>` |

## Die anderen Engines

| | `qbix` (Velocity) | `frankenphp` | `php` |
|---|---|---|---|
| HTTP/1.1 | ja | ja | ja |
| HTTP/2 | ja, über TLS | ja (`protocols h1 h2` im erzeugten Caddyfile, aus `HTTP2`) | nein |
| HTTP/3 | über den vorgeschalteten Server | nicht im erzeugten Caddyfile; über einen Server davor oder ein eigenes Caddyfile | nein |

## Selbst prüfen

```sh
# HTTP/2, von Velocity auf seinem HTTPS-Port ausgehandelt
curl -sk -o /dev/null -w '%{http_version}\n' --http2 https://127.0.0.1:8080/
openssl s_client -connect 127.0.0.1:8080 -alpn h2,http/1.1 </dev/null | grep ALPN

# HTTP/3 über den vorgeschalteten Server: Alt-Svc über TCP, dann eine QUIC-Anfrage
curl -sI https://www.example.com/ | grep -i alt-svc
curl -sI --http3 https://www.example.com/      # ein curl mit HTTP/3
```

## Verwandte Seiten

- [HAProxy vor Exponential](../../anleitungen/haproxy/README.md), mit [HTTP/2 und HTTP/3](../../anleitungen/haproxy/http2-und-http3.md) über eine HAProxy-Front
- [Velocity-Engines](velocity-engines.md)
- [HTTP/2 und das Vorwärmen von Caches](http2-und-cache-vorwaermen.md)
- [Velocity: HTTPS und Zertifikate](../../funktionen/6.0/velocity-https-zertifikate.md)
- [HTTP/2 und Sicherheit](../../spezifikationen/6.0/velocity-http2-und-sicherheit.md)
- [Anwendungsserver](../../hilfe/softwareingenieure/anwendungsserver.md)
