---
title: HAProxy vor Exponential
audience: admin, hosting, developer
summary: Die vollständige Anleitung für Exponential 6.x und Exponential Platform hinter HAProxy - warum ein Load Balancer, die üblichen Topologien vom einzelnen Knoten bis zum gewichteten Cluster hinter Cloudflare mit einem HTTP/3-Frontend, TLS durchreichen oder beenden, das PROXY-Protokoll und die echte Adresse des Besuchers, Zustandsprüfungen, die belegen, dass PHP antwortet, Gewichte, Drain und Deployments ohne Ausfall, Sitzungen, Dateien und Caches, Sicherheit, Logs und Überwachung, vollständige Beispielkonfigurationen und Fehlersuche.
keywords: HAProxy, Load Balancer, Lastverteilung, Reverse Proxy, Cluster, mehrere Web-Knoten, SNI, TLS durchreichen, TLS beenden, PROXY-Protokoll, send-proxy-v2, X-Forwarded-For, X-Forwarded-Proto, TrustedProxies, Zustandsprüfung, httpchk, agent-check, Gewichte, Backup, Drain, Wartung, ohne Ausfall, HTTP/2, HTTP/3, QUIC, Alt-Svc, Stick Table, Rate Limiting, Stats-Socket, Exponential Platform, Übersicht der Anleitung, load balancing, TLS passthrough, TLS termination, PROXY protocol, health check, weights, zero downtime, stats socket, guide index
type: guide
---
# HAProxy vor Exponential

Diese Anleitung ist für Administratoren, Hoster und Entwickler, die **HAProxy** vor einen oder mehrere Web-Knoten mit
Exponential 6.x stellen, oder vor eine Installation von Exponential Platform (Symfony). Sie geht von dem aus, was
Exponential bereits hat (vertrauenswürdige Proxys, Zustandsrouten, geteilte Sitzungen, den DFS-Cluster, den HTTP-Cache
und seine Leerungen), und zeigt die HAProxy-Konfiguration, die dazu passt, wo sich beide treffen und was Sie prüfen
sollten.

Alles hier stammt von einem Load Balancer im Produktivbetrieb, der mehrere Dutzend Exponential-Websites über drei
Web-Knoten ausliefert, und aus der eigenen Dokumentation des Kernels. Die Konfigurationen wurden mit HAProxy **3.4.8**
und **3.4.9** geprüft (OpenSSL 3.5, mit QUIC gebaut); die verwendeten Direktiven gibt es auch in den
Langzeit-Zweigen 2.8 und 3.0, sofern eine Seite nichts anderes sagt.

[Anleitungen](../README.md) · Verwandt: [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md) ·
[Mehrere Web-Knoten (Hosting)](../../hilfe/hosting/betrieb/mehrere-web-knoten.md) ·
[Clustering-Überblick](../../funktionen/6.0/clustering-ueberblick.md) · [Cloudflare mit Exponential](../cloudflare/README.md)

```
visitor --> (Cloudflare) --> HAProxy :443 TCP (SNI) / :443 UDP (QUIC) / :80
                                 |  PROXY protocol v2
                                 v
               web node 1, web node 2, ...  (nginx or Apache, PHP-FPM or Velocity)
                                 |
                                 v
               database node (one database), shared files (DFS), shared sessions
```

## Kurz gesagt

- **Zwei Wege für HTTPS.** HAProxy reicht TLS entweder unverändert durch und wählt das Backend nach dem SNI-Namen
  (die Zertifikate bleiben auf den Web-Knoten, HTTP/2 handeln die Knoten aus), oder beendet TLS selbst und spricht HTTP
  mit den Knoten (ein Ort für Zertifikate, HTTP-Regeln und Header). [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md).
- **Die Adresse des Besuchers.** Beim Durchreichen trägt sie das PROXY-Protokoll (`send-proxy-v2`); der Webserver
  übernimmt sie mit `real_ip_header proxy_protocol` (nginx) oder `RemoteIPProxyProtocol On` (Apache). Beim Beenden
  schreibt HAProxy `X-Forwarded-For` und `X-Forwarded-Proto`, und der Kernel glaubt ihnen nur von Adressen in
  `site.ini [HTTPHeaderSettings] TrustedProxies[]`. [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md).
- **Zustandsprüfungen mit Aussagekraft.** Eine Prüfung muss scheitern, wenn die Website nicht ausliefern kann, nicht
  nur, wenn nginx nicht läuft, und darf bei einer Lastspitze nicht alle Knoten herausnehmen. [Zustandsprüfungen](zustandspruefungen.md).
- **Jeder Knoten beantwortet jede Anfrage.** Eine Datenbank, gespeicherte Dateien im DFS-Cluster, Sitzungen in der
  Datenbank oder in Valkey/Redis: Dann sind keine Sticky Sessions nötig. [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md).
- **Ändern ohne Ausfall.** Gewichte, Backup-Server, Drain vor einem Deployment, sanftes Neuladen und eine Regel, die
  den letzten ausliefernden Knoten nie gehen lässt. [Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md).

## Welche Seite für welches Ziel

| Ihr Ziel | Lesen Sie | Zeit |
|---|---|---|
| Eine Form wählen: ein Knoten, aktiv und Backup, ein gewichteter Cluster, hinter Cloudflare, mit HTTP/3 | [Topologien](topologien.md) | 15 Minuten |
| Entscheiden, wo TLS endet, und was das für Zertifikate, HTTP/2 und Header bedeutet | [TLS durchreichen oder beenden](tls-durchreichen-oder-beenden.md) | 15 Minuten |
| Die echte Adresse des Besuchers und `https` in nginx, Apache, Velocity, den Kernel und Symfony bringen | [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md) | 20 Minuten |
| Zustandsprüfungen, die PHP und die Website abbilden, ohne Fehlalarme | [Zustandsprüfungen](zustandspruefungen.md) | 20 Minuten |
| Gewichte, Backup-Server, Drain, Wartung, Deployments ohne Ausfall und Neuladen | [Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md) | 20 Minuten |
| Sitzungen, gespeicherte Dateien und Caches auf mehreren Knoten; Leeren beim Veröffentlichen | [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md) | 20 Minuten |
| HTTP/2 und HTTP/3 (QUIC) für Besucher | [HTTP/2 und HTTP/3](http2-und-http3.md) | 15 Minuten |
| Rate Limits, Crawler, Logs, der Stats-Socket und Überwachung | [Sicherheit, Logs und Überwachung](sicherheit-logs-und-ueberwachung.md) | 20 Minuten |
| Eine vollständige, kommentierte `haproxy.cfg` für Exponential und eine für Exponential Platform | [Beispielkonfigurationen](beispielkonfigurationen.md) | 30 Minuten |
| 504er, falsche Client-Adressen, Weiterleitungsschleifen bei https, gemischte Inhalte, PROXY-Protokoll-Fehler, HTTP/3-Probleme; die Checkliste für das Go-Live | [Fehlersuche und Checkliste](fehlersuche-und-checkliste.md) | 15 Minuten |

## Warum HAProxy vor Exponential

- **Mehr als ein Knoten.** Ein zweiter Web-Knoten lässt die Website den Ausfall eines Knotens überstehen und erlaubt
  es, einen Knoten zu aktualisieren, während der andere ausliefert. HAProxy verteilt Anfragen nach Gewicht und nimmt
  einen Knoten heraus, wenn seine Zustandsprüfung scheitert.
- **Eine öffentliche Adresse für viele Websites.** Ein HAProxy kann Dutzende Host-Namen nach SNI oder `Host` an die
  Knoten leiten, die jede Website ausliefern, jede Website mit ihren eigenen Servern, Gewichten und Prüfungen.
- **Wartung, ohne dass Besucher es merken.** Ein Knoten kann per Drain entlastet werden (keine neuen Verbindungen,
  bestehende laufen zu Ende), aktualisiert und wieder eingesetzt werden; ein sanftes Neuladen von HAProxy behält offene
  Verbindungen.
- **Ein Ort für Regeln am Rand.** Rate Limits, Verbindungsgrenzen und das Abweisen missbräuchlicher Clients kosten in
  HAProxy weit weniger als in PHP. Der Request Shield des Kernels bleibt der Ort für Regeln, die das Wissen von
  Exponential brauchen.
- **Protokolle für Besucher.** Ein mit QUIC gebauter HAProxy beantwortet HTTP/3 und leitet an Knoten weiter, die
  HTTP/1.1 oder HTTP/2 sprechen; Velocity und PHP-FPM brauchen nichts Neues.

## Was Exponential für einen Load Balancer mitbringt

| Bedarf | Seite von Exponential | Seite |
|---|---|---|
| Adresse und Schema des Besuchers | `TrustedProxies[]`, `ClientIpByCustomHTTPHeader`; die `TrustedProxies[]` von Velocity (`Q.webserver.proxy.trusted`) | [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md) |
| Eine Zustandsroute | `/api/content/v1/health/ready` und `/health/live` (Funktionsgruppe `health`), `/Q/health` von Velocity, der Wartungsmodus mit `503` | [Zustandsprüfungen](zustandspruefungen.md) |
| Jeder Knoten beantwortet jede Anfrage | `ezpSessionHandlerDB` oder ein geteilter Redis/Valkey-Sitzungsspeicher, der DFS-Cluster-Dateihandler, `sevenx_valkey_cache` | [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md) |
| Leerungen, die jeden Cache erreichen | `httpcache.ini SharedStateDir`, `exp_proxy_purge` (Treiber für Varnish, LiteSpeed, Cloudflare) | [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md) |
| Deployments ohne Ausfall | `exp:velocity deploy`, sanftes Neuladen von PHP-FPM, Wartungsmodus pro Knoten | [Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md) |
| Schutz vor Missbrauch mit Wissen über die Website | der Request Shield (`exp_request_shield`) auf der wiederhergestellten Besucheradresse | [Sicherheit, Logs und Überwachung](sicherheit-logs-und-ueberwachung.md) |

## Exponential Platform

Exponential Platform (die Symfony-basierten Distributionen Nexus und DXP) steht genauso hinter HAProxy. Die
Unterschiede liegen auf der Anwendungsseite: `TRUSTED_PROXIES` von Symfony statt (oder, auf Linien mit einem
Legacy-Kernel, neben) `TrustedProxies[]` des Kernels, der Sitzungshandler von Symfony, der eigene HTTP-Cache der
Platform (der Proxy von Symfony pro Knoten oder Varnish für mehrere Knoten) und ihre DFS-Einstellungen. Jede Seite hat
einen Abschnitt dazu, und [Beispielkonfigurationen](beispielkonfigurationen.md#exponential-platform) enthält eine
vollständige.

## Konventionen auf diesen Seiten

- `www.example.com` ist die Website, `admin.example.com` ein Administrations-Host. `203.0.113.10` ist die öffentliche
  Adresse des Load Balancers, `10.0.0.11` und `10.0.0.12` sind Web-Knoten in einem privaten Netz, `10.0.0.5` ist der
  Load Balancer in diesem Netz. Das sind Dokumentationsadressen; verwenden Sie Ihre eigenen.
- „Load Balancer", „Web-Knoten" und „Datenbankknoten" sind Rollen, keine Host-Namen. Eine Maschine kann in einer kleinen
  Installation mehrere Rollen haben.
- Exponential-Einstellungen gehören in `settings/override/<file>.ini.append.php`, sofern eine Seite nichts anderes
  sagt; führen Sie nach einer Änderung `./console exp:velocity deploy` aus (oder leeren Sie den INI-Cache und laden Sie
  PHP-FPM neu).
- HAProxy-Änderungen: mit `haproxy -c -f /etc/haproxy/haproxy.cfg` prüfen, dann `systemctl reload haproxy` (sanft).

## Verwandte Seiten

- [Weitergeleitete Header und vertrauenswürdige Proxys](../../bc/6.0/vertrauenswuerdige-proxys.md)
- [Velocity-Protokolle](../../bc/6.0/velocity-protokolle.md)
- [Mehrere Web-Knoten (Hosting)](../../hilfe/hosting/betrieb/mehrere-web-knoten.md)
- [Zustandsprüfungen und Verfügbarkeit (Hosting)](../../hilfe/hosting/betrieb/zustandspruefungen-und-verfuegbarkeit.md)
- [Varnish vor Exponential](../varnish/README.md)
- [Cloudflare mit Exponential](../cloudflare/README.md)
- [Serverlos betreiben](../serverless/README.md)
- [Der Request Shield](../request-shield.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
