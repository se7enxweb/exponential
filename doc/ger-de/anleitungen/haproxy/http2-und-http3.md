---
title: HTTP/2 und HTTP/3 mit HAProxy vor Exponential
audience: admin, hosting
summary: HTTP/2 und HTTP/3 (QUIC) für Besucher einer Exponential-Website hinter HAProxy - wer HTTP/2 beim Durchreichen von TLS und beim Beenden aushandelt, ein HTTP/3-Frontend auf UDP 443 neben TCP-SNI-Durchreichen mit Servern, die ihren TCP-Zwillingen folgen, Alt-Svc nur für Namen, deren Zertifikat HAProxy hat, gemeinsame TLS-Session-Ticket-Schlüssel über Knoten hinweg, die Firewall und wie Sie es prüfen.
keywords: HTTP/2, HTTP/3, QUIC, Durchreichen, Zertifikat, Firewall, Sitzungswiederaufnahme, HAProxy, h2, ALPN, h3, USE_QUIC, OpenSSL 3.5, quictls, bind quic4, bind quic6, alpn h3, Alt-Svc, crt-list, crt-store, 0-RTT, UDP 443, firewall, TLS session tickets, ssl_session_ticket_key, track, Velocity, curl --http3
type: guide
---
# HTTP/2 und HTTP/3

[HAProxy-Anleitung](README.md) · Zurück: [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md) · Weiter: [Sicherheit, Logs und Überwachung](sicherheit-logs-und-ueberwachung.md)

## Inhalt

1. [Was Besucher bekommen, und von wem](#was-besucher-bekommen-und-von-wem)
2. [HTTP/2](#http2)
3. [HTTP/3 braucht einen Build mit QUIC](#http3-braucht-einen-build-mit-quic)
4. [Ein HTTP/3-Frontend neben TCP-Durchreichen](#ein-http3-frontend-neben-tcp-durchreichen)
5. [Alt-Svc: nur ankündigen, was funktioniert](#alt-svc-nur-ankündigen-was-funktioniert)
6. [Sitzungswiederaufnahme über Knoten hinweg](#sitzungswiederaufnahme-über-knoten-hinweg)
7. [Prüfen](#prüfen)

## Was Besucher bekommen, und von wem

| Protokoll | TLS durchreichen | TLS auf HAProxy beenden |
|---|---|---|
| HTTP/1.1 | der Knoten | HAProxy |
| HTTP/2 | der Webserver des Knotens (nginx `http2 on;`, Apache `mod_http2`, Velocity mit `HTTP2=enabled`) | HAProxy (`alpn h2,http/1.1` am Bind) |
| HTTP/3 | ein eigenes QUIC-Frontend auf HAProxy, das TLS beendet | HAProxy (`bind quic4@...`) |

Die Anwendung sieht dieselbe Anfrage, unabhängig vom Protokoll des Besuchers. Velocity hat keinen eigenen
QUIC-Listener: HTTP/3 kommt immer von einem vorgeschalteten Frontend ([Velocity-Protokolle](../../bc/6.0/velocity-protokolle.md)).

## HTTP/2

- **Durchreichen:** Bieten Sie HTTP/2 am TLS-Port des Knotens an (nginx: `http2 on;` im `server`, der mit
  `ssl proxy_protocol` lauscht). HAProxy leitet nur Bytes weiter.
- **Beenden:** `bind :443 ssl crt /etc/haproxy/certs/ alpn h2,http/1.1`. HAProxy spricht standardmäßig HTTP/1.1 mit den
  Knoten, was Velocity und PHP-FPM hinter nginx erwarten; `proto h2` an einer Server-Zeile spricht HTTP/2 mit einem
  Knoten, der es anbietet.

## HTTP/3 braucht einen Build mit QUIC

HAProxy beantwortet HTTP/3, wenn es mit `USE_QUIC=1` und einer TLS-Bibliothek mit QUIC-Schnittstelle gebaut ist:
OpenSSL 3.5 oder neuer, quictls, AWS-LC oder wolfSSL. Prüfen Sie:

```bash
haproxy -vv | grep -E 'QUIC|OpenSSL'
# OPTIONS = ... USE_QUIC=1 ...
# Built with SSL library version : OpenSSL 3.5.x
```

Der produktive Load Balancer betreibt HAProxy 3.4.9, gebaut mit `USE_QUIC=1` gegen OpenSSL 3.5. Manche Pakete von
Distributionen sind ohne QUIC gebaut; dann brauchen Sie einen eigenen Build oder ein Paket aus einem Repository, das es
einschaltet.

## Ein HTTP/3-Frontend neben TCP-Durchreichen

QUIC lässt sich nicht wie TCP-TLS per SNI durchreichen: Der Load Balancer muss es beenden. Bleibt TCP 443 beim
Durchreichen, fügen Sie ein zweites Frontend im HTTP-Modus hinzu, das QUIC beendet und jede Anfrage an **denselben
Knoten-Port** schickt, den der TCP-Weg verwendet, über geprüftes TLS mit dem PROXY-Header zuerst:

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

- Die `use_backend`-Regeln folgen den Regeln des TCP-Frontends in derselben Reihenfolge, nach `Host` statt nach SNI.
- Jeder HTTP/3-Server **folgt** (`track`) seinem TCP-Zwilling: Drains, Wartung und gescheiterte Prüfungen des
  TCP-Servers gelten auch für ihn, sodass ein Satz von Handgriffen beide Wege abdeckt. Ein Werkzeug, das einen
  TCP-Server umbenennt oder entfernt, muss das HTTP/3-Frontend neu erzeugen, sonst scheitert `haproxy -c` am veralteten
  `track`.
- Der Knoten sieht die Anfrage über TLS mit dem PROXY-Header vom Load Balancer, genau wie eine durchgereichte
  Verbindung: Auf dem Knoten und in Exponential ändert sich nichts.
- Kein 0-RTT (`allow-0rtt` ist standardmäßig aus): Early Data kann wiederholt werden, und Seiten, die Zustand ändern,
  dürfen das nicht.
- Öffnen Sie UDP 443 für beide Frontend-Adressen in der Firewall des Load Balancers.

Wird TLS für alles beendet, kommen die QUIC-Binds in dasselbe HTTP-Frontend wie die TCP-Binds, mit denselben
Zertifikaten, und der Header `alt-svc` wird dort hinzugefügt.

## Alt-Svc: nur ankündigen, was funktioniert

Browser versuchen HTTP/3 erst nach einem Header `Alt-Svc: h3=":443"` an einer HTTPS-Antwort und fallen auf TCP zurück,
wenn QUIC scheitert. Senden Sie den Header nur für Namen, deren Zertifikat das QUIC-Frontend hat; sonst versuchen
Browser QUIC, scheitern am Handshake und versuchen es erneut über TCP, was bei jeder neuen Verbindung Zeit kostet.

- Beim Durchreichen kommen die TCP-Antworten von den Knoten, also fügen die **Knoten** `Alt-Svc` hinzu (nginx:
  `add_header Alt-Svc 'h3=":443"; ma=86400' always;`), gesteuert von einer Liste der Namen, die HTTP/3 haben. In nginx
  wird `add_header` nur in Blöcke vererbt, die keine eigenen Header setzen; wiederholen Sie es in jedem Block, der das
  tut.
- Das QUIC-Frontend fügt den Header seinen eigenen Antworten hinzu.
- Im Produktivbetrieb wird die Liste der Namen am QUIC-Frontend aus den Zertifikaten erzeugt, die auf den Load Balancer
  synchronisiert werden, täglich nach der Zertifikatssynchronisation: Ein Name ohne aktuelles Zertifikat dort bekommt
  weder HTTP/3 noch `Alt-Svc`.
- Namen, die über Cloudflare laufen, erreichen HAProxy über TCP von Cloudflare; HTTP/3 für ihre Besucher ist eine
  Einstellung bei Cloudflare.

## Sitzungswiederaufnahme über Knoten hinweg

Beim Durchreichen beendet jeder Knoten TLS für dieselben Namen. Ein Besucher, dessen nächste Verbindung einen anderen
Knoten erreicht, kann die TLS-Sitzung nur wieder aufnehmen, wenn alle Knoten **dieselben TLS-Session-Ticket-Schlüssel**
verwenden. In nginx:

```nginx
ssl_session_ticket_key /etc/nginx/tickets/current.key;    # encrypts new tickets
ssl_session_ticket_key /etc/nginx/tickets/previous.key;   # still decrypts older ones
```

Erzeugen Sie einen Schlüssel mit `openssl rand 80 > current.key` (Modus `0600`), verteilen Sie dieselben Dateien auf
jeden Knoten und tauschen Sie sie regelmäßig aus (im Produktivbetrieb alle 12 Stunden, wobei der alte aktuelle
Schlüssel zum vorherigen wird). Am QUIC-Frontend von HAProxy hilft ein ausreichend großer `tune.ssl.cachesize` für den
Sitzungs-Cache bei der Wiederaufnahme dort.

## Prüfen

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

In den Entwicklerwerkzeugen des Browsers zeigt die Protokollspalte ab dem zweiten Seitenaufruf `h3` (der erste Aufruf
lernt `Alt-Svc`).

## Verwandte Seiten

- [Velocity-Protokolle](../../bc/6.0/velocity-protokolle.md)
- [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md)
- [Fehlersuche: HTTP/3](fehlersuche-und-checkliste.md#http3-alt-svc-und-zertifikatsprobleme)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
