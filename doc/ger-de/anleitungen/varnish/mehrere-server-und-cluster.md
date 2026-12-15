---
title: Mehrere Varnish-Server und Exponential-Cluster
audience: admin, hosting
summary: Leerungen, die jeden Varnish-Server erreichen (Servers[] des Varnish-Treibers), ein Varnish vor mehreren Webservern (Directors, Round Robin, Health Checks), der HTTP-Cache des Kernels im Cluster (SharedStateDir, SharedStateCacheTime) und die Reihenfolge der Leerungen über die Schichten.
keywords: Cluster, mehrere Varnish-Server, Servers[], Directors, round_robin, fallback, Health Probe, Load Balancer, mehrere Webserver, SharedStateDir, SharedStateCacheTime, eZDFSFileHandler, MountPointPath, purgers-ACL, privates Netz, Warteschlange, Cron, cluster, several Varnish servers, directors, health probe, several web servers, private network, queue, cron
type: guide
---
# Mehrere Varnish-Server und Cluster

[Varnish-Anleitung](README.md) · Zurück: [Sicherheit](sicherheit.md) · Weiter: [Velocity und Varnish](velocity-und-varnish.md)

## Inhalt

1. [Mehrere Varnish-Server](#mehrere-varnish-server)
2. [Ein Varnish, mehrere Webserver](#ein-varnish-mehrere-webserver)
3. [Der HTTP-Cache des Kernels im Cluster](#der-http-cache-des-kernels-im-cluster)
4. [Checkliste](#checkliste)

## Mehrere Varnish-Server

Jeder Varnish hält seine eigenen Kopien, also muss jede Leerung jeden Varnish erreichen. `exp_proxy_purge` sendet jede
Anfrage an jeden Eintrag von `Servers[]`:

```ini
[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://10.0.0.11:6081
Servers[]=http://10.0.0.12:6081
TagMode=xkey
AuthHeaderName=X-Purge-Token
AuthHeaderValueFile=/etc/exponential/varnish-purge.token
```

- Jeder Varnish führt jeden Webserver und Cron-Host in `acl purgers` und hat dasselbe Token.
- Ein Varnish, der nicht erreichbar ist, bekommt seine Leerung später aus der Warteschlange (`QueueFailures=enabled`, der
  Cron-Teil jede Minute). Bis dahin kann er alte Seiten ausliefern: Beobachten Sie
  `./console ext:exp_proxy_purge:status`.
- Zwei Varnish hintereinander (ein Edge-Varnish vor einem Shield-Varnish) werden beide eingetragen; die Reihenfolge der
  Leerung spielt keine Rolle, solange beide sie erhalten.

## Ein Varnish, mehrere Webserver

Verwenden Sie einen Director statt eines einzelnen Backends:

```vcl
import directors;

backend web1 { .host = "10.0.0.21"; .port = "8080"; .probe = { ... } }
backend web2 { .host = "10.0.0.22"; .port = "8080"; .probe = { ... } }

sub vcl_init {
    new web = directors.round_robin();
    web.add_backend(web1);
    web.add_backend(web2);
}

sub vcl_recv {
    set req.backend_hint = web.backend();
    ...
}
```

Ersetzen Sie damit `set req.backend_hint = exponential;` in der Referenz-VCL. `std.healthy(req.backend_hint)` meldet den
Director dann als gesund, solange ein Webserver gesund ist. Tragen Sie jeden Webserver in `acl purgers` ein und die
Adresse von Varnish in `TrustedProxies[]` jedes Webservers.

## Der HTTP-Cache des Kernels im Cluster

Jeder Webserver hat seinen eigenen Speicher des HTTP-Caches. Eine Veröffentlichung auf einem Server muss den Speicher
aller Server leeren, sonst holt Varnish die alte Seite von einem anderen Server. Genau das leistet `SharedStateDir`:

| `SharedStateDir` | Verhalten |
|---|---|
| leer (Standard) | mit dem DFS-Cluster-Handler (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) der Ordner `exphttpcache` auf seiner geteilten Platte (`[eZDFSClusteringSettings] MountPointPath`); auf einem Server ändert sich nichts |
| `<path>` | ein Ordner auf einer Platte, die jeder Server einhängt |
| `disabled` | die Leerungen jedes Servers bleiben seine eigenen: falsch hinter einem gemeinsamen Varnish |

`SharedStateCacheTime=2` lässt jeden Server den geteilten Zustand zwei Sekunden lang in APCu halten. Eine Leerung auf
einem anderen Server erreicht diesen innerhalb dieser Zeit, also kann ein Varnish-Abruf weniger als zwei Sekunden nach
einer Veröffentlichung noch die alte Seite von einem anderen Server sehen. Mit `xkey-softpurge` spielt das keine Rolle;
mit harten Leerungen bleiben Sie bei `2` oder senken den Wert auf `0`.

## Checkliste

- [ ] Jeder Varnish in `Servers[]`; jeder Absender in jeder `acl purgers`; ein Token überall.
- [ ] Der Cron-Teil läuft auf einem Server jede Minute.
- [ ] `SharedStateDir` erreicht jeden Webserver.
- [ ] Jeder Webserver vertraut jeder Varnish-Adresse.

## Verwandte Seiten

- [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)
- [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
