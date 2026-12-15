---
title: Ältere Varnish-Setups auf Exponential 6.x migrieren
audience: admin, hosting, developer
summary: Eine Varnish-Konfiguration, die für eine Website mit Exponential 4.x (aus der Zeit, als die Software noch eZ Publish hieß) oder 5.x Legacy geschrieben wurde, auf die Referenz-VCL von Exponential 6.x umstellen - was die alten VCLs taten (Bans auf X-Location-Id, Cookies entfernen, statischer Cache, ezjscore), was jeden Teil ersetzt, die Syntaxänderungen von VCL 4.0/4.1 und eine Checkliste für die Migration.
keywords: Migration, Exponential 4.x, 5.x Legacy, eZ Publish 4.x, Varnish 3, Varnish 4, Varnish 6, VCL 3.0, VCL 4.0, VCL 4.1, vcl_fetch, vcl_backend_response, req.request, req.method, purge, ban, X-Location-Id, X-Group-Location-Id, ezsite, statischer Cache, staticcache, ez_purge, User Hash, X-User-Hash, eZSESSID, is_logged_in, ContentCacheSettings, Checkliste, migration, static cache, user hash, migration checklist
type: guide
---
# Ältere Varnish-Setups migrieren

[Varnish-Anleitung](README.md) · Zurück: [Hinweise zu Platform und DXP](hinweise-zu-platform-und-dxp.md)

Websites auf Exponential 4.x (aus den Jahren, als die Software eZ Publish hieß) und auf 5.x Legacy hatten oft Varnish 3
oder 4 davor, mit einer VCL, die eine Agentur geschrieben hatte. Diese Seite ordnet zu, was diese VCLs taten und was die
Referenz-VCL von 6.x und der Kernel heute tun.

## Inhalt

1. [Was die alten VCLs taten](#was-die-alten-vcls-taten)
2. [Was jeden Teil ersetzt](#was-jeden-teil-ersetzt)
3. [Syntaxänderungen seit VCL 3.0](#syntaxänderungen-seit-vcl-30)
4. [Die Migration Schritt für Schritt](#die-migration-schritt-für-schritt)
5. [Checkliste](#checkliste)

## Was die alten VCLs taten

Typische Teile, mehr oder weniger in jeder von ihnen:

- Alle Cookies außer dem Sitzungscookie entfernen, oft nur `eZSESSID`.
- Ein Pass für `/user/`, `/shop/`, `/content/edit`, `/layout/set`, `/ezjscore/call`.
- Eine feste TTL (`set beresp.ttl = 2m;`), weil der Kernel `no-cache` sendete.
- Leerungen nach URL aus einer kleinen Erweiterung oder einem Cronjob, oder Bans auf Header `X-Location-Id` /
  `X-Group-Location-Id`, die ein angepasstes Pagelayout ausgab (der Symfony-Stack von 5.x verwendete sie für seine
  eigenen Seiten).
- Gar keine Leerungen, nur eine kurze TTL.

## Was jeden Teil ersetzt

| Alter Teil | In 6.x |
|---|---|
| feste TTL in der VCL | das `Cache-Control: public, max-age=300` des Kernels für anonyme Seiten (`httpcache.ini Enabled=enabled`) |
| Header `X-Location-Id` im Pagelayout, Bans darauf | `TagHeader=xkey` und xkey-Leerungen nach `l<node>`; die Anpassung im Pagelayout entfernen |
| eine Purge-Erweiterung oder ein Cronjob | `exp_proxy_purge` mit `[Driver_varnish]` |
| Pass nur bei `eZSESSID` | Pass bei `eZSESSID...`, `PHPSESSID` und `is_logged_in` (das Cookie, das der Kernel "for use by http cache solutions" setzt) |
| ein User Hash in Varnish (Symfony-Stack von 5.x) | nicht nötig: Mitglieder beantwortet der rollenbewusste HTTP-Cache des Kernels |
| statische Cache-Dateien, die Varnish ausliefert | der statische Cache funktioniert weiter; Varnish speichert sein HTML wie jede Seite |

## Syntaxänderungen seit VCL 3.0

| VCL 3.0 (Varnish 3) | VCL 4.x (Varnish 4 bis 7) |
|---|---|
| `vcl_fetch` | `vcl_backend_response` |
| `req.request` | `req.method` |
| `obj.ttl` in `vcl_fetch` | `beresp.ttl` |
| `return (lookup)` in `vcl_recv` | `return (hash)` |
| `purge;` in `vcl_hit` | `return (purge)` in `vcl_recv` |
| `ban("req.url ~ ...")` | `std.ban("obj.http.x-url ~ ...")` (Lurker-freundlich; `std.ban` ab Varnish 6.6) |
| `error 403 "..."` | `return (synth(403, "..."))` |
| `set req.grace = 1h` in `vcl_recv` | `beresp.grace` in `vcl_backend_response`, `req.grace` zum Begrenzen |
| `remove req.http.Cookie` | `unset req.http.Cookie` |

Portieren Sie nicht Zeile für Zeile: Beginnen Sie mit `share/varnish/default.vcl` und fügen Sie nur die Regeln hinzu,
die Ihre Website wirklich braucht.

## Die Migration Schritt für Schritt

1. Schreiben Sie auf, was die alte VCL über die Teile oben hinaus tut (besondere Hosts, Weiterleitungen, A/B-Tests).
   Jedes davon wird eine kleine, getestete Ergänzung der Referenz-VCL.
2. Aktualisieren Sie die Website auf 6.x und schalten Sie den HTTP-Cache mit `TagHeader=xkey` ein
   ([Einstellungen in httpcache.ini](einstellungen-in-httpcache-ini.md)).
3. Entfernen Sie Anpassungen im Pagelayout, die `X-Location-Id` oder ähnliche Header ausgeben.
4. Installieren Sie Varnish 7 und varnish-modules neben dem alten Varnish, auf einem anderen Port, mit der Referenz-VCL
   ([Einrichtung Schritt für Schritt](einrichtung-schritt-fuer-schritt.md)).
5. Installieren Sie `exp_proxy_purge`, richten Sie `Servers[]` auf den neuen Varnish und testen Sie mit
   `ext:exp_proxy_purge:test`.
6. Führen Sie die curl-Prüfungen aus [Testen](testen-mit-curl-varnishlog-varnishstat.md) gegen den neuen Port aus.
7. Stellen Sie den TLS-Terminator auf den neuen Varnish um. Lassen Sie den alten einen Tag lang gestoppt, aber
   installiert.
8. Entfernen Sie die alte Purge-Erweiterung oder den alten Cronjob.

## Checkliste

- [ ] Keine feste TTL für HTML mehr in der VCL; die Lebensdauern kommen vom Kernel.
- [ ] `is_logged_in` wird durchgereicht, nicht nur das Sitzungscookie.
- [ ] Leerungen kommen an (`varnishlog -q 'ReqMethod eq "PURGE"'`), und das Token stimmt.
- [ ] `xkey` und `X-Exp-Cache` von außen nicht sichtbar.
- [ ] Der alte Varnish, sein Purge-Werkzeug und die Pagelayout-Header entfernt.

## Verwandte Seiten

- [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md)
- [Exponential aktualisieren](../../UPDATE.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
