---
title: Cloudflare leeren, wenn Exponential veröffentlicht
audience: admin, hosting, developer
summary: Wie eine Veröffentlichung in Exponential den Cache von Cloudflare erreicht - der Cloudflare-Treiber von exp_proxy_purge (Type=cloudflare) mit ZoneId und TokenFile, Leeren nach URL mit jedem Tarif, nach Cache-Tag mit httpcache.ini TagHeader=Cache-Tag, nach Präfix und die ganze Zone, die Berechtigung des API-Tokens, mehrere Zonen und Hosts, die Warteschlange und der Cron-Teil, Leeren von Hand an der Konsole und was der Treiber nicht tut.
keywords: Cloudflare, leeren, Purge, purge_cache, exp_proxy_purge, Type=cloudflare, Driver_cdn, ZoneId, TokenFile, TagPurge, PrefixPurge, PurgeEverything, ItemsPerRequest, ApiBase, Cache-Tag, TagHeader, SiteUrls, ChangePurges, HistoryUrlsPerNode, QueueThreshold, Cron-Teil, ext:exp_proxy_purge:purge, ext:exp_proxy_purge:test, ext:exp_proxy_purge:status, Zone Cache Purge, API-Token, content/cache, purge, cron part, API token
type: guide
---
# Cloudflare beim Veröffentlichen leeren

[Cloudflare-Anleitung](README.md) · Zurück: [Seiten am Edge cachen](seiten-am-edge-cachen.md) · Weiter: [Sicherheit](sicherheit.md)

Der Kernel leert bei jeder Veröffentlichung seine eigenen Caches (den View-Cache, den rollenbewussten HTTP-Cache). Die
Erweiterung **`exp_proxy_purge`**, die mit jeder Exponential-Installation ausgeliefert wird (die `composer.json` im
Wurzelverzeichnis verlangt `se7enxweb/exp_proxy_purge`) und ausgeschaltet bleibt, bis sie konfiguriert ist, hört auf
dieselben `content/cache`-Ereignisse und sendet das Leeren an die Caches davor, darunter Cloudflare.

## Inhalt

1. [Was eine Veröffentlichung sendet](#was-eine-veröffentlichung-sendet)
2. [Das API-Token](#das-api-token)
3. [Leeren nach URL (jeder Tarif)](#leeren-nach-url-jeder-tarif)
4. [Leeren nach Cache-Tag](#leeren-nach-cache-tag)
5. [Präfixe und alles](#präfixe-und-alles)
6. [Mehrere Zonen, Hosts und Installationen](#mehrere-zonen-hosts-und-installationen)
7. [Testen und von Hand leeren](#testen-und-von-hand-leeren)
8. [Warteschlange, Fehler und die Statusseite](#warteschlange-fehler-und-die-statusseite)
9. [Was der Treiber nicht tut](#was-der-treiber-nicht-tut)

## Was eine Veröffentlichung sendet

1. Ein Redakteur veröffentlicht. Der Kernel sendet `content/cache` mit den Knoten- und Objekt-IDs der Änderung.
2. `exp_proxy_purge` sammelt alles dieser Anfrage: die Purge-Tags der geänderten Knoten, Objekte und Eltern und die URLs
   der geänderten Knoten auf jedem Host aus `SiteUrls[]`, einschließlich bis zu `HistoryUrlsPerNode` älterer Aliase
   (eine umbenannte Seite liegt noch unter ihrer alten URL im Cache).
3. Am Ende der Anfrage sendet sie einen Stapel pro Treiber. Der Cloudflare-Treiber ruft
   `POST https://api.cloudflare.com/client/v4/zones/<ZoneId>/purge_cache` mit bis zu `ItemsPerRequest` (30) Einträgen
   pro Aufruf auf.

Das Veröffentlichen wartet nie auf Cloudflare: Ein großer Stapel (mehr als `QueueThreshold` Einträge) oder ein
fehlgeschlagener Aufruf kommt in eine Warteschlange, die der Cron-Teil `exp_proxy_purge` sendet.

## Das API-Token

Legen Sie im Dashboard von Cloudflare ein **eigenes API-Token** an (My Profile > API Tokens):

- Berechtigung: **Zone > Cache Purge > Purge**.
- Zonen: nur die Zone (oder die Zonen) der Website.
- Optional: Filter auf die ausgehenden Adressen des Ursprungs und ein Ablaufdatum, das Sie in den Kalender eintragen.

Speichern Sie es in einer Datei außerhalb des Web-Roots, die nur der Benutzer des Webservers lesen kann:

```bash
install -m 0600 -o <php-user> /dev/null /etc/exponential/cloudflare-purge.token
# paste the token into the file with an editor; no trailing text
```

Das Token gehört nie in eine INI-Datei, ein Repository oder eine Logzeile; das Log der Erweiterung enthält es nie.

## Leeren nach URL (jeder Tarif)

```ini
# settings/override/exp_proxy_purge.ini.append.php
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=cdn
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_cdn]
Type=cloudflare
# the 32-character zone ID (dashboard, the zone's Overview, API section)
ZoneId=0123456789abcdef0123456789abcdef
TokenFile=/etc/exponential/cloudflare-purge.token
TagPurge=disabled
PrefixPurge=disabled
PurgeEverything=disabled
```

Die geänderten Seiten werden über ihre eigenen URLs geleert ("files"). Seiten, die den geänderten Inhalt nur
**auflisten** (ein übergeordneter Ordner, eine Startseite mit den neuesten Nachrichten, ein Menü, ein Block mit
verwandten Inhalten auf einer anderen Seite), warten auf ihre Edge-Lebensdauer. Halten Sie diese Lebensdauer beim Leeren
nach URL kurz ([Edge-Lebensdauer](seiten-am-edge-cachen.md#edge-lebensdauer-etag-und-vary)).

## Leeren nach Cache-Tag

Mit einem Tarif, der nach Cache-Tag leert, nennt jede Seite die Inhalte, die sie zeigt, und eine Veröffentlichung leert
genau die Seiten, die die Änderung gezeigt haben, wo immer sie liegen.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
TagHeader=Cache-Tag
```

```ini
# settings/override/exp_proxy_purge.ini.append.php
[Driver_cdn]
TagPurge=enabled
```

- `TagHeader=Cache-Tag` lässt den Kernel die Purge-Tags jeder Seite durch Kommas getrennt senden, wie Cloudflare es
  verlangt. Cloudflare liest den Header und entfernt ihn, bevor die Antwort den Besucher erreicht, sodass die internen
  IDs nicht sichtbar sind.
- `TagHeader=inherit` in `exp_proxy_purge.ini` (die Vorgabe) sendet dieselben Tags, mit denen die Seiten ausgeliefert
  wurden.
- `./console ext:exp_proxy_purge:test` warnt, wenn `TagPurge=enabled` gesetzt ist, die Seiten aber kein `Cache-Tag`
  senden.
- Die URLs der geänderten Knoten werden ebenfalls geleert.

## Präfixe und alles

Manche Leerungen bedeuten "alles": das Ereignis `content/cache/all` des Kernels, jede Änderung mit `ChangePurges=all`
und `./console ext:exp_proxy_purge:purge --all`. Der Cloudflare-Treiber sendet das so:

| Einstellungen | Was Cloudflare erhält |
|---|---|
| `PurgeEverything=enabled` | `purge_everything`: die ganze Zone, **auch andere Hosts der Zone** |
| `PrefixPurge=enabled` | die Präfixe aus `SiteUrls[]` (Host und Pfad, ohne Schema): nur diese Website |
| keines von beiden | nur die URLs des Stapels; der Rest läuft von selbst ab |

`PrefixPurge=enabled` sendet außerdem die Präfixe, die ein Stapel nennt (`--prefix=` an der Konsole). Verwenden Sie es,
wo der Tarif das Leeren nach Präfix anbietet; sonst lassen Sie es aus.

## Mehrere Zonen, Hosts und Installationen

- **Mehrere Hosts in einer Zone** (`www.` und ein Sprach-Host): Führen Sie jeden in `SiteUrls[]` auf; ein Treiber.
- **Mehrere Zonen** (eine pro Sprachdomain): eine Gruppe `[Driver_<name>]` pro Zone, jede mit ihrer `ZoneId`, alle in
  `Drivers[]` aufgeführt. Das Token darf alle abdecken.
- **Mehrere Installationen in einer Zone**: Das Leeren nach Tag sendet die Tags des Kernels unverändert (`c57`, `l89`),
  sodass das Leeren der einen Installation auch die Seiten der anderen mit denselben IDs entfernt. Verwenden Sie für sie
  das Leeren nach URL oder getrennte Zonen.
- **Mehrere Webserver**: Das Leeren sendet der Server, auf dem veröffentlicht wurde; Cloudflare ist ein Cache für alle.
  Sorgen Sie dafür, dass der Cron-Teil auf mindestens einem Server läuft.
- **Zusätzlich mit Varnish**: Führen Sie `varnish` in `Drivers[]` vor `cdn` auf
  ([Cloudflare vor Varnish](../varnish/cloudflare-vor-varnish.md#beide-leeren)).

## Testen und von Hand leeren

```bash
./console ext:exp_proxy_purge:test --dry-run                 # every request each driver would send
./console ext:exp_proxy_purge:test                           # check the settings and the token, send a harmless probe
./console ext:exp_proxy_purge:purge --node=62 --dry-run
./console ext:exp_proxy_purge:purge --node=62
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news
./console ext:exp_proxy_purge:purge --tag=c57,pl2            # TagPurge=enabled only
./console ext:exp_proxy_purge:purge --prefix=https://www.example.com/news/
./console ext:exp_proxy_purge:status
```

Eine vollständige Prüfung nach einer Veröffentlichung:

```bash
curl -sI https://www.example.com/news | grep -i cf-cache-status   # HIT
# publish a change to /news in the administration
curl -sI https://www.example.com/news | grep -i cf-cache-status   # MISS, then HIT again
```

Leeren Sie beim Leeren von Hand zuerst den eigenen HTTP-Cache des Kernels, damit Cloudflare die neue Seite holt:
`./console exp:cache httpcache purge --node=62`, dann `ext:exp_proxy_purge:purge --node=62`.

## Warteschlange, Fehler und die Statusseite

- Fehlgeschlagene Aufrufe (eine Zeitüberschreitung, ein `5xx`, ein Rate Limit der API) werden `Retries`-mal wiederholt
  und dann in die Warteschlange gestellt (`QueueFailures=enabled`); der Cron-Teil `exp_proxy_purge` sendet die
  Warteschlange. Einträge, die älter als `MaxQueueAge` sind, werden verworfen.
- Nach `AlertAfterFailures` fehlgeschlagenen Sendungen in Folge erhält das Log `var/log/exp_proxy_purge.log` eine
  `ALERT`-Zeile und die Statusseite eine Warnung.
- Die schreibgeschützte Seite `exp_proxy_purge/status` der Administration zeigt die letzten Sendungen jedes Treibers.
- `401` oder `403` von der API: Das Token ist falsch, abgelaufen, auf eine andere Adresse gefiltert, oder ihm fehlt
  Cache Purge für diese Zone.

## Was der Treiber nicht tut

- Er ändert keine Einstellungen oder Regeln bei Cloudflare; er leert nur.
- Er leert keine Varianten von Cloudflare **Images** und keinen **R2**-Bucket; das sind keine Caches von Seiten.
- Er leert die Seiten aus `SiteUrls[]`. Ein Headless-Frontend auf Pages oder Workers rendert seine eigenen Seiten; leeren
  Sie diese aus Ihrem Webhook-Empfänger ([Headless und Edge](headless-und-edge.md#ein-frontend-am-edge-leeren)).

## Verwandte Seiten

- [Einstellungen von exp_proxy_purge](../varnish/einstellungen-von-exp-proxy-purge.md)
- [Leeren: Tags, URLs und Bans](../varnish/leeren-tags-urls-und-bans.md)
- [TagHeader und xkey](../varnish/tagheader-und-xkey.md)
- [Cache-Tags und Invalidierung (Headless)](../../headless/caching-und-invalidierung.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
