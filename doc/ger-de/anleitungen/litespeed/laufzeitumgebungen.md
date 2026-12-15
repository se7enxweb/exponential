---
title: LiteSpeed Cache mit LSAPI, PHP-FPM und Velocity
audience: admin, hosting
summary: Welche Einstellung jede PHP-Laufzeitumgebung hinter LiteSpeed braucht - LSAPI wird erkannt (Enabled=auto), PHP-FPM oder Exponential Velocity hinter LiteSpeed als Proxy brauchen Enabled=enabled - und warum die Header bei allen gleich sind; der eigene HTTP-Cache des Kernels und seine Antworten.
keywords: LSAPI, lsphp, PHP_SAPI litespeed, SERVER_SOFTWARE LiteSpeed, PHP-FPM, Proxy, extprocessor proxy, Velocity, Enabled=auto, Enabled=enabled, Early Exit, HTTP-Cache des Kernels, HIT, X-LSCACHE, runtimes
type: guide
---
# Laufzeitumgebungen

[LiteSpeed-Anleitung](README.md) · Zurück: [Sicherheit](sicherheit.md) · Weiter: [Notfälle](notfaelle.md)

| Laufzeitumgebung | Woran PHP LiteSpeed erkennt | `[LiteSpeedSettings] Enabled` |
|---|---|---|
| LSAPI (lsphp) | `PHP_SAPI` ist `litespeed`, `SERVER_SOFTWARE` ist `LiteSpeed` | `auto` (erkannt) |
| PHP-FPM hinter LiteSpeed als Proxy | gar nicht: LiteSpeed sendet `X-Forwarded-For`, `-Proto` und `-Host`, kein LiteSpeed-Merkmal (getestet) | `enabled` |
| Exponential Velocity hinter LiteSpeed als Proxy | gar nicht, wie oben | `enabled` |

Der Kernel sendet bei allen dieselben Header: Die Entscheidung hängt nicht von der Laufzeitumgebung ab. Auf
OpenLiteSpeed 1.9.6 funktionierten `X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag`, `X-LiteSpeed-Purge` und der private
Cache für ein Backend hinter einem Proxy genauso wie für lsphp (getestet). Setzen Sie das `extraHeaders`-`unset` der
Serverkonfiguration auch in den Proxy-Kontext.

`Enabled=enabled` auf einem Server, vor dem kein LiteSpeed steht, schickt die Header an Besucher: Nutzen Sie es nur, wo
LiteSpeed davor steht.

## Der eigene HTTP-Cache des Kernels

Er darf an oder aus sein. An (empfohlen) tragen seine Antworten, die er gibt, bevor der Kernel läuft (Early Exit,
Elternprozess von Velocity), dieselben LSCache-Header wie eine gerenderte Seite: öffentlich mit den Tags der Seite für
einen Besucher ohne Sitzung, nie länger, als die Seite noch gilt; `no-cache` für eine persönliche Antwort und solange
der Notschalter an ist. So wird eine Seite, die LSCache nicht mehr hält, aus dem Kernel-Cache beantwortet und von LSCache
wieder aufbewahrt.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
