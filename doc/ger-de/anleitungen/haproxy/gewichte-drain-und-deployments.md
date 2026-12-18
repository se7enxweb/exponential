---
title: Gewichte, Drain und Deployments ohne Ausfallzeit mit HAProxy und Exponential
audience: admin, hosting
summary: Ein Exponential-Cluster hinter HAProxy ohne Ausfallzeit betreiben - Gewichte und Backup-Server, sie zur Laufzeit über den Stats-Socket ändern, Drain und Wartung, die Regel des letzten Servers, die nie den letzten dienenden Knoten gehen lässt, Gewichte, die einem Knoten folgen, von dem der Server abhängt, sanfte Reloads, die den Laufzeitzustand behalten, und die Reihenfolge eines Deployments (Drain, exp:velocity deploy, Prüfung, ready) Knoten für Knoten.
keywords: HAProxy, Gewicht, Backup, Laufzeitzustand, Stats-Socket, Drain, Wartung, letzter Server, sanfter Reload, Deployment ohne Ausfallzeit, rollendes Deployment, Abhängigkeitsgewicht, Hysterese, weight, backup, set weight, set server state drain, maint, ready, stats socket, socat, server-state-file, load-server-state-from-file, show servers state, graceful reload, systemctl reload haproxy, haproxy -c, zero downtime, rolling deploy, drain, maintenance, last server, exp:velocity deploy, PHP-FPM reload, maintenance mode, dependency weight, hysteresis
type: guide
---
# Gewichte, Drain und Deployments

[HAProxy-Anleitung](README.md) · Zurück: [Zustandsprüfungen](zustandspruefungen.md) · Weiter: [Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md)

## Inhalt

1. [Gewichte und Backup-Server](#gewichte-und-backup-server)
2. [Den Zustand zur Laufzeit ändern](#den-zustand-zur-laufzeit-ändern)
3. [Die Regel des letzten Servers](#die-regel-des-letzten-servers)
4. [Gewichte, die einer Abhängigkeit folgen](#gewichte-die-einer-abhängigkeit-folgen)
5. [HAProxy neu laden, ohne etwas zu verlieren](#haproxy-neu-laden-ohne-etwas-zu-verlieren)
6. [Wartung Knoten für Knoten](#wartung-knoten-für-knoten)
7. [Ein Deployment ohne Ausfallzeit](#ein-deployment-ohne-ausfallzeit)
8. [Exponential Platform](#exponential-platform)

## Gewichte und Backup-Server

```haproxy
backend be_example_https
    balance roundrobin
    server node1 10.0.0.11:9444 send-proxy-v2 check weight 100
    server node2 10.0.0.12:9444 send-proxy-v2 check weight 100
    server node3 10.0.0.13:9444 send-proxy-v2 check weight 30
    server standby 10.0.0.14:9444 send-proxy-v2 check backup inter 30s
```

- Ein Server erhält Verkehr im Verhältnis zu seinem Gewicht (1 bis 256): hier 100 : 100 : 30.
- Gewicht 0 erhält keinen neuen Verkehr, wie bei einem Drain, aber der Server bleibt für die Prüfungen UP.
- `backup`-Server erhalten Verkehr nur, wenn kein regulärer Server es kann; `inter 30s` prüft einen Standby seltener.
- Gewichten Sie danach, was ein Knoten neben seiner übrigen Arbeit aufnehmen kann, nicht allein nach seiner Größe. Ein
  Knoten, der auch eine Datenbank betreibt, dient im Produktivbetrieb mit einem niedrigeren Gewicht.
- `balance roundrobin` passt zu Seitenanfragen; `balance leastconn` passt zu Backends mit langen Anfragen (Exporte,
  Importe, die Administration einer stark besuchten Website).

## Den Zustand zur Laufzeit ändern

Der Stats-Socket (`stats socket /var/lib/haproxy/stats mode 600 level admin` in `global`) ändert Server ohne Reload:

```bash
S=/var/lib/haproxy/stats
echo "show servers state be_example_https" | socat stdio $S
echo "set server be_example_https/node1 state drain" | socat stdio $S   # no new connections
echo "set server be_example_https/node1 state maint" | socat stdio $S   # out, even for checks
echo "set server be_example_https/node1 state ready" | socat stdio $S   # back in
echo "set weight be_example_https/node3 10" | socat stdio $S            # runtime weight
```

- **drain**: Bestehende Verbindungen und persistente Sitzungen laufen zu Ende, neue gehen anderswohin. Verwenden Sie
  es vor Arbeiten an einem Knoten.
- **maint**: Der Server ist sofort draußen und seine Prüfungen stoppen. Verwenden Sie es, wenn der Knoten nicht
  erreichbar sein wird.
- Ändern Sie das HTTP- und das HTTPS-Backend einer Website gemeinsam (oder lassen Sie die HTTPS-Server den HTTP-Servern
  per `track` folgen).
- Änderungen zur Laufzeit gehen bei einem Reload verloren, außer die Server-State-Datei wird verwendet (unten).

## Die Regel des letzten Servers

Die meisten Ausfälle hinter einem Load Balancer im Produktivbetrieb wurden nicht durch einen ausfallenden Knoten
verursacht, sondern dadurch, dass ein Knoten per Drain herausgenommen wurde, während der andere seine Prüfungen nicht
bestand, oder dadurch, dass sich zwei Drains verschiedener Knoten in einem Backend überschnitten. Die Regel, die das
behoben hat:

> Ein Server darf ein Backend nur verlassen (Drain, Wartung, ein Neustart der Engine dahinter), solange **jeder andere
> Server dieses Backends** UP ist, ein Gewicht über 0 hat und die eigene Zustandsprüfung des Backends genau jetzt
> besteht.

- Prüfen Sie das unmittelbar vor der Änderung, unter einer Sperre auf dem Load Balancer, damit zwei Administratoren
  oder zwei Skripte nie beide durchkommen.
- Prüfen Sie die anderen Server mit der eigenen Prüfung des Backends (PROXY-Header, TLS, SNI, URI, `Host`, erwartete
  Antwort), nicht mit einer anderen Anfrage.
- Beobachten Sie weiter, solange der Server im Drain ist, und nehmen Sie ihn sofort wieder herein, wenn die anderen
  nicht mehr dienen.
- Last-Resort-Server ([Zustandsprüfungen](zustandspruefungen.md)) zählen nicht als „andere Server".
- Eine Implementierung, die jedes Werkzeug verwendet, das Drains setzt (Deployment-Skripte, Neustarts der Engine,
  Wartung), und eine Prüfung, die Skripte meldet, die selbst `set server ... state drain` an den Socket schreiben.

## Gewichte, die einer Abhängigkeit folgen

Ein Web-Knoten kann nur so schnell sein wie ein anderer Knoten, von dem er abhängt: Ein Knoten, dessen
Datenbank-Primary oder gemeinsamer Dateispeicher auf einem ausgelasteten Nachbarn liegt, wird langsamer als der Nachbar
selbst. Der Produktivbetrieb senkt das Gewicht eines solchen Knotens (50 auf 5, nie 0) nach zwei Messungen in Folge, in
denen die Last des Nachbarn über einer Schwelle liegt, und stellt es nach fünf Messungen unter einer niedrigeren
Schwelle wieder her. Der Abstand zwischen beiden Schwellen (Hysterese) verhindert ein Hin- und Herspringen des Gewichts;
eine fehlende Messung ändert nie etwas; die Regel des letzten Servers gilt. Kombinieren Sie das nicht mit einem
Agent-Check auf demselben Server: Beide würden sein Gewicht setzen.

## HAProxy neu laden, ohne etwas zu verlieren

```haproxy
global
    server-state-file /var/lib/haproxy/server-state
defaults
    load-server-state-from-file global
```

```bash
haproxy -c -f /etc/haproxy/haproxy.cfg                                   # check first, always
echo "show servers state" | socat stdio /var/lib/haproxy/stats > /var/lib/haproxy/server-state
systemctl reload haproxy                                                 # graceful
```

- Ein Reload startet neue Prozesse mit der neuen Konfiguration; alte Prozesse beenden ihre Verbindungen. Keine
  Verbindung eines Besuchers wird abgebrochen.
- Wenn Sie `show servers state` unmittelbar vor dem Reload in die State-Datei schreiben, übernehmen die neuen Prozesse
  Drains, Wartung und Laufzeitgewichte (als Schritt in `ExecReload` oder in Ihrem Werkzeug zum Anwenden). Ohne das setzt
  ein Reload jeden Server auf das zurück, was die Datei sagt, was einen Knoten mitten in seinem Deployment wieder in
  Betrieb nehmen kann.
- Ein zur Laufzeit abgeschalteter Server bleibt über Reloads hinweg abgeschaltet, wenn die State-Datei ihn mitführt; das
  gilt auch für Agents, die mit `disable agent` abgeschaltet wurden. Schalten Sie sie mit `enable agent
  <backend>/<server>` wieder ein.
- Ändern Sie jeweils die Backends einer Website, prüfen Sie, wenden Sie an, vergleichen Sie den Laufzeitzustand vorher
  und nachher, und behalten Sie eine datierte Kopie jeder Konfiguration, die Sie ersetzen.
- Wenn ein Werkzeug Teile von `haproxy.cfg` erzeugt, muss es beim nächsten Lauf die Optionen je Server (Gewichte,
  Agent-Optionen, `disabled`) behalten; kennzeichnen Sie erzeugte Blöcke, damit niemand sie von Hand bearbeitet.

## Wartung Knoten für Knoten

1. Nehmen Sie den Knoten in jedem Backend der Website per Drain heraus (zuerst die Regel des letzten Servers).
2. Warten Sie, bis seine Verbindungen beendet sind: `show servers conn` oder die Spalte `scur` von `show stat` bei 0,
   oder eine feste Zeit, die länger ist als Ihre langsamste Anfrage.
3. Erledigen Sie die Arbeit: Aktualisierung, Neustart, Reboot. Der Wartungsmodus von Exponential antwortet auf diesem
   Knoten mit `503` und `Retry-After`, falls Besucher ihn noch direkt erreichen könnten.
4. Prüfen Sie den Knoten unter seiner eigenen Adresse (`curl --resolve www.example.com:443:10.0.0.11
   https://www.example.com/`), dann die Health-Route.
5. Setzen Sie ihn auf `ready`, beobachten Sie, wie er Verkehr übernimmt, dann der nächste Knoten.

## Ein Deployment ohne Ausfallzeit

Für eine PHP-Änderung auf einem Cluster von Exponential-Knoten:

```bash
# on the load balancer: node1 out (refused if node2 is not serving)
echo "set server be_example_http/node1 state drain"  | socat stdio /var/lib/haproxy/stats
echo "set server be_example_https/node1 state drain" | socat stdio /var/lib/haproxy/stats

# on node1: the code, then every step that makes the running PHP see it
git pull --ff-only                                    # or your deploy tool
./console exp:velocity deploy --allow-root-user       # autoloads, INI cache, template caches, PHP-FPM reload, Velocity restart

# check node1 directly, then back in
curl -s -o /dev/null -w '%{http_code}\n' --resolve www.example.com:443:10.0.0.11 https://www.example.com/api/content/v1/health/ready
echo "set server be_example_http/node1 state ready"  | socat stdio /var/lib/haproxy/stats
echo "set server be_example_https/node1 state ready" | socat stdio /var/lib/haproxy/stats
# then node2 the same way
```

- `exp:velocity deploy` führt die Schritte der Reihe nach aus und hält beim ersten Fehler an
  ([Velocity-Engines](../../bc/6.0/velocity-engines.md)); ein `reload` von PHP-FPM (nicht `restart`) lässt laufende
  Anfragen zu Ende laufen.
- **Datenbankmigrationen**, die der neue Code braucht, laufen einmal, beim Umschalten: Entweder ist die Migration mit
  dem alten Code verträglich (erst Spalten hinzufügen, sie im nächsten Release verwenden), oder die Website geht für das
  Umschalten in den Wartungsmodus.
- **Caches auf dem gemeinsamen Datenträger** (DFS) werden einmal geleert; Caches, die zu jedem Knoten gehören (der
  Antwort-Cache von Velocity, das Verzeichnis des HTTP-Caches, ein nginx-Microcache), werden auf jedem Knoten nach
  seinem Deployment geleert.
- Halten Sie die Knoten auf demselben Code: Eine Anfrage kann jeden der Knoten erreichen, und ein Formular, das der neue
  Code erzeugt hat, kann während des Deployments an den alten geschickt werden. Halten Sie ein Deployment kurz und
  ändern Sie Formularfelder und ihre Verarbeitung nicht im selben Release.

## Exponential Platform

Dieselbe Reihenfolge gilt. Auf einem Knoten: der Code, `composer install --no-dev` nur, wenn sich die Lock-Datei
geändert hat (aus einem Build, nach Möglichkeit nicht auf einem dienenden Knoten), `php bin/console cache:clear
--env=prod` (einschließlich Warm-up), dann ein sanfter Reload von PHP-FPM. Der Symfony-Cache gehört zu jedem Knoten,
leeren Sie ihn also auf jedem. Die Leerungen des HTTP-Caches der Platform müssen den Cache jedes Knotens erreichen, oder
verwenden Sie ein gemeinsames Varnish ([Sitzungen, Dateien und Caches](sitzungen-dateien-und-caches.md#exponential-platform)).

## Verwandte Seiten

- [Bereitstellung (Anleitung)](../bereitstellung.md)
- [Änderungen ausrollen (Hosting)](../../hilfe/hosting/betrieb/aenderungen-ausrollen.md)
- [Wartungsmodus](../wartungsmodus.md)
- [Aktualisieren](../aktualisieren.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
