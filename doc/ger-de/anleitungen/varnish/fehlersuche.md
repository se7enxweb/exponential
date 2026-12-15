---
title: Fehlersuche bei Varnish vor Exponential
audience: admin, hosting, developer
summary: Eine Tabelle mit Symptomen, Ursachen und Lösungen für Varnish vor Exponential - nichts im Cache, veraltete Seiten nach dem Veröffentlichen, angemeldete Seiten bei anderen Besuchern, abgewiesene oder wirkungslose Leerungen, xkey lädt nicht, 503-Fehler, Weiterleitungsschleifen, niedrige Trefferquote, wachsende Ban-Liste - jeweils mit dem Befehl, der die Ursache bestätigt.
keywords: Fehlersuche, nicht im Cache, immer MISS, veraltete Seite, Leeren wirkt nicht, 403 Forbidden, 400 Ban, xkey nicht gefunden, vmod, 503 Backend fetch failed, first_byte_timeout, Sick Backend, Weiterleitungsschleife, Trefferquote, hit-for-miss, Set-Cookie, no-cache, Vary, Ban-Liste, TagHeader, ContentChangePurges, exp_proxy_purge-Protokoll, troubleshooting, not cached, always MISS, stale page, purge not working, redirect loop, hit rate, ban list, exp_proxy_purge log
type: guide
---
# Fehlersuche

[Varnish-Anleitung](README.md) · Zurück: [Testen](testen-mit-curl-varnishlog-varnishstat.md) · Weiter: [Sicherheit](sicherheit.md)

| Symptom | Wahrscheinliche Ursache | Bestätigen | Lösung |
|---|---|---|---|
| Jede Seite ist `MISS`, nie `HIT` | das Backend sendet `no-cache` (HTTP-Cache aus) | `curl -sI http://127.0.0.1:8080/ -H 'Host: ...'` zeigt `no-cache` | `httpcache.ini Enabled=enabled`, `CachedSiteAccesses[]` mit dem öffentlichen Siteaccess ([httpcache.ini](einstellungen-in-httpcache-ini.md)) |
| `MISS` bei der zweiten Anfrage einer Seite; das Backend zeigt `X-Exp-Cache: BYPASS (query string)` | ein Abfrageparameter, der nicht in `QueryStringParameters[]` steht | `X-Exp-Cache` vom Backend | den Parameter eintragen oder ihn in `vcl_recv` entfernen |
| Immer `PASS` für anonyme Besucher | ein Sitzungscookie bei jeder Anfrage (ein Modul startet eine Sitzung) | `varnishlog -q 'VCL_return eq "pass"' -i ReqHeader` | finden, was die Sitzung startet; der Kernel startet für einfache Ansichten keine |
| Seiten bleiben nach dem Veröffentlichen alt | `exp_proxy_purge` nicht aktiviert, oder sein Treiber scheitert | `./console ext:exp_proxy_purge:status`, `var/log/exp_proxy_purge.log` | aktivieren; `Servers[]` korrigieren; den Cron-Teil ausführen |
| Leeren antwortet `Purged 0 objects` | die Seiten tragen keinen `xkey`-Header | `curl -sI` von einer Debugger-Adresse zeigt kein `xkey:` | `httpcache.ini TagHeader=xkey`; einmal alles leeren (`ez-all` erreicht nur Seiten mit Tags) |
| Leeren antwortet `403 Forbidden` | Absender nicht in `acl purgers`, oder Token stimmt nicht | `varnishlog -q 'RespStatus == 403'` | den Webserver in `purgers` eintragen; `AuthHeaderValueFile` muss denselben Wert wie `/etc/varnish/purge.token` enthalten; nach einer Token-Änderung `varnishreload` |
| Ban antwortet `400` mit einem Regex-Fehler | ein handgeschriebener Ban mit Leerzeichen oder einem Anführungszeichen | der Grund in der Antwort | `[ ,]` so senden, wie `exp_proxy_purge` es tut, oder Tag-Leerungen verwenden |
| Die alte Seite kommt direkt nach dem Leeren zurück | der HTTP-Cache des Kernels hatte sie noch | `X-Exp-Cache: HIT` im frischen Abruf | auch den Kernel leeren: `exp:cache httpcache purge`, danach Varnish |
| Eine umbenannte Seite bleibt unter ihrer alten Adresse alt | ihr alter Alias wurde nicht geleert | `ext:exp_proxy_purge:purge --node=<id> --dry-run` listet die URLs | `HistoryUrlsPerNode` über 0 lassen; Tag-Leerungen verwenden |
| Angemeldete Seite wird einem anderen Besucher gezeigt | Cookie-Regel geändert, oder ein eigenes `vcl_backend_response` hat eine `private`-Antwort gespeichert | `varnishlog -q 'ReqHeader:Cookie ~ "is_logged_in"' -i VCL_return` muss `pass` zeigen | die Regeln der Referenz-VCL wiederherstellen; alles bannen (`varnishadm 'ban req.url ~ .'`) |
| `varnishd -C` scheitert bei `import xkey` | varnish-modules fehlt oder ist für ein anderes Varnish gebaut | das vmod-Verzeichnis mit `ls` ansehen | varnish-modules für genau diese Varnish-Version installieren |
| `503 Backend fetch failed` | Backend aus, falscher Port, oder `first_byte_timeout` zu kurz für eine kalte Seite | `varnishadm backend.list`; `varnishlog -q 'RespStatus == 503' -i FetchError` | die Backend-Adresse korrigieren; die Zeitgrenze erhöhen |
| Backend `Sick`, obwohl die Website läuft | Host oder Adresse der Probe falsch, oder `/` leitet weiter | `varnishadm backend.list -p` | `.request` korrigieren, oder `.expected_response = 301` |
| Weiterleitungsschleife unter HTTPS | kein `X-Forwarded-Proto` vom Terminator, oder Varnish wird nicht vertraut | [TLS-Terminierung](tls-terminierung-und-weitergeleitete-header.md#prüfungen) | den Header setzen; `TrustedProxies[]` |
| Niedrige Trefferquote | `ContentChangePurges=all` auf einer Website, die oft veröffentlicht; Tracking-Parameter; viele Varianten | `varnishstat`, `varnishncsa` | `ContentChangePurges=tags`, wenn die Templates es zulassen; Parameter in `vcl_recv` entfernen |
| `n_lru_nuked` wächst | Speicher zu klein | `varnishstat -1 -f MAIN.n_lru_nuked` | `-s malloc,<size>` erhöhen |
| Die Ban-Liste wächst ständig | Bans, die `req.*` prüfen, kann der Lurker nicht abarbeiten | `varnishadm ban.list` | nur auf `obj.*` bannen, wie die Referenz-VCL es tut; `TagMode=xkey` vorziehen |
| `xkey` für Besucher sichtbar | die Adresse des Besuchers steht in `debuggers`, oder ein eigenes `vcl_deliver` | `curl -sI` von außen | die ACL einengen ([Sicherheit](sicherheit.md)) |

## Verwandte Seiten

- [Testen mit curl, varnishlog und varnishstat](testen-mit-curl-varnishlog-varnishstat.md)
- [Varnish und Reverse Proxys (Hosting)](../../hilfe/hosting/leistung/varnish-und-reverse-proxys.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
