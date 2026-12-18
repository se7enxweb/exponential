---
title: HAProxy-Zustandsprüfungen für Exponential
audience: admin, hosting
summary: Zustandsprüfungen, die HAProxy sagen, ob ein Exponential-Knoten wirklich ausliefern kann - was jede Prüfung belegt (TCP, ein statisches Token, die eigene Token-Datei der Website, die Route health/ready der Inhalts-API, /Q/health von Velocity, eine Seite), Prüfen durch das PROXY-Protokoll und TLS mit SNI, tolerante Zeiten, die Lastspitzen überstehen, eine TCP-Untergrenze mit Last-Resort-Servern, damit ein Backend nie leer ist, Beobachtungs-Backends, die melden, ohne Server herauszunehmen, Gewichte per agent-check aus der CPU des Knotens und der Wartungsmodus.
keywords: HAProxy, Zustandsprüfung, option httpchk, http-check send, http-check expect, check-ssl, check-sni, check-alpn, check-send-proxy, inter, fastinter, downinter, fall, rise, timeout check, observe layer7, track, Backup, Last Resort, agent-check, agent-port, agent-inter, Gewicht, Drain, /api/content/v1/health/ready, /api/content/v1/health/live, EnabledSetList, health, /Q/health, Wartungsmodus, 503, Retry-After, exp-cluster-health, health check, last resort, weight, maintenance mode
type: guide
---
# Zustandsprüfungen

[HAProxy-Anleitung](README.md) · Zurück: [PROXY-Protokoll und Besucheradressen](proxy-protokoll-und-besucheradressen.md) · Weiter: [Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md)

## Inhalt

1. [Was eine Prüfung belegen sollte](#was-eine-prüfung-belegen-sollte)
2. [Die Prüfziele, die Exponential bietet](#die-prüfziele-die-exponential-bietet)
3. [Prüfen durch TLS und das PROXY-Protokoll](#prüfen-durch-tls-und-das-proxy-protokoll)
4. [Zeiten: schnell genug, aber tolerant](#zeiten-schnell-genug-aber-tolerant)
5. [Eine Untergrenze, damit ein Backend nie leer ist](#eine-untergrenze-damit-ein-backend-nie-leer-ist)
6. [Reine Beobachtungsprüfungen für PHP](#reine-beobachtungsprüfungen-für-php)
7. [Agent-Prüfungen: Gewicht aus der CPU des Knotens](#agent-prüfungen-gewicht-aus-der-cpu-des-knotens)
8. [Wartungsmodus](#wartungsmodus)
9. [Exponential Platform](#exponential-platform)

## Was eine Prüfung belegen sollte

Eine Prüfung entscheidet, ob echte Besucher zu einem Knoten geschickt werden. Sie muss:

- **scheitern, wenn die Website** auf diesem Knoten **nicht ausliefern kann**: die Website dort abgeschaltet, PHP oder
  Velocity tot, die Datenbank nicht erreichbar, die falsche Website antwortet für den Namen;
- **nicht scheitern, wenn der Knoten nur beschäftigt ist**, sonst scheitern bei einer Lastspitze alle Knoten zusammen
  und das Backend liefert gar nichts mehr aus;
- **billig sein**: keine Sitzung, kein Cache-Eintrag pro Anfrage, kein vollständiges Rendern einer Seite alle zwei
  Sekunden pro Backend;
- **nie gecacht werden** von einem Cache vor PHP (ein gecachtes `200` verdeckt einen toten Knoten).

Keine einzelne Prüfung leistet all das. Die Produktivkonfiguration kombiniert eine lastunabhängige Prüfung, die über den
Verkehr entscheidet, eine Untergrenze und reine Beobachtungsprüfungen für PHP, die Alarm geben, wie unten beschrieben.

## Die Prüfziele, die Exponential bietet

| Ziel | Was ein `200` belegt | Hinweise |
|---|---|---|
| Ein TCP-Verbindungsaufbau | etwas lauscht | ein voreingestellter virtueller Host antwortet für jeden Namen: allein nicht genug |
| Eine statische Token-Datei, die der Webserver des Knotens beantwortet | der Knoten und sein vorderer Webserver laufen | lastunabhängig; sagt nichts über PHP |
| Eine Token-Datei der Website (`/exp-cluster-health.txt` mit `exp-cluster-health <domain>`) | das Dokumentenverzeichnis dieser Website wird für diesen Namen ausgeliefert | ein Knoten, auf dem die Website abgeschaltet ist, antwortet mit dem Inhalt einer anderen Website und scheitert am `expect string` |
| `/api/content/v1/health/live` | PHP antwortet über den Kernel | braucht die Inhalts-API und die Funktionsgruppe `health` |
| `/api/content/v1/health/ready` | PHP, die Datenbank, `var`, der Cache und der Speicher antworten; `503`, wenn eines scheitert | die beste Anwendungsprüfung; dieselben Voraussetzungen |
| `/Q/health` von Velocity | der Velocity-Prozess antwortet `{"status":"ok"}` | rendert die Website nicht |
| Eine kleine öffentliche Seite | der ganze Stapel rendert | am schwersten; darf keine Sitzung starten |

Schalten Sie die Zustandsrouten ein:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

Anonyme Antworten von `live` und `ready` können `[ContentApiSettings] AnonymousMaxAge` Sekunden lang von einem Cache am
Ursprung gehalten werden (der Antwort-Cache von Velocity, ein nginx-Microcache); nehmen Sie die Route von solchen Caches
aus oder senken Sie diesen Wert, wenn jede Prüfung PHP erreichen muss. Siehe [Zustand und Status](../../headless/zustand-und-status.md).

## Prüfen durch TLS und das PROXY-Protokoll

Die Prüfung sollte denselben Weg nehmen wie ein Besucher. Mit TLS-Durchreichen und dem PROXY-Protokoll:

```haproxy
backend be_example_https
    mode tcp
    option httpchk
    http-check connect default
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com hdr User-Agent haproxy-check
    http-check expect status 200
    server node1 10.0.0.11:9444 send-proxy-v2 check check-send-proxy check-ssl check-sni www.example.com check-alpn http/1.1 verify none
```

- `check-send-proxy` schickt mit der Prüfung einen PROXY-Header; ohne ihn weist ein PROXY-Port die Prüfung ab und der
  Server ist DOWN, obwohl er funktioniert.
- `check-ssl check-sni <name>` lässt den Knoten das Zertifikat und den virtuellen Host der Website wählen;
  `check-alpn http/1.1` hält die Prüfung auf HTTP/1.1, auch wenn der Port HTTP/2 anbietet.
- `hdr Host <name>` ist Pflicht: Ohne ihn antwortet der voreingestellte virtuelle Host des Knotens.
- Geben Sie der Prüfung einen eigenen `User-Agent`, damit Sie sie aus Statistiken, Aufrufzählern und dem Request
  Shield ausnehmen können.
- `http-check expect status 301` mit `http-check expect hdr name location value -m str https://www.example.com/...`
  prüft die Weiterleitung des HTTP-Backends: Ein Knoten, der für den Namen antwortet, leitet auf die eigene HTTPS-URL
  der Website weiter.

## Zeiten: schnell genug, aber tolerant

```haproxy
backend be_example_https
    default-server inter 3s fastinter 1s downinter 3s fall 5 rise 2
    timeout check 10s
    option redispatch
    retries 3
```

- `inter` ist das Intervall im Zustand UP, `fastinter` während ein Server hoch- oder herunterfährt, `downinter` im
  Zustand DOWN.
- `fall 5` nimmt einen Server nach fünf Fehlschlägen in Folge heraus; `rise 2` setzt ihn nach zwei Erfolgen wieder
  ein.
- `timeout check` muss länger sein als die langsamste normale Antwort des Prüfziels unter Last. Eine Prüfung einer
  PHP-Route mit `timeout check 2s` nahm im Produktivbetrieb bei Lastspitzen beide Knoten zusammen heraus; `5s` bis
  `10s` mit `fall 3` bis `fall 5` beendeten das, während ein toter Knoten (Verbindung abgelehnt) weiterhin sofort
  herausfällt.
- `option redispatch` mit `retries 3` schickt eine Anfrage, deren Verbindung abgelehnt wurde, an einen anderen Server,
  sodass ein gerade ausgefallener Knoten einen Wiederholungsversuch kostet, keine Fehlerseite.
- Ein hängender Knoten (nimmt an, antwortet nie) fällt nach etwa `fall` x (`inter` + `timeout check`) heraus; wählen
  Sie die Werte danach, wie lange ein hängender Knoten Verkehr bekommen darf.

## Eine Untergrenze, damit ein Backend nie leer ist

Wenn alle Server eines Backends ihre Prüfung zugleich nicht bestehen, antwortet HAProxy allen mit `503`. Eine
Lastspitze kann das mit den Anwendungsprüfungen aller Knoten gemeinsam tun. Die Produktivkonfiguration fügt daher pro
Knoten einen `backup`-Server hinzu, der nicht die Anwendung prüft, sondern **einer einfachen TCP-Prüfung** des vorderen
Webservers des Knotens in einem eigenen Backend ohne Verkehr **folgt**:

```haproxy
backend be_node_floor
    # no traffic: a TCP connect (with the PROXY header) to each node's front web server
    default-server inter 3s fastinter 1s downinter 3s fall 3 rise 2
    timeout check 5s
    server node1 10.0.0.11:9081 check check-send-proxy
    server node2 10.0.0.12:9081 check check-send-proxy

backend be_example_https
    # ... checked servers as above ...
    server lastresort_node1 10.0.0.11:9444 send-proxy-v2 backup track be_node_floor/node1
    server lastresort_node2 10.0.0.12:9444 send-proxy-v2 backup track be_node_floor/node2
```

- Backups liefern nur aus, wenn alle regulären Server DOWN, im Drain oder auf Gewicht 0 sind; im Normalbetrieb tun sie
  also nichts.
- Ein Knoten, der wirklich ausgefallen ist (Verbindungen ablehnt), scheitert auch an der Untergrenze, also wird seine
  Last-Resort-Zeile nicht verwendet.
- Die Entscheidung ist in jedem Fall dieselbe wie ohne Untergrenze, außer in einem: „Alle Anwendungsprüfungen scheitern,
  die Knoten laufen" liefert jetzt Seiten aus (vielleicht langsam) statt `503`.

Die Zustandsprüfung, die im Produktivbetrieb über den Verkehr entscheidet, ist selbst lastunabhängig: Das vordere nginx
des Knotens beantwortet eine Token-URL auf einem reservierten Host-Namen, ohne PHP zu berühren
(`location = /exp-lb-health.txt { return 200 "exp-lb-health\n"; }` mit `Cache-Control: no-store`), geprüft mit
`fall 5 rise 2`. Ob PHP antwortet, wird getrennt beobachtet.

## Reine Beobachtungsprüfungen für PHP

Ein Backend ohne Verkehr kann eine strengere Anwendungsprüfung enthalten, die nur **meldet**:

```haproxy
backend watch_example
    # no use_backend points here: this backend only checks and reports
    default-server inter 10s fastinter 5s downinter 10s fall 3 rise 2
    timeout check 10s
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com
    http-check expect status 200
    server node1 10.0.0.11:9444 check check-send-proxy check-ssl check-sni www.example.com verify none
    server node2 10.0.0.12:9444 check check-send-proxy check-ssl check-sni www.example.com verify none
```

Alarmieren Sie, wenn ein Beobachtungsserver DOWN ist, während der Verkehrsserver desselben Knotens UP ist: Der
Webserver des Knotens antwortet, PHP aber nicht, und das braucht einen Menschen (oder einen automatischen Neustart von
PHP-FPM oder Velocity), kein stilles Failover. Der Stats-Socket zeigt beides (`show stat`,
[Sicherheit, Logs und Überwachung](sicherheit-logs-und-ueberwachung.md)).

Wenn Sie lieber PHP direkt über den Verkehr entscheiden lassen, verwenden Sie `/api/content/v1/health/ready` als
Verkehrsprüfung mit toleranten Zeiten und der Untergrenze oben; das ist die einfachere Einrichtung für eine einzelne
Website.

## Agent-Prüfungen: Gewicht aus der CPU des Knotens

`agent-check` lässt ein kleines Programm auf dem Knoten HAProxy sagen, wie viel Verkehr es haben möchte. HAProxy
verbindet sich alle `agent-inter` mit dem Port des Agenten und liest eine Zeile:

```haproxy
server node1 10.0.0.11:9444 send-proxy-v2 weight 100 agent-check agent-addr 10.0.0.11 agent-port 9777 agent-inter 15s
```

| Der Agent antwortet | HAProxy tut |
|---|---|
| `up 60%` | hält den Server UP mit 60 % seines konfigurierten Gewichts |
| `drain` | keine neuen Verbindungen; bestehende laufen zu Ende |
| `maint`, `down` | nimmt ihn heraus |
| `ready`, `up` | setzt ihn wieder in Betrieb |

Im Produktivbetrieb antwortet der Agent nur `up <pct>%`, wobei `<pct>` der kleinere Wert aus dem Leerlaufanteil der CPU
des Knotens und einer Kurve der Last pro Kern ist, begrenzt auf 10 bis 100 und nie 0. Er antwortet nie `drain` oder
`ready`: HAProxy wendet `ready` wie einen Befehl eines Operators an, und das hob gezielt gesetzte Drains für
Deployments wieder auf. Einen Knoten herauszunehmen bleibt den Drain-Werkzeugen überlassen
([Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md)). Ein minimaler Agent:

```python
#!/usr/bin/env python3
# Reply "up <pct>%" from the idle CPU share over one second; listen on the private network only.
import socket, time
def idle():
    a = [int(x) for x in open('/proc/stat').readline().split()[1:]]
    time.sleep(1)
    b = [int(x) for x in open('/proc/stat').readline().split()[1:]]
    d = [y - x for x, y in zip(a, b)]
    return (d[3] + d[4]) / max(sum(d), 1)      # idle + iowait
s = socket.create_server(('10.0.0.11', 9777))
while True:
    c, _ = s.accept()
    pct = max(10, min(100, int(idle() * 100)))
    c.sendall(b'up %d%%\n' % pct)
    c.close()
```

Diese Skizze misst pro Verbindung; ein Agent für den Produktivbetrieb misst im Hintergrund und antwortet sofort, läuft
als nicht privilegierter Benutzer und ist nur vom Load Balancer aus erreichbar (Firewall). Ein Agent, der nicht
antwortet, lässt den Server, wie er war.

## Wartungsmodus

Der Wartungsmodus von Exponential ([Wartungsmodus](../wartungsmodus.md)) beantwortet Seiten und die API mit
`503 Service Unavailable`, `Retry-After` und `no-store`. Eine Prüfung auf eine Seite oder auf
`/api/content/v1/health/ready` nimmt den Knoten dann von selbst heraus. Eine lastunabhängige Token-Prüfung tut das
nicht; setzen Sie den Knoten zuerst in den Drain ([Gewichte, Drain und Deployments](gewichte-drain-und-deployments.md)).

## Exponential Platform

Platform-Websites haben keine Routen `/api/content/v1/health/*`. Verwenden Sie für das Routing eine Token-Datei der
Website in `public/` (eine statische Datei, die der Webserver ausliefert, mit dem Namen der Website, geprüft mit
`expect string`) und für die reine Beobachtungsprüfung eine kleine anonyme Seite, die keine Sitzung startet. `/Q/health`
von Velocity funktioniert für Platform-Websites, die Velocity ausliefert, genauso. Nehmen Sie den Pfad der Prüfung aus
dem Cache von Varnish oder Symfony aus, sonst liest die Prüfung eine gecachte Antwort.

## Verwandte Seiten

- [Zustandsprüfungen und Verfügbarkeit (Hosting)](../../hilfe/hosting/betrieb/zustandspruefungen-und-verfuegbarkeit.md)
- [Zustand und Status (Inhalts-API)](../../headless/zustand-und-status.md)
- [Cloudflare: Cluster und Ausfallsicherheit](../cloudflare/cluster-und-ausfallsicherheit.md#zustandsprüfungen)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
