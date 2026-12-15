---
title: Exponential Velocity und Varnish
audience: admin, hosting
summary: Varnish vor Exponential Velocity - ob Sie es überhaupt brauchen, die Backend-Adresse, welchen Antwort-Cache Sie behalten (den eigenen von Velocity oder Varnish), der HTTP-Cache des Kernels, den der Elternprozess von Velocity ausliefert, Varnish in Q.webserver.proxy.trusted vertrauen, Deployments und die Header, die jede Schicht hinzufügt.
keywords: Velocity, Exponential Velocity, Varnish, Antwort-Cache, Q.web.cache, defaultTtl, X-Cache, exp:velocity cache clear, exp:velocity deploy, Q.webserver.proxy.trusted, appCache, rollenbewusster HTTP-Cache, Early Exit, StaticMaxAge, Backend, Port, HTTP/2, response cache, role-aware HTTP cache, early exit, backend, port
type: guide
---
# Velocity und Varnish

[Varnish-Anleitung](README.md) · Zurück: [Mehrere Server und Cluster](mehrere-server-und-cluster.md) · Weiter: [nginx-Microcache](nginx-microcache-als-alternative.md)

Exponential Velocity ist der Server mit dauerhaften Workern für Exponential. Er hat bereits einen Antwort-Cache für
anonyme Seiten, liefert den rollenbewussten HTTP-Cache des Kernels aus seinem Elternprozess aus und spricht selbst HTTPS
und HTTP/2.

## Inhalt

1. [Brauchen Sie Varnish mit Velocity?](#brauchen-sie-varnish-mit-velocity)
2. [Velocity als Backend von Varnish](#velocity-als-backend-von-varnish)
3. [Welchen Antwort-Cache Sie behalten](#welchen-antwort-cache-sie-behalten)
4. [Deployments](#deployments)

## Brauchen Sie Varnish mit Velocity?

| Situation | Varnish? |
|---|---|
| Ein Server, Velocity beantwortet anonyme Seiten aus seinem Antwort-Cache in deutlich unter einer Millisekunde | nicht nötig |
| Mehrere Velocity-Server hinter einer Adresse, und ein gemeinsamer Cache öffentlicher Seiten ist gewünscht | ja |
| Ein Ausfall des Backends soll minutenlang verborgen bleiben (Grace) | ja |
| Leerungen nach Tag für anonyme Seiten innerhalb einer Sekunde nach dem Veröffentlichen | ja, oder allein der HTTP-Cache des Kernels, der sich selbst leert |

## Velocity als Backend von Varnish

Lassen Sie Velocity auf Loopback einfaches HTTP annehmen und richten Sie das Backend darauf:

```vcl
backend exponential { .host = "127.0.0.1"; .port = "8080"; ... }
```

TLS wandert zum Terminator vor Varnish ([TLS-Terminierung](tls-terminierung-und-weitergeleitete-header.md)). Velocity
vertraut weitergeleiteten Headern nur von `Q.webserver.proxy.trusted` (standardmäßig Loopback); ein Varnish auf einem
anderen Rechner gehört in diese Liste, etwa in `/etc/vc/conf-available/reverse-proxy.conf`, aktiviert mit
`exp:velocity conf enable reverse-proxy`. Unter Velocity übergibt die Engine die Adresse des Besuchers als
`REMOTE_ADDR` an PHP; `ClientIpByCustomHTTPHeader` ist nur für PHP-FPM.

## Welchen Antwort-Cache Sie behalten

Drei Caches können dieselbe anonyme Seite halten: Varnish, der Antwort-Cache von Velocity und der HTTP-Cache des
Kernels.

| Behalten | Beim Veröffentlichen geleert durch | Bemerkungen |
|---|---|---|
| **Varnish** | `exp_proxy_purge` | der gemeinsame Cache davor |
| Antwort-Cache von Velocity | seine Generationsmarke (`exp:velocity cache clear`) oder den Ablauf | wird von `exp_proxy_purge` nicht erreicht; hinter Varnish abschalten (`enabled: false`) oder seine Lebensdauer kurz halten |
| **Der HTTP-Cache des Kernels** (ausgeliefert vom Elternprozess von Velocity) | den Kernel selbst | behalten: er ist die Quelle der Tags und beantwortet angemeldete Mitglieder |

Hinter Varnish also: Varnish plus der HTTP-Cache des Kernels, und der Antwort-Cache von Velocity aus. Sonst erreicht
eine Leerung Varnish, Varnish holt die Seite erneut von Velocity, und Velocity antwortet mit seiner eigenen alten Kopie,
bis sie abläuft.

Die Antworten von Velocity tragen `X-Cache: HIT` aus seinem eigenen Antwort-Cache. Die Referenz-VCL überschreibt
`X-Cache` für Debugger mit dem Ergebnis von Varnish; lesen Sie also `X-Exp-Cache` und `Age`, um zu sehen, was hinter
Varnish geschah.

Statische Dateien: Velocity sendet lange Lebensdauern (`StaticMaxAge`); Varnish behält sie entsprechend.

## Deployments

Nach einer PHP-Änderung lädt `exp:velocity deploy` den Code neu und leert die Caches von Velocity und des Kernels.
Varnish behält seine Kopien, bis sie ablaufen oder geleert werden: Leeren Sie nach einem Deployment, das das Aussehen
von Seiten ändert, alles (`./console ext:exp_proxy_purge:purge --all`).

## Verwandte Seiten

- [Velocity-Antwort-Cache](../../funktionen/6.0/velocity-antwort-cache.md)
- [Velocity neben Apache oder nginx](../../hilfe/hosting/server/velocity-neben-apache-oder-nginx.md)
- [Die HTTP-Cache-Schichten](http-cache-ueberblick.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
