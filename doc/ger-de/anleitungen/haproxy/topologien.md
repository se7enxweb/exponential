---
title: HAProxy-Topologien für Exponential
audience: admin, hosting
summary: Die Formen, die eine Exponential-Installation hinter HAProxy annimmt - ein Knoten mit HAProxy davor, zwei Knoten aktiv und Backup, ein gewichteter Cluster aus mehreren Knoten mit Last-Resort-Servern, viele Websites auf einem Load Balancer, HAProxy hinter Cloudflare und ein HTTP/3-Frontend neben dem TCP-Durchreichen - mit dem, was jede von Exponential braucht und was sie übersteht.
keywords: HAProxy, Topologie, einzelner Knoten, aktiv und Backup, Failover, gewichteter Cluster, Gewicht, Backup, Last Resort, mehrere Websites, SNI-Routing, Host-Routing, Cloudflare, CF-Connecting-IP, HTTP/3, QUIC, DFS, geteilte Sitzungen, Single Point of Failure, VRRP, keepalived, topology, single node, active backup, weighted cluster, multi-site, shared sessions
type: guide
---
# Topologien

[HAProxy-Anleitung](README.md) · Weiter: [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md)

## Inhalt

1. [Ein Knoten mit HAProxy davor](#ein-knoten-mit-haproxy-davor)
2. [Zwei Knoten: aktiv und Backup](#zwei-knoten-aktiv-und-backup)
3. [Ein gewichteter Cluster](#ein-gewichteter-cluster)
4. [Viele Websites auf einem Load Balancer](#viele-websites-auf-einem-load-balancer)
5. [Hinter Cloudflare](#hinter-cloudflare)
6. [Mit einem HTTP/3-Frontend](#mit-einem-http3-frontend)
7. [Was jede Form übersteht](#was-jede-form-übersteht)

## Ein Knoten mit HAProxy davor

```
visitor --> HAProxy :443 --> nginx / Apache / Velocity on the same machine or one web node
```

Auch ohne zweiten Knoten nützlich: HAProxy beendet TLS oder reicht es durch, fügt Rate Limits hinzu und gibt Ihnen
einen Ort, an dem Sie später ohne DNS-Änderung einen zweiten Knoten einsetzen. Exponential braucht nur den
vertrauenswürdigen Proxy:

- HAProxy auf **derselben Maschine**: Die Voreinstellung von `TrustedProxies[]` im Kernel (`127.0.0.1`, `::1`) vertraut
  ihm bereits.
- HAProxy auf **einer anderen Maschine**: Tragen Sie seine Adresse in `site.ini [HTTPHeaderSettings] TrustedProxies[]`
  ein, oder verwenden Sie das PROXY-Protokoll, damit der Webserver den Besucher als Gegenstelle sieht
  ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)).

## Zwei Knoten: aktiv und Backup

```
              +--> node A  weight 100          (serves everything)
HAProxy ------+
              +--> node B  backup              (serves only when A is down)
```

```haproxy
backend be_site_https
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com
    http-check expect status 200
    server a 10.0.0.11:443 check check-ssl verify none
    server b 10.0.0.12:443 check check-ssl verify none backup
```

- Ein `backup`-Server bekommt nur Verkehr, wenn alle Nicht-Backup-Server ausgefallen sind (oder, mit
  `option allbackups`, teilen sich alle Backups ihn).
- Das Backup muss die Website **sofort** ausliefern können: derselbe Code, dieselbe Datenbank (oder ein Replikat, das
  befördert werden kann), dieselben gespeicherten Dateien. Ein Backup auf einer veralteten Kopie ist schlechter als
  eine Wartungsseite.
- Das ist die einfachste Form für eine Website, deren zweiter Knoten kleiner ist oder weiter entfernt steht.

## Ein gewichteter Cluster

```
              +--> node A  weight 100
HAProxy ------+--> node B  weight 100
              +--> node C  weight 30        (a smaller node, or one that also runs the database)
              +--> node A  backup, no check (last resort)
```

Anfragen werden nach Gewicht verteilt (`balance roundrobin` ist die Voreinstellung; `leastconn` passt zu langen
Anfragen wie Exporten). Im Produktivbetrieb liefert ein dritter Knoten, der auch andere Arbeit trägt, mit Gewicht 30
neben zwei Knoten mit 100 aus, und ein kleinerer Standby-Knoten ist ein `backup` mit langsamerem Prüfintervall
(`inter 30s`).

Was die Knoten teilen müssen, damit jeder Knoten jede Anfrage beantworten kann
([Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md)):

| Was | Wie geteilt |
|---|---|
| Die Datenbank | eine Datenbank für alle Knoten (ein Primärserver, mit Replikaten, falls vorhanden) |
| Gespeicherte Dateien (`var/<site>/storage/`) | der DFS-Cluster-Dateihandler auf einem geteilten Mount oder einem S3-Bucket |
| Sitzungen | `ezpSessionHandlerDB` oder der Redis/Valkey-Sitzungshandler von PHP, der auf einen Speicher zeigt |
| Cache-Ablauf und Leerungen | der DFS-Cluster (Cache-Dateien und `expiry.php`), `httpcache.ini SharedStateDir` auf dem geteilten Speicher |
| Code | auf jedem Knoten identisch, aus einer Quelle verteilt |

**Last-Resort-Server.** Die Produktivkonfiguration beendet jedes Backend mit einer `backup`-Zeile pro Knoten, die keine
eigene Prüfung hat und stattdessen einer einfachen TCP-Prüfung als „Untergrenze" folgt (siehe
[Zustandsprüfungen](zustandspruefungen.md#eine-untergrenze-damit-ein-backend-nie-leer-ist)). Scheitern alle echten
Prüfungen zugleich (eine Lastspitze, bei der alle Anwendungsprüfungen in ein Timeout laufen), schickt HAProxy die
Besucher trotzdem an einen Knoten, statt mit `503` zu antworten.

## Viele Websites auf einem Load Balancer

Ein HAProxy kann viele Websites tragen. Das Frontend wählt das Backend nach dem Namen:

- in einem TCP-Frontend (TLS durchreichen) nach dem SNI-Namen: `use_backend be_site_https if { req.ssl_sni,lower -m str www.example.com }`;
- in einem HTTP-Frontend nach dem Header `Host`: `use_backend be_site_http if { req.hdr(host),field(1,:),lower -m str www.example.com }`.

`field(1,:)` entfernt einen Port (`www.example.com:443`), `lower` macht den Vergleich unabhängig von Groß- und
Kleinschreibung, `-m str` ist ein exakter Vergleich und `-m end .example.com` trifft jede Subdomain. Stellen Sie exakte
Namen vor Suffix-Regeln; HAProxy verwendet die erste passende `use_backend`-Regel. Ein `default_backend` fängt Namen
auf, die Sie nicht aufgeführt haben; machen Sie daraus ein Backend, das nichts Brauchbares antwortet (einen
geschlossenen TLS-Handshake oder `404`) statt einer beliebigen Website, damit ein unbekannter Name nie den Inhalt einer
anderen Website zeigt.

Jede Website bekommt ihr eigenes Backend-Paar (`be_<site>_http`, `be_<site>_https`) mit eigenen Servern, Gewichten und
Prüfungen, sodass eine Website auf zwei Knoten laufen kann und eine andere auf einem. Halten Sie die beiden Backends
einer Website im Gleichschritt: Die Produktivkonfiguration lässt die HTTPS-Server den HTTP-Servern per `track` folgen,
sodass beide gemeinsam ihren Zustand wechseln.

## Hinter Cloudflare

```
visitor --> Cloudflare edge --> HAProxy :443 (TCP) --> nodes
```

- HAProxy sieht die Edge-Adressen von Cloudflare, nicht den Besucher. Im TCP-Modus kann er keine Header lesen, also gibt
  er die Edge-Adresse im PROXY-Protokoll weiter. Der Webserver des Knotens übernimmt dann den Besucher aus
  `CF-Connecting-IP`, aber nur, wenn die PROXY-Adresse in einem der veröffentlichten Bereiche von Cloudflare liegt
  ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md#hinter-cloudflare)).
- Wenn HAProxy TLS beendet (HTTP-Modus), kann er das selbst: eine ACL mit den Bereichen von Cloudflare und
  `http-request set-header X-Forwarded-For %[req.hdr(CF-Connecting-IP)] if from_cloudflare`.
- SSL/TLS-Modus **Full (strict)** bei Cloudflare; der Ursprung (HAProxy oder die Knoten) zeigt ein gültiges Zertifikat
  für den Namen. HTTP/3 für Besucher eines über Cloudflare geleiteten Namens ist eine Einstellung bei Cloudflare; das
  eigene HTTP/3-Frontend von HAProxy erreichen nur Namen, die nicht über Cloudflare laufen.
- Halten Sie die Bereiche von Cloudflare aktuell (sie ändern sich von Zeit zu Zeit) und verwerfen Sie einen Download,
  der leer oder unplausibel ist; die Produktivumgebung erneuert sie täglich und behält bei jedem Fehler die alte Liste.
- [Cloudflare mit Exponential](../cloudflare/README.md) behandelt die Seite von Cloudflare.

## Mit einem HTTP/3-Frontend

```
visitor --TCP 443--> HAProxy fe_https (mode tcp, SNI passthrough) --PROXY v2--> node :9444 (TLS)
visitor --UDP 443--> HAProxy fe_h3 (QUIC, TLS ends here) --TLS + PROXY v2--> node :9444 (same port)
```

QUIC lässt sich nicht wie TCP-TLS per SNI durchreichen, also braucht HTTP/3 ein zweites Frontend, das QUIC auf dem Load
Balancer beendet und jede Anfrage über geprüftes TLS an denselben Knoten-Port weiterleitet, den der TCP-Weg nutzt. Die
HTTP/3-Server folgen ihren TCP-Zwillingen per `track`, sodass ein Drain oder eine gescheiterte Prüfung beide gemeinsam
herausnimmt. [HTTP/2 und HTTP/3](http2-und-http3.md) enthält die Konfiguration.

## Was jede Form übersteht

| Form | Übersteht | Übersteht nicht |
|---|---|---|
| Ein Knoten hinter HAProxy | nicht mehr als der Knoten allein | den Ausfall des Knotens |
| Aktiv und Backup | den Ausfall des aktiven Knotens (das Backup übernimmt innerhalb von `fall` x `inter` der Prüfung) | den Ausfall beider; ein veraltetes Backup |
| Gewichteter Cluster mit Last Resort | den Ausfall eines oder mehrerer Knoten; alle Prüfungen gleichzeitig im Timeout (Last Resort liefert aus) | den Ausfall der Datenbank oder des geteilten Dateispeichers |
| Jede Form | Wartung an einem Knoten nach dem anderen | den Ausfall des Load Balancers selbst |

**Der Load Balancer ist eine Maschine.** Um seinen Ausfall zu überstehen, betreiben Sie zwei HAProxy-Maschinen mit einer
wandernden Adresse (VRRP, zum Beispiel keepalived) oder DNS-Failover, mit derselben Konfiguration auf beiden. Ein
zweiter Load Balancer ist ein eigenes Projekt; die Konfiguration auf diesen Seiten funktioniert auf jedem von ihnen
unverändert.

## Verwandte Seiten

- [Mehrere Web-Knoten (Hosting)](../../hilfe/hosting/betrieb/mehrere-web-knoten.md)
- [Clustering-Überblick](../../funktionen/6.0/clustering-ueberblick.md)
- [Clustering und gemeinsamer Speicher (Hosting)](../../hilfe/hosting/betrieb/clustering-und-gemeinsamer-speicher.md)
- [Cloudflare: Cluster und Ausfallsicherheit](../cloudflare/cluster-und-ausfallsicherheit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
