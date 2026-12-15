---
title: LiteSpeed Cache vor Exponential
audience: admin, hosting, developer
summary: Die Anleitung für LiteSpeed Cache (LSCache) von OpenLiteSpeed und LiteSpeed Enterprise vor einer Exponential-6.x-Website, gesteuert durch die eigenen Antwort-Header des Kernels - X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag und das Cookie _lscache_vary - und geleert durch den Treiber litespeed von exp_proxy_purge; Einrichtung, angemeldete Benutzer, Leeren, Sicherheit, Laufzeitumgebungen, Notfälle und Testen, mit der Zuordnung Varnish zu LSCache.
keywords: LiteSpeed, OpenLiteSpeed, OLS, LiteSpeed Enterprise, LSWS, LSCache, LiteSpeed Cache, X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag, X-LiteSpeed-Purge, X-LiteSpeed-Vary, X-LiteSpeed-Cache, _lscache_vary, privater Cache, httpcache.ini, LiteSpeedSettings, exp_proxy_purge, Driver_litespeed, lspurge, Notschalter, Varnish-Zuordnung, Übersicht der Anleitung, private cache, kill switch, guide index
type: guide
---
# LiteSpeed Cache vor Exponential

Diese Anleitung ist für Administratoren, Hoster und Entwickler, deren Exponential-6.x-Website von **OpenLiteSpeed** oder
**LiteSpeed Enterprise** ausgeliefert wird und die den eigenen Seiten-Cache des Servers, **LSCache**, Besucher bedienen
lassen wollen. Sie ist das Gegenstück zu [Varnish vor Exponential](../varnish/README.md): Der Kernel entscheidet pro
Antwort, was aufbewahrt werden darf, nennt die Purge-Tags jeder Seite, und die Erweiterung `exp_proxy_purge` leert, was
eine Veröffentlichung geändert hat.

[Anleitungen](../README.md) · Verwandt: [Varnish vor Exponential](../varnish/README.md) ·
[Seiten-Caching mit LiteSpeed (Rewrite-Regeln)](../seiten-cache-mit-litespeed.md) ·
[Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)

## Kurz gesagt

- **Der Kernel entscheidet, LiteSpeed bewahrt auf.** Der Cache des Servers bleibt für jede Antwort aus, die die
  Anwendung nicht kennzeichnet (`enableCache 0`). Exponential 6.0.15 kennzeichnet jede Antwort mit den eigenen Headern
  von LSCache (`kernel/private/classes/httpcache/ezplitespeedcache.php`, `httpcache.ini [LiteSpeedSettings]`): Eine
  Inhaltsansicht für einen anonymen Besucher geht mit `public,max-age=300` und ihren Purge-Tags hinaus; alles andere
  (POST, Fehler, Admin, Bearbeitungsansichten, Antworten, die ein Cookie setzen, der Debug-Bericht) mit `no-cache`.
- **Angemeldete Benutzer** erhalten ihre Seiten standardmäßig zwei Minuten lang aus dem privaten Cache von LSCache und
  nie die Kopie für anonyme Besucher ([Angemeldete Benutzer](angemeldete-benutzer.md)).
- **Eine Veröffentlichung leert sofort.** Der Treiber `litespeed` von `exp_proxy_purge` setzt `X-LiteSpeed-Purge` auf
  die Antwort der Veröffentlichung selbst; Cron-Teile, die Konsole und Importe leeren über einen mit Token geschützten
  Endpunkt ([Leeren](leeren.md)).
- **Ein Schalter, um es anzuhalten.** Ein Notschalter (ein Befehl oder eine Schaltfläche) leert alles und macht jede
  Antwort sofort `no-cache` ([Notfälle](notfaelle.md)).
- **Was geprüft wurde:** Die Header des Kernels und der Treiber der Erweiterung gegen OpenLiteSpeed 1.9.6 (offizielles
  Container-Image, lsphp 8.3 und ein PHP-Backend hinter einem Proxy): erst Fehltreffer, dann Treffer, Leeren über den
  Header des `302` einer Veröffentlichung, Leeren von der Konsole über den Endpunkt, private Kopien getrennt, angemeldete
  Besucher nie mit der anonymen Kopie bedient, Antworten mit `Set-Cookie` und Admin-Antworten nie aufbewahrt, `PURGE`
  von außen abgewiesen (`405`), der Notschalter. LiteSpeed Enterprise lief hier nicht im Labor; wo es sich anders
  verhalten kann, sagen es die Seiten.

## Die Header-Namen

Jeder Header-Name unten ist der von LiteSpeed, aus seinem Entwicklerhandbuch
[LSCache controls](https://docs.litespeedtech.com/lscache/devguide/controls/) (Seite vom 22.09.2026): Abschnitte
*X-LiteSpeed-Cache-Control*, *X-LiteSpeed-Tag*, *X-LiteSpeed-Purge*, *X-LiteSpeed-Vary* und *X-LiteSpeed-Cache*. Wo
die Seite schweigt oder OpenLiteSpeed sich anders verhält, wurde das Verhalten auf OpenLiteSpeed 1.9.6 gemessen, und
die Seiten dieser Anleitung sagen „getestet".

## OpenLiteSpeed und LiteSpeed Enterprise

| Verhalten | OpenLiteSpeed 1.9.6 (getestet) | LiteSpeed Enterprise |
|---|---|---|
| Cache über `X-LiteSpeed-Cache-Control` bei `enableCache 0` | ja | ja (dokumentiert) |
| `X-LiteSpeed-Tag`, Leeren per Tag | ja | ja (dokumentiert) |
| URL im `X-LiteSpeed-Purge` | nur der nackte Pfad (`/news/a?x=1`), einer pro Header-Zeile; `url=` wirkt nicht | dokumentiert als `url=`; der Treiber sendet den nackten Pfad, den beide annehmen |
| `X-LiteSpeed-Vary: cookie=<name>` | unterscheidet nicht; das eingebaute Cookie `_lscache_vary` schon | dokumentiert; Exponential nutzt auf beiden `_lscache_vary` |
| ESI (`esi=on`) | nicht verarbeitet: das rohe `<esi:include>` erreicht den Besucher | unterstützt |
| Konfiguration | `vhconf.conf`, `module cache { }`, `extraHeaders` | Apache-artige Direktiven (`CacheLookup`, `Header unset`) oder WebAdmin |
| Methode `PURGE` | nur von vertrauten Adressen (`accessControl` mit nachgestelltem `T`) | Allowed List im WebAdmin |

## Varnish und LSCache, Funktion für Funktion

| Varnish (mit der Referenz-VCL) | LSCache mit Exponential |
|---|---|
| `TagHeader=xkey`, Tags durch Leerzeichen getrennt | `X-LiteSpeed-Tag`, Tags durch Kommas getrennt, mit dem Präfix der Installation (`TagPrefix`), immer mit `ez-all` |
| `PURGE` mit `xkey-purge` | `X-LiteSpeed-Purge: <Tags>` auf der Antwort der Veröffentlichung oder über den Purge-Endpunkt |
| URL-`PURGE` | ein nackter Pfad pro Zeile `X-LiteSpeed-Purge`, für den Host der Antwort; oder die Methode `PURGE` von einer vertrauten Adresse |
| `BAN` per URL-Präfix | keine Entsprechung: Tags (jede Seite eines Teilbaums trägt die Tags ihres Pfads) plus ein Leeren pro geänderter URL |
| `grace`, weiches Leeren | `Stale=enabled`: `stale,<Tags>`; der nächste Besucher wartet, die anderen erhalten die alte Kopie (getestet) |
| `pass` bei `is_logged_in` und `eZSESSID` | privater Cache (`SignedIn=private`), oder `bypass`, oder Teilen nach Rollen (`vary`) |
| `acl purgers` und `X-Purge-Token` | Vertrauensliste für `PURGE` (nachgestelltes `T`) und `X-Exp-Purge-Token`, von PHP geprüft in `exp_proxy_purge/lspurge` |
| `unset resp.http.xkey` | `extraHeaders` `unset X-LiteSpeed-Tag` (OpenLiteSpeed sendet ihn sonst bei einem Fehltreffer; getestet) |
| Tracking-Parameter in `vcl_recv` entfernt | `CacheKeyModify -qs:utm*` und die übrigen Parameter in `module cache` |
| `X-Forwarded-Proto` im Hash | nicht Teil des LSCache-Schlüssels (getestet): öffentliche Kopien nur für HTTPS (`PublicSchemes[]`) |

## Die Seiten dieser Anleitung

| Seite | Am Ende haben Sie | Zeit |
|---|---|---|
| [LiteSpeed Cache einrichten, Schritt für Schritt](einrichtung-schritt-fuer-schritt.md) | Die Serverkonfiguration geschrieben, die Header des Kernels eingeschaltet, Treiber und Token gesetzt, den ersten Treffer und das erste Leeren gesehen | 30 Minuten |
| [Angemeldete Benutzer](angemeldete-benutzer.md) | Privaten Cache, Teilen nach Rollen oder Umgehen gewählt, und warum ein angemeldeter Besucher nie die anonyme Kopie sieht | 10 Minuten |
| [Leeren](leeren.md) | Was eine Veröffentlichung sendet, der Endpunkt für Cron-Teile, `PURGE`, weiches Leeren, das Tag-Präfix, ein CDN davor | 15 Minuten |
| [Sicherheit](sicherheit.md) | Header vor Besuchern verborgen, Leeren von außen abgewiesen, nie ein Cookie aufbewahrt, HTTP und HTTPS getrennt | 10 Minuten |
| [Laufzeitumgebungen](laufzeitumgebungen.md) | LSAPI, PHP-FPM oder Velocity hinter LiteSpeed, jede mit denselben Headern | 5 Minuten |
| [Notfälle](notfaelle.md) | Der Notschalter, die Prüfung auf fremde Seiten, fehlgeschlagenes Leeren, LiteSpeed-Caching für einen vhost in einem Schritt ausschalten | 10 Minuten |
| [Testen](testen.md) | Fehltreffer, Treffer, Leeren und abgewiesenes Leeren mit curl nachgewiesen | 15 Minuten |

## Dateien

| Datei | Was sie ist |
|---|---|
| `kernel/private/classes/httpcache/ezplitespeedcache.php` | Die Entscheidung: welche LSCache-Header eine Antwort erhält |
| `settings/httpcache.ini` `[LiteSpeedSettings]` | `Enabled`, `SignedIn`, `PrivateMaxAge`, `PublicMaxAge`, `TagPrefix`, `CachedSiteAccesses[]`, `PurgeOwnPrivate` |
| `extension/exp_proxy_purge/classes/drivers/expproxypurgelitespeeddriver.php` | Der Purge-Treiber `litespeed` |
| `extension/exp_proxy_purge/modules/exp_proxy_purge/lspurge.php` | Der Purge-Endpunkt für Cron-Teile und die Konsole |
| `extension/exp_proxy_purge/bin/php/litespeed.php` | `./console ext:exp_proxy_purge:litespeed`: Zustand, Notschalter, Prüfung, alles leeren, Serverkonfiguration |

## Verwandte Seiten

- [Varnish vor Exponential](../varnish/README.md)
- [Seiten-Caching mit LiteSpeed und OpenLiteSpeed (Rewrite-Regeln, ohne PHP-Änderung)](../seiten-cache-mit-litespeed.md)
- [LiteSpeed und OpenLiteSpeed (Hosting)](../../hilfe/hosting/server/litespeed-und-openlitespeed.md)
- [HTTP-Caching für anonyme Besucher](../../bc/6.0/http-caching.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
