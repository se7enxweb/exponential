---
title: Varnish vor Exponential
audience: admin, hosting, developer
summary: Die vollständige Anleitung für Varnish 7 mit dem xkey-Modul vor einer Exponential-6.x-Website - die mitgelieferte Referenz-VCL, der rollenbewusste HTTP-Cache des Kernels und sein TagHeader, Leeren mit exp_proxy_purge, angemeldete Benutzer, Testen, Fehlersuche, Velocity, nginx, Cloudflare, Platform/DXP und die Migration älterer Setups.
keywords: Varnish, Varnish 7, xkey, vmod, varnish-modules, VCL, default.vcl, share/varnish, Reverse Proxy, HTTP-Cache, httpcache.ini, TagHeader, exp_proxy_purge, leeren, Purge, Ban, xkey-purge, is_logged_in, eZSESSID, Grace, Übersicht der Anleitung, reverse proxy, HTTP cache, purge, ban, grace, guide index
type: guide
---
# Varnish vor Exponential

Diese Anleitung ist für Administratoren, Hoster und Entwickler, die **Varnish** vor eine Exponential-6.x-Website
stellen. Sie geht von einer Konfiguration aus, die mit dem Kernel ausgeliefert wird,
[`share/varnish/default.vcl`](../../../../share/varnish/default.vcl), und erklärt jeden ihrer Teile: was Exponential
sendet, was Varnish aufbewahrt, wer nie aus dem Cache bedient wird und wie eine Veröffentlichung Varnish innerhalb
einer Sekunde erreicht.

[Anleitungen](../README.md) · Verwandt: [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md) ·
[Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md) · [Seiten-Caching mit LiteSpeed](../seiten-cache-mit-litespeed.md) ·
[LiteSpeed statt Varnish](../litespeed/README.md)

## Kurz gesagt

- **Die Teile:** Varnish 7.x mit dem vmod `xkey` (aus varnish-modules) davor; der rollenbewusste HTTP-Cache des Kernels
  (`settings/httpcache.ini`) mit `TagHeader=xkey`, damit jede Seite ihre Purge-Tags nennt; die Erweiterung
  `exp_proxy_purge`, die bei einer Inhaltsänderung ein `PURGE` an Varnish sendet.
- **Schon dabei:** `exp_proxy_purge` wird mit jeder Exponential-Installation ausgeliefert (die `composer.json` im
  Wurzelverzeichnis verlangt `se7enxweb/exp_proxy_purge`), und eine neue Installation aktiviert sie. Sie bleibt
  ausgeschaltet (`Enabled=disabled`, kein Treiber), bis Sie Ihre Varnish-Server in
  `settings/override/exp_proxy_purge.ini.append.php` eintragen und sie einschalten
  ([Schritt 7](einrichtung-schritt-fuer-schritt.md#7-exp_proxy_purge-konfigurieren)).
- **Wer aus dem Cache bedient wird:** anonyme Besucher (kein Sitzungs-Cookie, kein Cookie `is_logged_in`) und statische
  Dateien. Angemeldete Besucher und jeder Besucher mit einer Sitzung gehen ans Backend, wo der eigene Cache des Kernels
  sie pro Rolle bedient.
- **Aufwand der Einrichtung:** etwa 30 Minuten mit [Varnish einrichten, Schritt für Schritt](einrichtung-schritt-fuer-schritt.md).
- **Was geprüft wurde:** Die Referenz-VCL kompiliert mit `varnishd -C` auf Varnish 7.7.3 mit varnish-modules, und zwei
  daneben ausgelieferte `varnishtest`-Dateien (`share/varnish/tests/`) laufen durch: anonymer Treffer, Durchreichen
  angemeldeter Besucher, Leeren per Tag, Leeren per URL (http- und https-Kopie), Ban per Tags, Ban per Präfix, das
  Purge-Token und die ACL.

## Die Seiten dieser Anleitung

| Seite | Sie haben danach | Zeit |
|---|---|---|
| [Die HTTP-Cache-Schichten](http-cache-ueberblick.md) | Welcher Cache welche Anfrage beantwortet: Browser, CDN, Varnish, Velocity, der HTTP-Cache des Kernels, der View-Cache | 10 Minuten |
| [TagHeader und xkey](tagheader-und-xkey.md) | Die Purge-Tags jeder Seite, was jeder bezeichnet, wie xkey sie indiziert | 10 Minuten |
| [Varnish einrichten, Schritt für Schritt](einrichtung-schritt-fuer-schritt.md) | Varnish 7 und xkey installiert, die Referenz-VCL geladen, Exponential konfiguriert, den ersten Treffer und das erste Leeren gesehen | 30 Minuten |
| [Die VCL erklärt](die-vcl-erklaert.md) | Jede Subroutine von `default.vcl`, warum sie da ist und was Sie ändern | 20 Minuten |
| [httpcache.ini für Varnish](einstellungen-in-httpcache-ini.md) | Jede Einstellung von `[HttpCacheSettings]` und ihren Wert hinter Varnish | 10 Minuten |
| [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md) | `[GeneralSettings]`, `[HttpSettings]` und `[Driver_varnish]` für einen oder mehrere Varnish-Server gesetzt | 15 Minuten |
| [Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md) | Was eine Veröffentlichung sendet, Leeren von Hand, `PURGE` gegen `BAN`, weiches Leeren | 15 Minuten |
| [Angemeldete Benutzer und der rollenbewusste Cache](angemeldete-benutzer-und-rollenbewusster-cache.md) | Warum Varnish nie eine angemeldete Seite ausliefert und Mitglieder trotzdem schnell bedient werden | 10 Minuten |
| [Grace und veraltete Inhalte](grace-und-veraltete-inhalte.md) | `grace`, `keep`, stale-while-revalidate und stale-if-error so gesetzt, dass ein langsames oder ausgefallenes Backend verborgen bleibt | 10 Minuten |
| [TLS-Terminierung und weitergeleitete Header](tls-terminierung-und-weitergeleitete-header.md) | HTTPS vor Varnish, `X-Forwarded-Proto`, `TrustedProxies[]` | 10 Minuten |
| [Testen mit curl, varnishlog und varnishstat](testen-mit-curl-varnishlog-varnishstat.md) | Einen Treffer, ein Durchreichen und ein Leeren von der Shell aus belegt | 15 Minuten |
| [Fehlersuche](fehlersuche.md) | Eine Tabelle mit Symptomen, Ursachen und Abhilfen | Nachschlagen |
| [Sicherheit](sicherheit.md) | Purge-ACL und Token, vor Besuchern verborgene Tags, ein Backend, das an Varnish vorbei nicht erreichbar ist | 10 Minuten |
| [Mehrere Varnish-Server und Cluster](mehrere-server-und-cluster.md) | Leerungen, die jeden Varnish und jeden Webserver erreichen | 10 Minuten |
| [Velocity und Varnish](velocity-und-varnish.md) | Varnish vor Exponential Velocity, und welcher Antwort-Cache bleibt | 10 Minuten |
| [nginx-Microcache statt Varnish](nginx-microcache-als-alternative.md) | Ein kurzlebiger nginx-Cache mit Leerungen, wenn Varnish zu viel ist | 15 Minuten |
| [Cloudflare vor Varnish](cloudflare-vor-varnish.md) | Zwei Caches hintereinander, in der richtigen Reihenfolge geleert | 10 Minuten |
| [Hinweise zu Platform und DXP](hinweise-zu-platform-und-dxp.md) | Wie sich dies von den Symfony-basierten Linien Platform und DXP (FOSHttpCache, ibexa/http-cache) unterscheidet | 10 Minuten |
| [Ältere Varnish-Setups migrieren](migration-aelterer-varnish-setups.md) | Eine VCL einer 4.x- oder 5.x-Legacy-Website auf die Referenz-VCL umgestellt | 20 Minuten |

## Dateien

| Datei | Was sie ist |
|---|---|
| [`share/varnish/default.vcl`](../../../../share/varnish/default.vcl) | Die Referenz-VCL für Varnish 7.x mit xkey |
| [`share/varnish/tests/anonymous-signed-in-and-purges.vtc`](../../../../share/varnish/tests/anonymous-signed-in-and-purges.vtc) | `varnishtest`: anonym, angemeldet, Sitzung, Modulansichten, Leeren per Tag, URL und Ban |
| [`share/varnish/tests/purge-token.vtc`](../../../../share/varnish/tests/purge-token.vtc) | `varnishtest`: das Purge-Token |
| `settings/httpcache.ini` | Der HTTP-Cache des Kernels, `TagHeader` |
| `kernel/private/classes/httpcache/ezphttpcachecontract.php` | Tags im Header (`tagHeaders()`), die Antwort-Header |
| `extension/exp_proxy_purge/settings/exp_proxy_purge.ini.append.php` | Die Purge-Treiber (Erweiterung `se7enxweb/exp_proxy_purge`) |

## Verwandte Seiten

- [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md)
- [HTTP-Cache und Varnish auf der DXP](../../hilfe/dxp-entwickler/http-cache-und-varnish.md)
- [HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)
- [Cache-Steuerung von der Konsole](../../bc/6.0/cache-konsole.md)
- [Antwort-Cache von Velocity](../../funktionen/6.0/velocity-antwort-cache.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
