---
title: Fehlersuche bei HAProxy vor Exponential und eine Checkliste für das Go-Live
audience: admin, hosting, developer
summary: Die Probleme, die bei Exponential hinter HAProxy auftreten, und wie Sie sie finden und beheben - 503, wenn jeder Server ausgefallen ist, 504 Gateway Timeouts, die falsche Client-Adresse, Weiterleitungsschleifen bei https, gemischte Inhalte und http://-Links, Abweichungen beim PROXY-Protokoll, eine andere Website antwortet auf einen Namen, abgemeldete Benutzer, veraltete Seiten auf einem Knoten, Probleme mit HTTP/3, Alt-Svc und Zertifikaten, Drains, die gesetzt blieben - dazu die Checkliste vor dem Go-Live.
keywords: Fehlersuche, falsche Client-Adresse, Weiterleitungsschleife, gemischte Inhalte, abgemeldet, veralteter Cache, Zertifikat, Checkliste, Go-Live, HAProxy, troubleshooting, 503, no server available, 504, gateway timeout, timeout server, wrong client IP, REMOTE_ADDR, X-Forwarded-For, TrustedProxies, redirect loop, ERR_TOO_MANY_REDIRECTS, X-Forwarded-Proto, mixed content, http links, PROXY protocol mismatch, broken header, SSL_ERROR, wrong site, default_backend, signed out, sessions, stale cache, Alt-Svc, HTTP/3, QUIC, certificate, drain, checklist, go-live
type: guide
---
# Fehlersuche und Checkliste

[HAProxy-Anleitung](README.md) · Zurück: [Beispielkonfigurationen](beispielkonfigurationen.md)

## Inhalt

1. [Wo Sie zuerst nachsehen](#wo-sie-zuerst-nachsehen)
2. [503 Service Unavailable von HAProxy](#503-service-unavailable-von-haproxy)
3. [504 Gateway Timeout](#504-gateway-timeout)
4. [Die falsche Client-Adresse](#die-falsche-client-adresse)
5. [Weiterleitungsschleifen bei https](#weiterleitungsschleifen-bei-https)
6. [Gemischte Inhalte und http-Links](#gemischte-inhalte-und-http-links)
7. [Abweichung beim PROXY-Protokoll](#abweichung-beim-proxy-protokoll)
8. [Eine andere Website antwortet auf den Namen](#eine-andere-website-antwortet-auf-den-namen)
9. [Benutzer werden abgemeldet oder sehen veraltete Seiten](#benutzer-werden-abgemeldet-oder-sehen-veraltete-seiten)
10. [HTTP/3, Alt-Svc und Zertifikatsprobleme](#http3-alt-svc-und-zertifikatsprobleme)
11. [Ein Knoten, der nie wieder Verkehr bekommt](#ein-knoten-der-nie-wieder-verkehr-bekommt)
12. [Checkliste vor dem Go-Live](#checkliste-vor-dem-go-live)

## Wo Sie zuerst nachsehen

```bash
echo "show stat" | socat stdio /var/lib/haproxy/stats | cut -d, -f1,2,18,19 | grep -v -E ',(UP|OPEN|no check),'
journalctl -u haproxy --since "-1h" | grep -E 'is DOWN|is UP|backup|no server available'
curl -s -o /dev/null -w '%{http_code} %{time_total}\n' --resolve www.example.com:443:203.0.113.10 https://www.example.com/
curl -s -o /dev/null -w '%{http_code} %{time_total}\n' --resolve www.example.com:443:10.0.0.11 https://www.example.com/   # a node directly, where allowed
```

Vergleichen Sie die Antwort über den Load Balancer mit der Antwort jedes Knotens. Die Zeilen zu Zustandswechseln im Log
von HAProxy nennen den Grund (`Layer4 connection problem`, `Layer6 invalid response`, `Layer7 timeout`,
`Layer7 wrong status`).

## 503 Service Unavailable von HAProxy

HAProxy antwortet selbst mit `503` („No server is available to handle this request"), wenn kein Server des Backends die
Anfrage annehmen kann.

- **Jeder Server gleichzeitig DOWN, die Knoten in Ordnung:** Die Prüfungen sind für die Last zu streng
  (`timeout check` kürzer als die Antwort des Prüfziels unter Last, `fall` zu niedrig). Lockern Sie das Timing und
  fügen Sie eine Untergrenze mit Last-Resort-Servern hinzu ([Zustandsprüfungen](zustandspruefungen.md)).
- **Jeder Server im Drain:** Zwei Drains haben sich überschnitten, oder ein Knoten wurde herausgenommen, während der
  andere seine Prüfung nicht bestand. Setzen Sie einen zurück auf `ready` und führen Sie die Regel des letzten Servers
  ein ([Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md#die-regel-des-letzten-servers)).
- **Die Prüfung erwartet etwas, das die Website nicht mehr liefert:** eine geänderte Token-Datei, ein Weiterleitungsziel,
  ein Status. Führen Sie die Prüfung von Hand mit denselben Einstellungen für Host, SNI und PROXY aus.
- **`maxconn` erreicht:** `show info` (`CurrConns` gegenüber `MaxConn`) und `maxconn`/Warteschlange je Server (`qcur`).

Ein `503` mit `Retry-After` von der **Website** (nicht von HAProxy) ist der Wartungsmodus auf diesem Knoten; ein `503`
der Route `health/ready` nennt einen ausgefallenen Teil.

## 504 Gateway Timeout

HAProxy hat `timeout server` lang ohne Antwort gewartet.

- Eine lange Anfrage (Export, Import, ein großer Upload, eine langsame Suche): Erhöhen Sie `timeout server` für dieses
  Backend, oder verlagern Sie den Job auf die Konsole und einen Cron-Teil.
- Jede Anfrage auf einem Knoten langsam: Alle PHP-Worker sind belegt (PHP-FPM `pm.max_children`, Velocity-Worker). Die
  Statusseite des Knotens oder die Zahlen von Velocity zeigen wartende Anfragen; fügen Sie Worker hinzu oder senken Sie
  das Gewicht dieses Knotens.
- Anfragen, die auf den gemeinsamen Dateispeicher warten: Ein hängender NFS-Mount blockiert PHP. Prüfen Sie den Mount
  auf dem Knoten.
- Beim Beenden von TLS beantwortet ein Upstream-Timeout von nginx oder Velocity, das kürzer ist als das von HAProxy,
  Anfragen mit `502`/`504` vom Knoten: Sehen Sie im eigenen Fehlerlog des Knotens zur selben Zeit nach.

## Die falsche Client-Adresse

Anzeichen: Jeder Besucher hat in Logs, im Request Shield und im Audit-Log die Adresse des Load Balancers (oder die von
Cloudflare); Anmeldesperren treffen alle gleichzeitig.

| Prüfung | Behebung |
|---|---|
| Sieht der Webserver des Knotens den Besucher? (sein Zugriffslog) | PROXY-Protokoll auf beiden Seiten mit `set_real_ip_from` für den Load Balancer, oder `RemoteIPProxyProtocol On` |
| Sieht PHP den Besucher? (`REMOTE_ADDR` im Adresstest der Debug-Leiste) | der Webserver gibt die wiederhergestellte Adresse weiter (`fastcgi_param REMOTE_ADDR $remote_addr`, oder `X-Forwarded-For` an ein vertrauendes Velocity) |
| HTTP-Modus: Steht der Load Balancer in `TrustedProxies[]` und ist `ClientIpByCustomHTTPHeader=X-Forwarded-For` gesetzt? | ergänzen ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)) |
| Velocity: Steht der Peer in `velocity.ini [ServerSettings] TrustedProxies[]`? | ergänzen, die Engine neu starten |
| Hinter Cloudflare: Wird `CF-Connecting-IP` nur aus den Bereichen von Cloudflare verwendet, und sind die Bereiche aktuell? | [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md) |

## Weiterleitungsschleifen bei https

Der Browser meldet „zu viele Weiterleitungen": HTTPS erreicht HAProxy, HAProxy schickt HTTP an den Knoten, und die
Website, die `https` nicht glaubt, leitet erneut auf `https://` weiter.

- HAProxy setzt `X-Forwarded-Proto: https` im HTTPS-Frontend (`http-request set-header`, nicht vom Besucher
  übernommen).
- Der Peer, den PHP sieht, ist vertrauenswürdig: die Adresse von HAProxy in `TrustedProxies[]`, oder das lokale
  nginx/Apache, das weiterleitet (Loopback, standardmäßig vertrauenswürdig), gibt `X-Forwarded-Proto` weiter.
- Velocity 0.0.4.44 oder neuer glaubt `X-Forwarded-Proto` nur von seinen vertrauenswürdigen Peers: Tragen Sie HAProxy
  dort ein.
- Eine Weiterleitung auf HTTPS sowohl in HAProxy als auch in einer Regel, die auf dem Knoten `$scheme`/`HTTPS` prüft:
  Behalten Sie eine.
- Exponential Platform: die Adresse von HAProxy in `TRUSTED_PROXIES`; bei Releases, die es nicht lesen, ergänzen Sie
  die Einstellung `framework.trusted_proxies` ([PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md)).

## Gemischte Inhalte und http-Links

Seiten laden über HTTPS, enthalten aber `http://`-Links, -Bilder oder -Formularziele, oder dem Sitzungs-Cookie fehlt
`Secure`. Dieselbe Ursache wie bei der Weiterleitungsschleife, nur ohne Schleife: Der Kernel glaubt nicht, dass die
Anfrage HTTPS ist. Beheben Sie die Vertrauenskette oben und leeren Sie dann die Caches, die die Seiten gespeichert
haben (View-Cache, HTTP-Cache, Antwort-Cache von Velocity, jeder Front-Cache). Ein fest eingetragenes `http://` in einem
Template oder in `SiteURL` ist eine eigene Korrektur.

## Abweichung beim PROXY-Protokoll

| Anzeichen | Ursache |
|---|---|
| nginx protokolliert `broken header` und schließt Verbindungen; Prüfungen von HAProxy zeigen `Layer4`/`Layer6`-Fehler | HAProxy sendet kein PROXY (`send-proxy-v2` fehlt an der Server-Zeile, oder `check-send-proxy` fehlt an der Prüfung) an einen Port, der es erwartet |
| Besucher erhalten TLS-Fehler (`SSL_ERROR_RX_RECORD_TOO_LONG`, `wrong version number`) oder ein `400 Bad Request` | HAProxy sendet PROXY an einen Port, der es nicht erwartet: Der Knoten liest die PROXY-Zeile als TLS oder HTTP |
| Direkte Anfragen an einen Knoten scheitern an einem Port, der über HAProxy funktioniert | erwartet: Dieser Port verlangt den PROXY-Header; verwenden Sie für lokale Tests einen anderen Port |
| Anfragen über den eigenen Port von Velocity scheitern, nachdem `send-proxy-v2` hinzugefügt wurde | der Listener von Velocity nimmt das PROXY-Protokoll nicht an; setzen Sie nginx davor, oder verwenden Sie den HTTP-Modus mit `X-Forwarded-For` |

Ändern Sie beide Seiten in einem Schritt (`listen ... proxy_protocol` des Knotens und `send-proxy-v2` mit
`check-send-proxy` in HAProxy), oder verwenden Sie für die PROXY-Variante einen neuen Port und stellen Sie HAProxy darauf
um.

## Eine andere Website antwortet auf den Namen

- Der Name fehlt in den `use_backend`-Regeln des Frontends und landete im `default_backend`, oder eine Suffix-Regel
  (`-m end .example.com`) kam vor der exakten Regel einer anderen Website.
- Auf dem Knoten fehlt der Name im `server_name` der Website (oder in der Alias-Liste der Host-Namen im
  Control Panel), sodass der Standard-Virtual-Host des Knotens antwortete. Eine Prüfung mit
  `expect string "<site token>"` erkennt das; eine Prüfung, die jedes `200` akzeptiert, nicht.
- Bei HTTP/3 wurden die Regeln des QUIC-Frontends nicht neu erzeugt, nachdem sich das TCP-Frontend geändert hatte.

## Benutzer werden abgemeldet oder sehen veraltete Seiten

- **Abgemeldet beim Wechsel zwischen Knoten:** Sitzungen sind nicht geteilt. `Handler=ezpSessionHandlerDB` oder ein
  gemeinsamer Sitzungsspeicher in Redis/Valkey ([Sitzungen](sitzungen-dateien-und-caches.md#sitzungen)); prüfen Sie, dass
  der Valkey-/Redis-Server keine Sitzungsschlüssel verdrängt.
- **Abgemeldet nach einem Drain:** Sticky Sessions mit Sitzungen in Dateien: Teilen Sie stattdessen die Sitzungen.
- **Eine Seite ist auf einem Knoten aktuell und auf einem anderen veraltet:** Ein Cache, der zu jedem Knoten gehört,
  wurde dort nicht geleert (HTTP-Cache ohne `SharedStateDir`, Antwort-Cache von Velocity, ein nginx-Microcache, der
  lokale HTTP-Cache von Symfony bei Platform). Siehe [Caches auf jedem Knoten](sitzungen-dateien-und-caches.md#caches-auf-jedem-knoten).
- **Ein hochgeladenes Bild fehlt auf einem Knoten:** Gespeicherte Dateien liegen nicht im DFS-Cluster, oder die
  Freigabe ist auf diesem Knoten nicht eingebunden.

## HTTP/3, Alt-Svc und Zertifikatsprobleme

- **Browser verwenden nie HTTP/3:** kein Header `Alt-Svc` an den TCP-Antworten (beim Durchreichen müssen die Knoten ihn
  senden; in nginx muss jeder Block, der eigene Header setzt, `add_header Alt-Svc` wiederholen), UDP 443 in einer
  Firewall geschlossen, oder der Build von HAProxy hat kein QUIC (`haproxy -vv`).
- **Langsame erste Anfragen oder gescheiterte Handshakes bei manchen Namen:** `Alt-Svc` für einen Namen angekündigt,
  dessen Zertifikat das QUIC-Frontend nicht hat oder nur in einer abgelaufenen Fassung. Kündigen Sie nur die Namen an,
  deren aktuelles Zertifikat auf dem Load Balancer liegt, und aktualisieren Sie beides aus derselben Erneuerung.
- **HTTP/3 dient, während der TCP-Weg im Drain ist, oder umgekehrt:** Die HTTP/3-Server folgen ihren TCP-Zwillingen
  nicht per `track`.
- **Namen hinter Cloudflare:** HTTP/3 für ihre Besucher liegt bei Cloudflare; das QUIC-Frontend von HAProxy sieht sie
  nie.
- **TLS-Sitzungen werden über Knoten hinweg nicht wieder aufgenommen:** Die Knoten verwenden unterschiedliche
  Session-Ticket-Schlüssel ([Sitzungswiederaufnahme](http2-und-http3.md#sitzungswiederaufnahme-über-knoten-hinweg)).

## Ein Knoten, der nie wieder Verkehr bekommt

- Noch im Drain oder in Wartung von einem unterbrochenen Deployment: `show servers state` zeigt seinen
  Verwaltungszustand; setzen Sie ihn auf `ready` (nachdem Sie ihn geprüft haben). Suchen Sie nach jedem unterbrochenen
  Vorgang nach zurückgebliebenen Drains.
- Abgeschalteter Agent: `disable agent` bleibt mit einer Server-State-Datei über Reloads bestehen;
  `enable agent <backend>/<server>`.
- Laufzeitgewicht 0 von einem Werkzeug, das Gewichte ändert: der eigene Zustand oder das Log des Werkzeugs, dann
  `set weight`.
- Ein `track` auf einen Server, der in einem anderen Backend DOWN ist: Der verfolgte Server entscheidet.

## Checkliste vor dem Go-Live

1. Jeder Name jeder Website wird über TCP 443, Port 80 und (falls verwendet) UDP 443 zum richtigen Backend geroutet; ein
   unbekannter Name bekommt nichts Nützliches.
2. Jeder Knoten beantwortet jeden Namen für sich, mit einem gültigen Zertifikat (auf jedem Knoten dasselbe, mit
   ausreichend Restlaufzeit).
3. Die Adresse des Besuchers erreicht Webserver, PHP, den Request Shield und die Logs; ein gefälschtes
   `X-Forwarded-For` oder `X-Forwarded-Proto`, am Load Balancer vorbei gesendet, ändert nichts; die Knoten-Ports nehmen
   nur den Load Balancer an.
4. `https` wird geglaubt: keine `http://`-Links, keine Weiterleitungsschleife, Sitzungs-Cookie mit `Secure`.
5. Zustandsprüfungen: Wird die Website auf einem Knoten abgeschaltet, ist dieser Knoten draußen; eine Lastspitze nimmt
   nicht alle Knoten heraus; Last-Resort-Server sind vorhanden; reine Beobachtungsprüfungen von PHP alarmieren.
6. Sitzungen geteilt (oder sticky, mit akzeptierten Folgen); gespeicherte Dateien im DFS-Cluster; Cache-Leerungen
   erreichen jeden Knoten und jeden vorgeschalteten Cache.
7. Drain, Deployment und `ready` Knoten für Knoten ohne gescheiterte Anfrage; ein Reload behält Drains
   (Server-State-Datei).
8. Rate Limits und Timeouts gesetzt und getestet; Monitore und Absender von Leerungen ausgenommen.
9. Alarme für „ein Backend liefert nichts aus", „läuft auf Last Resort", „PHP scheitert auf einem Knoten",
   zurückgebliebene Drains.
10. HTTP/2 für Besucher; HTTP/3 nur für Namen, deren Zertifikat das QUIC-Frontend hat; `Alt-Svc` geprüft.
11. Eine datierte Kopie der funktionierenden `haproxy.cfg` und das Verfahren, sie wiederherzustellen.
12. Exponential Platform: `TRUSTED_PROXIES`, der Sitzungs-Handler, der HTTP-Cache (Varnish für mehrere Knoten) und die
    DFS-Einstellungen auf jedem Knoten geprüft.

## Verwandte Seiten

- [Installation: Fehlerbehebung](../../installation/12-fehlerbehebung.md)
- [Varnish: Fehlersuche](../varnish/fehlersuche.md)
- [Cloudflare: Betrieb und Checkliste](../cloudflare/betrieb-und-checkliste.md)
- [Checkliste für den Start einer Kunden-Website (Hosting)](../../hilfe/hosting/checklisten/checkliste-fuer-den-start-einer-kunden-website.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
