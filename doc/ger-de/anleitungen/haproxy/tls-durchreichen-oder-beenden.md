---
title: TLS in HAProxy durchreichen oder beenden für Exponential
audience: admin, hosting
summary: Wo HTTPS endet, wenn HAProxy vor Exponential steht - SNI-Durchreichen im TCP-Modus (Zertifikate auf den Web-Knoten, PROXY-Protokoll für die Adresse des Besuchers) oder Beenden im HTTP-Modus (Zertifikate auf HAProxy, X-Forwarded-Proto und X-Forwarded-For, HTTP-Regeln) - dazu erneute Verschlüsselung zu den Knoten, Zertifikate und ihre Erneuerung, Weiterleitungen von HTTP auf HTTPS und HSTS.
keywords: HAProxy, TLS, SSL, HTTPS, SNI, durchreichen, mode tcp, req.ssl_sni, req.ssl_hello_type, tcp-request inspect-delay, TLS beenden, mode http, bind ssl crt, crt-list, ALPN, h2, erneute Verschlüsselung, verify required, ca-file, sni, Zertifikat, ACME, Let's Encrypt, X-Forwarded-Proto, redirect scheme https, HSTS, CookieSecure, passthrough, TLS termination, re-encryption, certificate
type: guide
---
# TLS durchreichen oder beenden

[HAProxy-Anleitung](README.md) · Zurück: [Topologien](topologien.md) · Weiter: [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)

## Inhalt

1. [Die zwei Möglichkeiten](#die-zwei-möglichkeiten)
2. [SNI-Durchreichen im TCP-Modus](#sni-durchreichen-im-tcp-modus)
3. [TLS beenden im HTTP-Modus](#tls-beenden-im-http-modus)
4. [Beenden mit erneuter Verschlüsselung zu den Knoten](#beenden-mit-erneuter-verschlüsselung-zu-den-knoten)
5. [Port 80 und die Weiterleitung auf HTTPS](#port-80-und-die-weiterleitung-auf-https)
6. [Zertifikate](#zertifikate)
7. [Die Seite von Exponential](#die-seite-von-exponential)

## Die zwei Möglichkeiten

| | SNI-Durchreichen (`mode tcp`) | Beenden (`mode http`) |
|---|---|---|
| Wo TLS endet | auf jedem Web-Knoten | auf HAProxy |
| Zertifikate | auf jedem Knoten (dasselbe, abgeglichen) | nur auf HAProxy (und auch auf den Knoten, wenn Sie erneut verschlüsseln) |
| HAProxy sieht | den SNI-Namen und Bytes | jede Anfrage: Methode, Pfad, Header, Cookies |
| Routing | nach SNI-Name | nach `Host`, Pfad, Cookie, allem in der Anfrage |
| Die Adresse des Besuchers zum Knoten | PROXY-Protokoll (`send-proxy-v2`) | `X-Forwarded-For` (oder das PROXY-Protokoll) |
| `https` für die Anwendung | der Knoten weiß es: er hat TLS beendet | `X-Forwarded-Proto: https`, nur von vertrauenswürdigen Proxys geglaubt |
| HTTP/2 für Besucher | vom Knoten ausgehandelt | von HAProxy ausgehandelt (`alpn h2,http/1.1`) |
| Rate Limits, Header-Regeln, Logs pro Anfrage | nur pro Verbindung | vollständige HTTP-Regeln und HTTP-Logs |
| HTTP/3 | braucht ein eigenes QUIC-Frontend, das TLS beendet ([HTTP/2 und HTTP/3](http2-und-http3.md)) | `bind quic4@:443` neben dem TCP-Bind |

Beides funktioniert gut mit Exponential. Durchreichen passt zu einem Load Balancer, den viele Websites teilen und deren
Zertifikate auf den Knoten verwaltet werden (wie es ein Hosting-Panel tut); Beenden passt zu einer Installation, die
einen Ort für Zertifikate und HTTP-Regeln haben möchte. Der Produktiv-Load-Balancer hinter diesen Seiten reicht TCP 443
durch und beendet nur QUIC selbst.

## SNI-Durchreichen im TCP-Modus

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

- `tcp-request inspect-delay` lässt HAProxy auf das TLS-ClientHello warten; `req.ssl_hello_type 1` nimmt eine
  Verbindung an, sobald es vorliegt; alles, was kein TLS ist, wird abgewiesen.
- Ein Client ohne SNI (sehr alte Clients, manche Scanner) bekommt das `default_backend`. Machen Sie daraus ein Backend,
  das den Handshake schließt, keine beliebige Website.
- Die Knoten müssen den PROXY-Header auf dem Port annehmen, den HAProxy verwendet, und nur von HAProxy
  ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)).
- Zustandsprüfungen eines durchreichenden Backends können trotzdem HTTPS mit dem Knoten sprechen: `check check-ssl
  check-sni www.example.com check-alpn http/1.1 verify none` plus `check-send-proxy`, wenn der Port PROXY erwartet
  ([Zustandsprüfungen](zustandspruefungen.md)).

## TLS beenden im HTTP-Modus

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

- `crt /etc/haproxy/certs/` lädt jede PEM-Datei im Verzeichnis (Zertifikat, Kette und Schlüssel in einer Datei, oder
  eine `.key` daneben) und wählt nach SNI; eine `crt-list`-Datei tut dasselbe mit Optionen pro Name.
- `http-request set-header X-Forwarded-Proto https` **setzt** den Header und ersetzt alles, was der Besucher geschickt
  hat. Reichen Sie ein `X-Forwarded-Proto` des Besuchers nie durch.
- `option forwardfor` hängt die Client-Adresse an `X-Forwarded-For` an. Der Kernel liest diese Liste von rechts und
  überspringt vertrauenswürdige Proxys, daher ist Anhängen sicher
  ([Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)).
- Entfernen Sie `X-Forwarded-Host`, sofern Sie ihn nicht selbst setzen: Der Kernel glaubt ihn von einem
  vertrauenswürdigen Proxy und würde ihn für absolute URLs verwenden. HAProxy gibt den ursprünglichen `Host`
  standardmäßig unverändert weiter, und genau das braucht Exponential.
- `alpn h2,http/1.1` bietet Besuchern HTTP/2 an; HAProxy spricht HTTP/1.1 mit den Knoten, sofern eine Server-Zeile
  nicht `proto h2` sagt.

## Beenden mit erneuter Verschlüsselung zu den Knoten

Wenn das Netz zwischen HAProxy und den Knoten nicht privat ist, verschlüsseln Sie erneut:

```haproxy
backend be_example
    mode http
    server node1 10.0.0.11:443 ssl verify required ca-file @system-ca sni req.hdr(host),field(1,:) check check-sni www.example.com
```

- `verify required` mit `ca-file @system-ca` prüft das Zertifikat des Knotens gegen die vertrauenswürdigen CAs des
  Systems (HAProxy 2.8 und neuer); `sni req.hdr(host),field(1,:)` schickt den Host-Namen jeder Anfrage, sodass der
  Knoten das richtige Zertifikat zeigt. Das HTTP/3-Frontend der Produktivumgebung erreicht die Knoten genau so.
- `verify none` schaltet die Prüfung ab. Verwenden Sie es nur für Zustandsprüfungen in einem privaten Netz, nie für
  Verkehr über ein Netz, das Sie nicht kontrollieren.

## Port 80 und die Weiterleitung auf HTTPS

Zwei Wege, beide in Ordnung:

- **Den Knoten weiterleiten lassen.** HAProxy reicht Port 80 an den Knoten weiter (im TCP-Modus mit einer
  `HTTP`-Prüfung der ersten Bytes oder im HTTP-Modus), und die Website leitet auf `https://` weiter wie ohne Load
  Balancer. Der Produktiv-Load-Balancer leitet Port 80 im TCP-Modus nach dem Header `Host` (`tcp-request content accept
  if HTTP`, dann `req.hdr(host)`), und die Knoten antworten mit ihrer Weiterleitung.
- **HAProxy weiterleiten lassen.** In einem HTTP-Frontend: `http-request redirect scheme https code 301 unless { ssl_fc }`.
  Lassen Sie einen Weg für ACME-HTTP-01-Challenges offen, wenn die Knoten Zertifikate so erneuern
  (`unless { path_beg /.well-known/acme-challenge/ }`).

HSTS (`Strict-Transport-Security`) kann HAProxy senden (`http-response set-header Strict-Transport-Security
"max-age=31536000"` in einem HTTP-Frontend) oder der Webserver; senden Sie es nur von einer Stelle.

## Zertifikate

- **Durchreichen:** Jeder Knoten braucht dasselbe gültige Zertifikat für jeden Namen, den er ausliefert. Erneuern Sie
  auf einem Knoten und kopieren Sie es zu den anderen, oder erneuern Sie mit DNS-01-Challenges, die nicht davon
  abhängen, welchen Knoten eine HTTP-Anfrage erreicht. Prüfen Sie jeden Knoten und den Load Balancer:
  `openssl s_client -connect <address>:443 -servername www.example.com` muss überall dieselbe Seriennummer und genug
  Resttage zeigen.
- **Beenden:** HAProxy hält die Zertifikate. HAProxy 3.x kann sie aus einem `crt-store` laden und zur Laufzeit über den
  Stats-Socket aktualisieren (`set ssl cert`, `commit ssl cert`), ohne neu zu laden; oder Sie ersetzen die Dateien und
  laden sanft neu. HAProxy 3.2 und neuer hat außerdem einen eingebauten ACME-Client.
- Ein HTTP/3-Frontend beendet TLS immer auf HAProxy, braucht also die Zertifikate auch dann, wenn TCP 443
  durchgereicht wird. Laden Sie sie aus denselben Dateien, die die Knoten verwenden, und bewerben Sie HTTP/3 nur für
  Namen, deren Zertifikat HAProxy hält.

## Die Seite von Exponential

| Wo TLS endet | Was der Kernel braucht | Was Velocity braucht |
|---|---|---|
| Auf dem Knoten (Durchreichen) | nichts: der Webserver setzt `HTTPS=on` | nichts auf seinem TLS-Listener |
| Auf HAProxy, HTTP zum Knoten | die Adresse von HAProxy in `TrustedProxies[]`; HAProxy setzt `X-Forwarded-Proto: https` | die Adresse von HAProxy in `velocity.ini [ServerSettings] TrustedProxies[]` (Engine 0.0.4.44 oder neuer glaubt `X-Forwarded-Proto` nur von vertrauenswürdigen Gegenstellen) |
| Auf HAProxy, dann ein lokales nginx oder Apache, dann PHP | die Adresse des lokalen Proxys (Loopback, standardmäßig vertrauenswürdig), und dieser Proxy gibt `https` weiter | die Adresse des lokalen Proxys |

Anzeichen dafür, dass der Kernel `https` nicht glaubt: `http://`-Links und -Weiterleitungen in Seiten, eine
Weiterleitungsschleife zwischen `http` und `https`, das Sitzungs-Cookie ohne `Secure` bei `CookieSecure=auto`. Siehe
[Fehlersuche](fehlersuche-und-checkliste.md).

Bei **Exponential Platform** entscheidet Symfony nach `TRUSTED_PROXIES` (`framework.trusted_proxies`) und seinen
vertrauenswürdigen Headern `x-forwarded-for`, `x-forwarded-proto`, `x-forwarded-port`; tragen Sie dort die Adresse von
HAProxy ein ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md#exponential-platform)).

## Verwandte Seiten

- [TLS und HTTPS (Hosting)](../../hilfe/hosting/sicherheit/tls-und-https.md)
- [Varnish: TLS-Terminierung und weitergeleitete Header](../varnish/tls-terminierung-und-weitergeleitete-header.md)
- [HTTPS-Zertifikate in Velocity (Hosting)](../../hilfe/hosting/server/https-zertifikate-in-velocity.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
