---
title: Sicherheit, Rate Limits, Logs und Überwachung mit HAProxy und Exponential
audience: admin, hosting
summary: Was Sie bei HAProxy tun und was Sie Exponential überlassen - Verbindungs- und Anfrage-Limits mit Stick Tables, Schutz vor Crawlern und Missbrauch am Rand gegenüber dem Request Shield mit Wissen über die Website, Timeouts gegen langsame Clients, die Knoten für alle außer dem Load Balancer schließen, der Stats-Socket und die Stats-Seite, Logs, die lesbar bleiben, Prometheus-Metriken, Alarme, wenn ein Backend nichts mehr ausliefert, und die Zähler, auf die es ankommt.
keywords: Sicherheit, Rate Limiting, Crawler, Missbrauch, Timeouts, Firewall, Logs, Überwachung, Alarm, HAProxy, security, rate limiting, stick-table, track-sc0, sc_http_req_rate, conn_cur, http-request deny, tarpit, deny_status 429, crawler, bot, request shield, exp_request_shield, timeout http-request, slowloris, firewall, stats socket, show stat, show info, stats page, logging, option tcplog, option httplog, dontlog-normal, log format, Prometheus, prometheus-exporter, monitoring, alert, serves nothing
type: guide
---
# Sicherheit, Logs und Überwachung

[HAProxy-Anleitung](README.md) · Zurück: [HTTP/2 und HTTP/3](http2-und-http3.md) · Weiter: [Beispielkonfigurationen](beispielkonfigurationen.md)

## Inhalt

1. [Regeln am Rand oder der Request Shield](#regeln-am-rand-oder-der-request-shield)
2. [Rate Limits mit Stick Tables](#rate-limits-mit-stick-tables)
3. [Crawler und missbräuchliche Clients](#crawler-und-missbräuchliche-clients)
4. [Timeouts gegen langsame Clients](#timeouts-gegen-langsame-clients)
5. [Die Knoten für alle anderen schließen](#die-knoten-für-alle-anderen-schließen)
6. [Logs](#logs)
7. [Der Stats-Socket](#der-stats-socket)
8. [Überwachung und Alarme](#überwachung-und-alarme)

## Regeln am Rand oder der Request Shield

| Regel | Wo | Warum |
|---|---|---|
| Zu viele Verbindungen oder Anfragen von einer Adresse | HAProxy | kostet dort fast nichts; nichts erreicht PHP |
| Anfragen, die nie gültig sind (Nicht-TLS auf 443, unbekannte Host-Namen, absurde Methoden) | HAProxy | keine Website braucht sie |
| Teure URLs der Website (Suche, Sprachwechsel, Feeds mit Parametern, Anmeldung) | der Request Shield, oder HAProxy im HTTP-Modus | der Shield kennt Siteaccesses, Benutzer und die eigenen Pfade der Website |
| Angemeldete Benutzer, Rollen, API-Schlüssel | Exponential | nur die Anwendung weiß, wer angemeldet ist |

Der Request Shield (`exp_request_shield`) läuft innerhalb von Exponential auf der **wiederhergestellten**
Besucheradresse und braucht daher die Adresskette aus
[PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md). Im TCP-Modus sieht HAProxy weder Pfade
noch Header; Regeln je Pfad gehören dann auf den Knoten (der Shield oder nginx-Limits), und HAProxy begrenzt nur
Verbindungen. Siehe [Der Request Shield](../request-shield.md).

## Rate Limits mit Stick Tables

Verbindungslimits funktionieren im TCP- und im HTTP-Modus:

```haproxy
frontend fe_https
    mode tcp
    stick-table type ipv6 size 200k expire 60s store conn_cur,conn_rate(10s)
    tcp-request connection track-sc0 src
    tcp-request connection reject if { sc0_conn_cur gt 100 }
    tcp-request connection reject if { sc0_conn_rate gt 200 }
```

Anfrage-Limits brauchen den HTTP-Modus:

```haproxy
frontend fe_https
    mode http
    stick-table type ipv6 size 200k expire 120s store http_req_rate(10s)
    http-request track-sc0 src
    http-request deny deny_status 429 if { sc0_http_req_rate gt 300 }
    # a stricter limit for the search, sign-in and language switching paths
    acl expensive path_beg /content/search /user/login /switchlanguage
    http-request deny deny_status 429 if expensive { sc0_http_req_rate gt 60 }
```

- `type ipv6` speichert auch IPv4-Adressen (als gemappte Adressen), sodass eine Tabelle beides abdeckt.
- Hinter Cloudflare ist `src` eine Edge-Adresse: Verfolgen Sie stattdessen den Besucher
  (`http-request track-sc0 req.hdr(CF-Connecting-IP) if from_cf`), oder begrenzen Sie auf den Knoten, wo der Besucher
  wiederhergestellt ist.
- Mehrere Besucher teilen sich eine Adresse (Büros, Mobilfunkanbieter): Wählen Sie Limits anhand Ihrer Logs und
  protokollieren Sie zunächst, was abgewiesen würde (`http-request set-var(txn.over) bool(true) if ...` und ein
  Log-Format, das es zeigt).
- Zustandsprüfungen, Monitore und Ihre eigenen Absender von Leerungen müssen ausgenommen sein
  (`acl monitors src -f /etc/haproxy/monitors.txt`).

## Crawler und missbräuchliche Clients

- Weisen Sie anhand einer Adressliste ab (`acl blocked src -f /etc/haproxy/blocked.lst`,
  `tcp-request connection reject if blocked`), kurz gehalten und mit Ablauf.
- `http-request tarpit` hält eine abgewiesene Anfrage für `timeout tarpit` offen, bevor sie beantwortet wird, was
  skriptgesteuerte Clients bremst.
- Crawler, die `robots.txt` und Crawl-Delay beachten, behandeln Sie besser in der Website; aggressive, die das nicht
  tun, besser am Rand.
- Ein kurzer Front-Cache für anonyme Seiten (ein nginx-Microcache auf den Knoten, Varnish oder Cloudflare) nimmt die
  Last von Crawl-Stürmen von PHP, ohne jemanden zu blockieren. Im Produktivbetrieb werden Crawler zuerst aus einem
  dreiminütigen nginx-Cache bedient; Anfragen mit Sitzungs- oder Anmelde-Cookie, die Administration und die API werden
  nie gecacht.

## Timeouts gegen langsame Clients

```haproxy
defaults
    timeout connect 5s
    timeout client 120s
    timeout server 120s
    timeout http-request 10s       # HTTP mode: the whole request head must arrive within 10 s
    timeout http-keep-alive 10s
    timeout queue 30s
    timeout tunnel 1h              # WebSockets and other upgraded connections
```

`timeout server` muss länger sein als die langsamste berechtigte Anfrage der Website (ein Export, ein Import, ein
großer Upload); sonst antwortet HAProxy mit `504`, während PHP noch arbeitet. Im Produktivbetrieb deckt `120s` die
Websites ab; ein Backend mit längeren Jobs setzt einen eigenen Wert.

## Die Knoten für alle anderen schließen

- Die Knoten-Ports, die HAProxy verwendet, nehmen Verbindungen nur vom Load Balancer an (Firewall), und der Webserver
  glaubt den PROXY-Header oder die weitergeleiteten Header nur von ihm.
- Jeder andere öffentliche Zugang zu den Knoten (ein direkter Name, die eigene Adresse des Knotens) beantwortet nichts
  Nützliches, oder dieselbe Website mit denselben Regeln. Ein Knoten, der am Load Balancer vorbei erreichbar ist,
  umgeht jede Regel auf dieser Seite.
- Der Stats-Socket ist eine lokale Datei (`mode 600`); eine Stats-Seite lauscht nur auf `127.0.0.1` oder hinter einer
  Authentifizierung.

## Logs

```haproxy
global
    log stdout format short daemon      # to the journal under systemd
defaults
    log global
    option dontlognull
    option dontlog-normal               # log only errors and abnormal sessions
```

- `option tcplog` (TCP-Modus) und `option httplog` (HTTP-Modus) wählen das Format. `dontlog-normal` behält nur Fehler,
  Timeouts, Wiederholungen und Umleitungen auf andere Server: Im Produktivbetrieb ging es von etwa 900 Zeilen pro Minute
  auf die Zeilen, die zu lesen sich lohnt. Schalten Sie es eine Weile ab, wenn Sie jede Anfrage brauchen.
- Im TCP-Modus zeigt das Log Backend, Server, Zeiten und Bytes der Verbindung, keine URLs; die Zugriffslogs der Knoten
  enthalten die Anfragen (mit der Adresse des Besuchers, sobald das PROXY-Protokoll eingerichtet ist).
- Zustandswechsel der Prüfungen („Server be_x/node1 is DOWN, reason: Layer7 timeout") gehen ebenfalls ins Log; sie sind
  nach einem Vorfall die erste Stelle zum Nachsehen. Achten Sie auf die Zeitzone des Logs.

## Der Stats-Socket

```haproxy
global
    stats socket /var/lib/haproxy/stats mode 600 level admin
listen stats_local
    mode http
    bind 127.0.0.1:8404
    stats enable
    stats uri /stats
    stats refresh 10s
```

```bash
S=/var/lib/haproxy/stats
echo "show info" | socat stdio $S | grep -E 'Uptime|CurrConns|MaxConn'
echo "show stat" | socat stdio $S | cut -d, -f1,2,5,18,19   # backend, server, current sessions, status, weight
echo "show servers state" | socat stdio $S
echo "show stat" | socat stdio $S | awk -F, '$2!="FRONTEND" && $2!="BACKEND" && $18!~/^(UP|OPEN|no check)/ {print $1"/"$2" "$18}'
```

Die letzte Zeile listet jeden Server, der nicht UP ist. Die Stats-Seite (`ssh -L 8404:127.0.0.1:8404 <load balancer>`,
dann `http://127.0.0.1:8404/stats`) zeigt dasselbe als Tabelle.

## Überwachung und Alarme

- **Prometheus:** Ein Build mit `USE_PROMEX` (`haproxy -vv`) exportiert Metriken mit
  `http-request use-service prometheus-exporter if { path /metrics }` in einem lokalen HTTP-Frontend.
- **Alarme, auf die es ankommt:**
  - ein Backend **ohne** nutzbaren Server (jeder Server DOWN, DRAIN oder MAINT): Die Website ist nicht erreichbar;
  - ein Backend, das auf seinen **Last-Resort**-Servern läuft: Die Prüfungen scheitern überall, sehen Sie sich Last und
    PHP an;
  - ein reiner Beobachtungsserver DOWN, während der Verkehrsserver desselben Knotens UP ist: PHP scheitert auf diesem
    Knoten;
  - ein Agent, der nicht antwortet, oder ein Drain, der eine Stunde nach seinem Deployment noch gesetzt ist;
  - steigende Raten von `5xx` und von `retries`/`redispatches` je Backend.
- **Von außen:** Prüfen Sie die wichtigen Seiten jeder Website über die öffentliche Adresse, von mehr als einem Ort,
  und halten Sie riskante Vorgänge (Datenbank-Switchover, Arbeiten an Datenträgern, Massenneustarts) an, wenn eine
  dieser Seiten scheitert. Im Produktivbetrieb wird vor und nach jedem solchen Schritt eine Liste wichtiger Websites
  geprüft.
- Die Seite von Exponential: [Zustandsprüfungen und Verfügbarkeit (Hosting)](../../hilfe/hosting/betrieb/zustandspruefungen-und-verfuegbarkeit.md),
  [Überblick über die Überwachung (Hosting)](../../hilfe/hosting/betrieb/ueberblick-ueber-die-ueberwachung.md).

## Verwandte Seiten

- [Der Request Shield](../request-shield.md)
- [Request Shield und Request-Regeln (Hosting)](../../hilfe/hosting/sicherheit/request-shield-und-request-regeln.md)
- [Härtung (Hosting)](../../hilfe/hosting/sicherheit/haertung-fuer-hoster.md)
- [Anfrage-Logs (Hosting)](../../hilfe/hosting/betrieb/anfrage-logs.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
