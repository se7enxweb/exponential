---
title: DNS, Proxy und SSL/TLS mit Cloudflare für Exponential
audience: admin, hosting
summary: Eine Exponential-Website hinter den Proxy von Cloudflare stellen - Einträge über den Proxy und nur DNS, SSL/TLS-Modus Full (strict) mit einem Origin-Zertifikat von Cloudflare oder einem öffentlichen, Authenticated Origin Pulls, die echte Adresse des Besuchers über CF-Connecting-IP oder X-Forwarded-For mit TrustedProxies[] oder dem Real-IP-Modul des Webservers, HTTPS aus Sicht des Kernels, HTTP/3 und HSTS.
keywords: Cloudflare, DNS, Proxy, nur DNS, orange Wolke, SSL/TLS, Full (strict), Origin-Zertifikat, Origin CA, Authenticated Origin Pulls, mTLS, CF-Connecting-IP, X-Forwarded-For, X-Forwarded-Proto, CF-Visitor, TrustedProxies, ClientIpByCustomHTTPHeader, mod_remoteip, RemoteIPHeader, real_ip_header, set_real_ip_from, Velocity, HTTP/3, HSTS, Strict-Transport-Security, SecurityHeaders, HSTSMaxAge, proxied, DNS only, origin certificate
type: guide
---
# DNS, Proxy und SSL/TLS

[Cloudflare-Anleitung](README.md) · Weiter: [Seiten am Edge cachen](seiten-am-edge-cachen.md)

## Inhalt

1. [Über den Proxy oder nur DNS](#über-den-proxy-oder-nur-dns)
2. [SSL/TLS: Full (strict)](#ssltls-full-strict)
3. [Authenticated Origin Pulls](#authenticated-origin-pulls)
4. [Die echte Adresse des Besuchers](#die-echte-adresse-des-besuchers)
5. [HTTPS aus Sicht des Kernels](#https-aus-sicht-des-kernels)
6. [HTTP/3 und HSTS](#http3-und-hsts)
7. [Den Ursprung abschotten](#den-ursprung-abschotten)
8. [Prüfen](#prüfen)

## Über den Proxy oder nur DNS

| Eintrag | Über den Proxy? | Warum |
|---|---|---|
| Die Namen der Website (`www`, die Apex-Domain, ein eigener Admin-Host) | über den Proxy | Cloudflare beendet TLS, speichert, filtert; die Adresse des Ursprungs bleibt verborgen |
| `MX`, Namen der Mailserver, `TXT`-Einträge für `SPF`/`DKIM`/`DMARC` | nur DNS | Mail läuft nicht durch den HTTP-Proxy von Cloudflare |
| Ein Name für SSH, die Datenbank, der private Name eines Cluster-Knotens | nur DNS oder gar kein öffentlicher Eintrag | kein HTTP-Verkehr; besser über ein VPN oder einen [Tunnel](sicherheit.md#cloudflare-tunnel-statt-offener-ports) erreichbar |
| Ein Name, der den Ursprung direkt erreichen muss (eine ACME-HTTP-01-Prüfung, ein Monitor, der am Edge vorbei muss) | nur DNS, auf einem eigenen Namen | der Edge würde sonst antworten oder sperren |

Cloudflare leitet HTTP nur auf einer festen Reihe von Ports weiter (darunter 80 und 443). Eine Website, die Exponential
Velocity auf einem anderen Port ausliefert, muss auf einem dieser Ports veröffentlicht werden oder hinter Apache oder
nginx auf 443 stehen.

## SSL/TLS: Full (strict)

Verwenden Sie den Verschlüsselungsmodus **Full (strict)**: Cloudflare verbindet sich per HTTPS mit dem Ursprung und
prüft dessen Zertifikat. "Flexible" spricht unverschlüsseltes HTTP mit dem Ursprung; der Kernel baut dann Links und
Weiterleitungen mit `http://`, sofern er `X-Forwarded-Proto` nicht vertraut, und eine Weiterleitung von HTTP auf HTTPS
am Ursprung läuft im Kreis.

Das Zertifikat des Ursprungs kann sein:

- **Ein Origin-CA-Zertifikat von Cloudflare.** Lange gültig, kostenlos, nur von Cloudflare als vertrauenswürdig
  anerkannt. Installieren Sie es wie jede Zertifikatsdatei: Apache `SSLCertificateFile`/`SSLCertificateKeyFile`, nginx
  `ssl_certificate`/`ssl_certificate_key` oder der Modus "eigene Zertifikatsdateien" von Velocity
  ([HTTPS-Zertifikate in Velocity](../../hilfe/hosting/server/https-zertifikate-in-velocity.md)). Ein Besucher, der den
  Ursprung direkt erreicht, erhält eine Zertifikatswarnung: ein Grund mehr, [den Ursprung abzuschotten](#den-ursprung-abschotten).
- **Ein öffentliches Zertifikat** (Let's Encrypt über das Hosting-Panel, der ACME-Client von Velocity). Hinter dem Proxy
  muss eine HTTP-01-Prüfung den Ursprung auf Port 80 erreichen; verwenden Sie `dns-01` (Velocity unterstützt es mit
  einem Hook-Programm) oder ein Zertifikat aus dem Panel, wenn das nicht der Fall ist.

## Authenticated Origin Pulls

Mit Authenticated Origin Pulls legt Cloudflare dem Ursprung ein Client-Zertifikat vor, und der Ursprung lehnt jede
TLS-Verbindung ohne dieses ab, sodass nur Cloudflare mit ihm sprechen kann.

- **Apache:** `SSLVerifyClient require` mit `SSLCACertificateFile` auf die Origin-Pull-CA von Cloudflare.
- **nginx:** `ssl_client_certificate` mit dieser CA und `ssl_verify_client on;`.
- **Velocity**, das TLS selbst beendet: Lassen Sie in der Firewall nur die Adressbereiche von Cloudflare zu, oder
  stellen Sie Apache, nginx oder HAProxy mit Prüfung des Client-Zertifikats davor.

Das ist eine TLS-Einstellung des Webservers; Exponential selbst braucht dafür nichts.

## Die echte Adresse des Besuchers

Hinter Cloudflare kommt jede Verbindung von einer Adresse von Cloudflare. Der Kernel liest die Adresse des Besuchers
**nur** dann aus einem Header, wenn die Verbindung von einem vertrauenswürdigen Proxy kommt
(`site.ini [HTTPHeaderSettings] TrustedProxies[]`,
[Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)). Wählen Sie **einen**
von zwei Wegen:

**A. Der Webserver ermittelt die Adresse** (empfohlen, wenn Sie Apache oder nginx betreiben). `REMOTE_ADDR` ist dann
die Adresse des Besuchers, und der Kernel, der Request Shield und die Logs sehen sie ohne jede Einstellung:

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

**B. Der Kernel ermittelt die Adresse** (PHP-FPM ohne Real-IP-Modul, Shared Hosting):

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

- `CF-Connecting-IP` (eine Adresse) funktioniert ebenfalls als `ClientIpByCustomHTTPHeader`; `X-Forwarded-For`
  funktioniert auch mit einem weiteren Proxy (einem Load Balancer) zwischen Cloudflare und PHP, weil der Kernel den
  Header von rechts liest und jeden vertrauenswürdigen Schritt überspringt.
- Kommentare stehen in eigenen Zeilen; nach einem Wert gehört `#` zum Wert, und der Eintrag wird ignoriert.
- Die Adressbereiche von Cloudflare ändern sich von Zeit zu Zeit. Übernehmen Sie sie aus der veröffentlichten Liste von
  Cloudflare und prüfen Sie sie regelmäßig.
- Unter **Velocity** entscheidet die eigene Liste der Engine, `Q.webserver.proxy.trusted`
  ([CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md#dem-cdn-vertrauen)).
- Der **Request Shield** braucht dasselbe: Entweder setzt der Webserver `REMOTE_ADDR` (Weg A), oder die Regeln des
  Shields nennen Cloudflare mit `trust` ([Der Request Shield](../request-shield.md)). Ohne das teilen sich alle Besucher
  ein Budget.

## HTTPS aus Sicht des Kernels

Mit Full (strict) ist die Verbindung zum Ursprung HTTPS, also sieht der Kernel HTTPS direkt. Hinter einem
TLS-Terminator, der unverschlüsseltes HTTP an PHP weitergibt, übernimmt der Kernel `X-Forwarded-Proto: https` nur von
einem vertrauenswürdigen Proxy; Velocity akzeptiert von einem vertrauenswürdigen Proxy auch
`CF-Visitor: {"scheme":"https"}` von Cloudflare. Anzeichen für fehlendes Vertrauen: Links und Weiterleitungen mit
`http://` und ein Anmelde-Cookie, das nicht gehalten wird.

## HTTP/3 und HSTS

- **HTTP/3 (QUIC)** und **HTTP/2** sind Einstellungen der Zone und gelten zwischen dem Besucher und Cloudflare. Der
  Ursprung spricht weiter HTTP/1.1 oder HTTP/2; Exponential braucht nichts.
- **HSTS**: Setzen Sie es an **einer** Stelle. Exponential kann es selbst senden
  (`site.ini [HTTPHeaderSettings] SecurityHeaders[Strict-Transport-Security]=max-age=31536000`, standardmäßig aus; unter
  Velocity `HSTSMaxAge`), und Cloudflare reicht es weiter. Die HSTS-Einstellung von Cloudflare tut dasselbe am Edge.
  Erhöhen Sie die Lebensdauer und fügen Sie `includeSubDomains` oder `preload` erst hinzu, wenn jeder Name der Domain
  dauerhaft auf HTTPS läuft.
- **Always Use HTTPS** bei Cloudflare leitet unverschlüsseltes HTTP am Edge um; damit braucht der Ursprung keine eigene
  Weiterleitung.

## Den Ursprung abschotten

Der Edge schützt nichts, wenn der Ursprung jedem antwortet:

- lassen Sie die Ports 80 und 443 nur aus den Adressbereichen von Cloudflare zu (Firewall, Security Group,
  `firewalld`-Rich-Rules), oder
- verwenden Sie [Cloudflare Tunnel](sicherheit.md#cloudflare-tunnel-statt-offener-ports) und öffnen Sie gar keinen
  Web-Port, und/oder
- [Authenticated Origin Pulls](#authenticated-origin-pulls).

Halten Sie die Adresse des Ursprungs aus öffentlichen DNS-Einträgen heraus, die nicht über den Proxy laufen (ein alter
`A`-Eintrag für `direct.` oder `ftp.` verrät sie).

## Prüfen

```bash
# Through Cloudflare: the answer names Cloudflare and carries a CF-Ray
curl -sI https://www.example.com/ | grep -i -E '^(server|cf-ray|cf-cache-status)'

# The origin refuses everybody else (expect a timeout or a refused connection)
curl -sI --max-time 5 --resolve www.example.com:443:203.0.113.10 https://www.example.com/
```

Öffnen Sie dann selbst eine Seite und sehen Sie im Zugriffslog des Webservers (mit Weg A) oder bei der Adresse nach,
die der Request Shield protokolliert: Dort muss Ihre eigene Adresse stehen, keine von Cloudflare.

## Verwandte Seiten

- [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)
- [CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md)
- [TLS-Terminierung und weitergeleitete Header](../varnish/tls-terminierung-und-weitergeleitete-header.md)
- [HTTPS-Zertifikate in Velocity](../../hilfe/hosting/server/https-zertifikate-in-velocity.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
