---
title: Die HTTP-Cache-Schichten von Exponential
audience: admin, hosting, developer
summary: Jeder Cache, auf den eine Anfrage auf dem Weg zu einer Exponential-Seite treffen kann - Browser, CDN, Varnish, der Antwort-Cache von Velocity, der rollenbewusste HTTP-Cache des Kernels, View- und Template-Block-Cache - wen jeder bedient, wer ihn leert und wo Varnish hineinpasst.
keywords: HTTP-Cache, Cache-Schichten, Varnish, CDN, Browser-Cache, Antwort-Cache von Velocity, rollenbewusster HTTP-Cache, httpcache.ini, Early Exit, View-Cache, Template-Block-Cache, Cache-Control, max-age, s-maxage, leeren, X-Exp-Cache, X-Cache, HTTP cache, cache layers, browser cache, Velocity response cache, role-aware HTTP cache, early exit, view cache, template-block cache, purge
type: guide
---
# Die HTTP-Cache-Schichten von Exponential

[Varnish-Anleitung](README.md) · Weiter: [TagHeader und xkey](tagheader-und-xkey.md)

Eine Anfrage nach einer Seite kann von sechs verschiedenen Caches beantwortet werden, bevor ein einziges Template
läuft. Zu wissen, welcher geantwortet hat und welchen eine Veröffentlichung leert, ist der größte Teil der Arbeit, wenn
Varnish gut laufen soll.

## Inhalt

1. [Vom Besucher nach innen](#vom-besucher-nach-innen)
2. [Was jede Schicht über den Besucher weiß](#was-jede-schicht-über-den-besucher-weiß)
3. [Wer was leert](#wer-was-leert)
4. [Wo Varnish hineinpasst](#wo-varnish-hineinpasst)
5. [Welcher Header sagt, wer geantwortet hat](#welcher-header-sagt-wer-geantwortet-hat)

## Vom Besucher nach innen

| Schicht | Wo | Beantwortet | Lebensdauer |
|---|---|---|---|
| Browser | der Rechner des Besuchers | denselben Besucher, noch einmal | `Cache-Control: max-age` der Antwort |
| CDN (Cloudflare, Fastly) | am Rand des Netzes | anonyme Besucher, pro Standort | `s-maxage`, sonst `max-age`, oder die eigene Regel des CDN |
| **Varnish** | vor dem Webserver | anonyme Besucher, statische Dateien | `s-maxage`, sonst `max-age`; länger mit Leerungen ([Die VCL erklärt](die-vcl-erklaert.md#vcl_backend_response)) |
| Antwort-Cache von Velocity | im Serverprozess von Exponential Velocity | anonyme Besucher | `s-maxage`, sonst `max-age`, sonst `defaultTtl` |
| Rollenbewusster HTTP-Cache | Early Exit in `config.php` oder der Elternprozess von Velocity | jeden Besucher, pro Berechtigungskontext | `MaxAge` (3600), bei Änderungen geleert |
| View-Cache, Template-Block-Cache | im Kernel | Teile einer Seite | bis eine Veröffentlichung sie leert |

Die ersten vier bewahren ganze Antworten auf und wissen nichts über die Benutzer von Exponential. Der rollenbewusste
HTTP-Cache (`settings/httpcache.ini`) ist der einzige, der ein angemeldetes Mitglied aus einer gespeicherten Seite
bedienen kann, weil er die Sitzung liest und eine Kopie pro Rollenkombination speichert. View-Cache und
Template-Block-Cache bewahren Teile einer Seite auf und sind immer eingeschaltet.

## Was jede Schicht über den Besucher weiß

- **Varnish, ein CDN, der Antwort-Cache von Velocity** sehen nur Cookies. Sie müssen jede Anfrage mit Sitzungs-Cookie
  oder dem Cookie `is_logged_in` als persönlich behandeln und durchreichen. Die Referenz-VCL tut genau das
  ([Angemeldete Benutzer und der rollenbewusste Cache](angemeldete-benutzer-und-rollenbewusster-cache.md)).
- **Der rollenbewusste HTTP-Cache** liest die Sitzung (aus Dateien oder mit dem PHP-Redis-Handler aus Redis), findet
  den Benutzer und schlüsselt die Seite nach dessen Rollen und Einschränkungen. Tausend Mitglieder mit denselben Rollen
  teilen sich eine Kopie.
- **Der Kernel** entscheidet, was persönlich ist: Eine Antwort an einen Besucher mit Sitzung geht mit
  `Cache-Control: private, no-store` hinaus, ganz gleich, was ein Cache davor gern hätte.

## Wer was leert

| Schicht | Geleert von | Wie schnell |
|---|---|---|
| Browser | niemand | nach `max-age` (300 Sekunden bei Antworten aus dem HTTP-Cache) |
| CDN | `exp_proxy_purge` (Cloudflare-Treiber oder der allgemeine HTTP-Treiber) | am Ende der veröffentlichenden Anfrage |
| **Varnish** | `exp_proxy_purge` (Varnish-Treiber) oder der Ablauf | am Ende der veröffentlichenden Anfrage |
| Antwort-Cache von Velocity | seine Generationsmarke (`exp:velocity cache clear`) oder der Ablauf | beim Leeren |
| Rollenbewusster HTTP-Cache | der Kernel selbst, beim Ereignis `content/cache` | sofort |
| View-Cache | der Kernel (Smart View Cache Clear) | sofort |

Der Kernel sendet selbst nichts an einen Proxy. `exp_proxy_purge` hört auf dieselben Ereignisse `content/cache` und
`content/cache/all`, bei denen der HTTP-Cache des Kernels seine Seiten leert, und macht daraus `PURGE`-Anfragen mit
denselben Tags, mit denen die Seiten ausgeliefert wurden ([Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md)).

## Wo Varnish hineinpasst

Varnish bringt am meisten, wenn:

- viele anonyme Besucher (oder Crawler) dieselben Seiten abrufen und Sie diese ganz ohne PHP beantworten wollen, wenn
  nötig auf einer eigenen Maschine;
- mehrere Webserver hinter einer Adresse stehen und sich einen Cache der öffentlichen Seiten teilen sollen;
- ein Ausfall des Backends für Minuten verborgen bleiben soll (Grace, [Grace und veraltete Inhalte](grace-und-veraltete-inhalte.md)).

Wenig bringt es, wenn ein einzelner Velocity-Server mit seinem Antwort-Cache anonyme Seiten bereits weit unter einer
Millisekunde beantwortet ([Velocity und Varnish](velocity-und-varnish.md)), oder wenn ein CDN davor die Seiten schon
hält ([Cloudflare vor Varnish](cloudflare-vor-varnish.md)).

## Welcher Header sagt, wer geantwortet hat

| Header | Gesetzt von | Werte |
|---|---|---|
| `X-Cache` | der Referenz-VCL, nur für Adressen in der ACL `debuggers` | `HIT`, `MISS`, `PASS` |
| `X-Cache-Hits` | der Referenz-VCL, nur für debuggers | wie oft diese Kopie ausgeliefert wurde |
| `Age` | Varnish (und der HTTP-Cache des Kernels) | Sekunden seit dem Speichern der Kopie |
| `X-Exp-Cache` | der HTTP-Cache des Kernels | `HIT`, `STALE`, `MISS (reason)`, `BYPASS (reason)`; von der Referenz-VCL für Besucher außerhalb von `debuggers` entfernt |
| `xkey` | der Kernel, mit `TagHeader=xkey` | die Purge-Tags; von der Referenz-VCL für Besucher außerhalb von `debuggers` entfernt |

Unter Velocity kommt `X-Cache: HIT` auch vom eigenen Antwort-Cache von Velocity. Hinter der Referenz-VCL sieht ein
Debugger den Wert von Varnish, weil `vcl_deliver` ihn zuletzt setzt.

## Verwandte Seiten

- [Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)
- [Cache-Schichten (Hosting)](../../hilfe/hosting/leistung/cache-schichten.md)
- [Antwort-Cache von Velocity](../../funktionen/6.0/velocity-antwort-cache.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
