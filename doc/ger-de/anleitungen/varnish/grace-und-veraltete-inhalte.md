---
title: Grace und veraltete Inhalte in Varnish für Exponential
audience: admin, hosting
summary: Wie die Referenz-VCL beresp.grace, beresp.keep und req.grace einsetzt, damit eine abgelaufene Seite im Hintergrund erneuert und ein ausgefallenes Backend verborgen wird, wie das mit StaleWhileRevalidate, ClientStaleWhileRevalidate und ClientStaleIfError des Kernels und mit cache_until zusammenhängt und was Redakteure nach einer Veröffentlichung sehen.
keywords: Grace, beresp.grace, beresp.keep, req.grace, std.healthy, stale-while-revalidate, stale-if-error, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, cache_until, s-maxage, Abruf im Hintergrund, abandon, 5xx, Health-Probe, krankes Backend, weiches Leeren, grace, background fetch, health probe, sick backend, soft purge
type: guide
---
# Grace und veraltete Inhalte

[Varnish-Anleitung](README.md) · Zurück: [Angemeldete Benutzer](angemeldete-benutzer-und-rollenbewusster-cache.md) · Weiter: [TLS-Terminierung](tls-terminierung-und-weitergeleitete-header.md)

## Inhalt

1. [Drei Zeiten pro Objekt](#drei-zeiten-pro-objekt)
2. [Was die Referenz-VCL setzt](#was-die-referenz-vcl-setzt)
3. [Die eigenen Einstellungen des Kernels für veraltete Seiten](#die-eigenen-einstellungen-des-kernels-für-veraltete-seiten)
4. [Seiten, die pünktlich ablaufen](#seiten-die-pünktlich-ablaufen)
5. [Was Redakteure sehen](#was-redakteure-sehen)

## Drei Zeiten pro Objekt

| Zeit | Bedeutung |
|---|---|
| TTL | das Objekt ist frisch und wird so ausgeliefert |
| Grace | nach der TTL darf das Objekt noch ausgeliefert werden, während ein Abruf im Hintergrund es erneuert |
| Keep | nach der Grace wird das Objekt nur noch aufbewahrt, um es beim Backend zu revalidieren (`If-None-Match`) |

## Was die Referenz-VCL setzt

- `beresp.grace = 24h` und `beresp.keep = 1h` für jede cachebare Antwort.
- `req.grace = 60s` in `vcl_recv`, **solange das Backend gesund ist** (`std.healthy()`, aus der Probe). Ein Objekt, das
  seit weniger als einer Minute abgelaufen ist, wird sofort ausgeliefert und im Hintergrund erneuert; ein älteres wartet
  auf das Backend.
- Wenn die Probe das Backend als krank meldet, wird `req.grace` nicht herabgesetzt, und der ganze Tag Grace gilt:
  Besucher bekommen die letzte gute Kopie statt einer Fehlerseite.
- Ein `5xx` aus einem Abruf im Hintergrund wird verworfen, sodass die veraltete Kopie bleibt (`return (abandon)`).

Ändern Sie `60s` nach Bedarf. Setzen Sie `req.grace` bei gesundem Backend nie auf Stunden: Eine weich geleerte oder
abgelaufene Seite würde dem ersten Besucher nach einer ruhigen Nacht so lange alt ausgeliefert.

## Die eigenen Einstellungen des Kernels für veraltete Seiten

| `httpcache.ini` | Wirkung | Hinter Varnish |
|---|---|---|
| `StaleWhileRevalidate=60` | der Kernel liefert eine abgelaufene Seite seines Speichers 60 Sekunden lang als `STALE` aus, während eine Anfrage sie neu rendert | beibehalten; die Referenz-VCL bildet es nach |
| `ClientStaleWhileRevalidate=0` | fügt öffentlichen Antworten `stale-while-revalidate=<n>` hinzu | Varnish 7 übernimmt es als Grace des Objekts, danach setzt die Referenz-VCL ihre eigene; nützlich für ein CDN davor |
| `ClientStaleIfError=0` | fügt `stale-if-error=<n>` hinzu | für ein CDN davor |

## Seiten, die pünktlich ablaufen

Ein Template, das mit `{cache_until()}` einen Ablauf nennt (eine Veranstaltung, die um neun beginnt), lässt den Kernel
ein `max-age` (oder `s-maxage`) senden, das nicht länger ist als die verbleibende Zeit, und die Zeitfenster für veraltete
Inhalte reichen nie über diesen Ablauf hinaus ([Zeitabhängige Inhalte cachen](../zeitabhaengige-inhalte-cachen.md)).
Varnish beachtet `s-maxage` vor `max-age` und bewahrt eine solche Seite daher nicht länger als bis zum Ablauf auf. Die
Grace kann sie danach noch bis zu 60 Sekunden ausliefern; ist das für eine Seite zu lang, senden Sie von ihr
`s-maxage=0` oder setzen `req.grace` herab.

## Was Redakteure sehen

Redakteure sind angemeldet, sehen also nie die Kopien von Varnish. Anonyme Besucher sehen eine Änderung, sobald die
Leerung angekommen ist (am Ende der veröffentlichenden Anfrage), mit `xkey-purge`; mit `xkey-softpurge` kann der erste
Besucher nach einer Veröffentlichung noch einmal die alte Kopie bekommen, während die neue geholt wird.

## Verwandte Seiten

- [Die VCL erklärt](die-vcl-erklaert.md#vcl_backend_response)
- [Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md#purge-weiches-leeren-oder-ban)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
