---
title: Cloudflare vor Varnish für Exponential
audience: admin, hosting
summary: Zwei Caches hintereinander - Cloudflare am Edge, Varnish am Ursprung - mit Exponential dahinter - was jeder hält, die Umgehung bei Sitzungs- und is_logged_in-Cookies bei Cloudflare, beide leeren mit exp_proxy_purge (Varnish-Treiber und Cloudflare-Treiber, URLs oder Cache-Tag), Adresse und Schema des Besuchers durch beide hindurch und wann Sie Varnish weglassen.
keywords: Cloudflare, CDN, Edge-Cache, Varnish, zwei Caches, Cache Rules, Cache bei Cookie umgehen, is_logged_in, eZSESSID, s-maxage, Cache-Tag, TagHeader, Driver_cdn, Type=cloudflare, ZoneId, TokenFile, TagPurge, PrefixPurge, PurgeEverything, CF-Connecting-IP, X-Forwarded-For, X-Forwarded-Proto, TrustedProxies, Ursprung, Reihenfolge der Leerung, edge cache, two caches, bypass cache on cookie, origin, purge order
type: guide
---
# Cloudflare vor Varnish

[Varnish-Anleitung](README.md) · Zurück: [nginx-Microcache](nginx-microcache-als-alternative.md) · Weiter: [Hinweise zu Platform und DXP](hinweise-zu-platform-und-dxp.md)

```
visitor --> Cloudflare (edge cache) --> TLS terminator --> Varnish --> Exponential
```

## Inhalt

1. [Was jeder Cache hält](#was-jeder-cache-hält)
2. [Die Cache-Regeln von Cloudflare](#die-cache-regeln-von-cloudflare)
3. [Beide leeren](#beide-leeren)
4. [Adresse und Schema durch zwei Proxys](#adresse-und-schema-durch-zwei-proxys)
5. [Brauchen Sie beide?](#brauchen-sie-beide)

## Was jeder Cache hält

- **Cloudflare** speichert statische Dateien von sich aus. HTML wird nur gespeichert, wenn eine Cache Rule es sagt
  ("Eligible for cache"). Cloudflare beachtet das `Cache-Control` des Ursprungs (`s-maxage` vor `max-age`), sofern keine
  Regel die Edge-Lebensdauer überschreibt.
- **Varnish** speichert anonyme Seiten und statische Dateien so, wie es die Referenz-VCL sagt.

Die Antworten des Kernels an anonyme Besucher tragen `public, max-age=300`. Cloudflare darf sie an jedem Edge-Standort so
lange halten; Varnish darf sie mit Leerungen länger halten (der optionale `beresp.ttl`-Block der Referenz-VCL).

## Die Cache-Regeln von Cloudflare

Eine Cache Rule für den Host der Website, die HTML speichert, muss den Cache **umgehen**, wenn die Anfrage ein Cookie
trägt, das sie persönlich macht, genau wie die VCL es tut:

- Wenn: der Hostname ist `www.example.com`, das Cookie enthält weder `is_logged_in=` noch `eZSESSID` noch `PHPSESSID`,
  und der Pfad beginnt nicht mit `/user/`, `/shop/`, `/content/edit`, `/content/action`.
- Dann: eligible for cache; Edge-TTL: den Cache-Control-Header des Ursprungs verwenden.
- Eine zweite Regel (oder dieselbe mit der umgekehrten Bedingung): Cache umgehen.

Die Dokumentation von Cloudflare beschreibt den aktuellen Regel-Editor; die Bedingungen oben sind der Teil, der für
Exponential spezifisch ist.

## Beide leeren

`exp_proxy_purge` sendet jede Änderung an jeden Treiber; tragen Sie beide ein:

```ini
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=varnish
Drivers[]=cdn
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://127.0.0.1:6081
TagMode=xkey

[Driver_cdn]
Type=cloudflare
ZoneId=0123456789abcdef0123456789abcdef
TokenFile=/etc/exponential/cloudflare-purge.token
TagPurge=disabled
PrefixPurge=disabled
PurgeEverything=disabled
```

- Das Token braucht die Berechtigung "Zone, Cache Purge" und liegt in einer Datei mit Modus 0600, nie in einer
  INI-Datei.
- `TagPurge=disabled` leert die geänderten URLs, was jeder Tarif kann. Mit einem Tarif, der nach Tag leert, setzen Sie
  `TagPurge=enabled` **und** `httpcache.ini TagHeader=Cache-Tag`. Dann in der Referenz-VCL:
  - die Tags für xkey in `vcl_backend_response` kopieren:
    `set beresp.http.xkey = regsuball(beresp.http.Cache-Tag, ",", " ");`
  - die Zeile `unset resp.http.Cache-Tag;` aus `vcl_deliver` entfernen, weil Cloudflare den Header lesen muss.
    Cloudflare entfernt `Cache-Tag` selbst, bevor eine Antwort den Besucher erreicht.
- "Alles" leert die Zone nur mit `PurgeEverything=enabled`; mit `PrefixPurge=enabled` die Präfixe aus `SiteUrls[]`;
  sonst werden nur URLs geleert, und der Rest läuft ab.
- Reihenfolge: Beide Leerungen gehen am Ende derselben Anfrage hinaus. Holt Cloudflare die Seite neu, bevor Varnish
  geleert hat, kann es die alte Kopie noch einmal von Varnish bekommen. Tragen Sie `varnish` vor `cdn` in `Drivers[]`
  ein; halten Sie für Seiten, bei denen das wichtig ist, die Edge-Lebensdauer von Cloudflare kurz.

## Adresse und Schema durch zwei Proxys

- Cloudflare sendet `CF-Connecting-IP` und ergänzt `X-Forwarded-For`; es setzt `X-Forwarded-Proto`. Der TLS-Terminator
  vor Varnish muss diese nur von den Adressen von Cloudflare übernehmen und darf `X-Forwarded-Proto` nicht mit seiner
  eigenen Sicht überschreiben, wenn die Strecke von Cloudflare ohnehin HTTPS ist.
- Tragen Sie in `TrustedProxies[]` Varnish (Loopback) und den Terminator ein. Wenn Sie zusätzlich den veröffentlichten
  Bereichen von Cloudflare vertrauen, findet der Kernel die Adresse des Besuchers in `X-Forwarded-For`; halten Sie diese
  Liste aktuell.
- Lassen Sie nur die Adressen von Cloudflare zum Ursprung durch, damit niemand den Edge umgeht.

## Brauchen Sie beide?

Cloudflare allein, mit dem HTTP-Cache des Kernels am Ursprung, deckt die meisten Websites ab: Der Edge fängt den
anonymen Verkehr ab, und der Kernel beantwortet Fehltreffer und Mitglieder aus seinem Speicher. Nehmen Sie Varnish
hinzu, wenn der Ursprung mehrere Webserver hat, oder wenn Sie am Ursprung lange Lebensdauern mit Tag-Leerungen wollen,
während Cloudflare Seiten nur kurz hält.

Für Cloudflare ohne Varnish und für den Rest von Cloudflare (Sicherheitsregeln, R2, Workers, Lastverteilung) lesen Sie
[Seiten am Edge cachen](../cloudflare/seiten-am-edge-cachen.md) und die [Cloudflare-Anleitung](../cloudflare/README.md).

## Verwandte Seiten

- [Cloudflare mit Exponential](../cloudflare/README.md): die ganze Anleitung, auch Cloudflare ohne Varnish
- [CDN (Hosting)](../../hilfe/hosting/leistung/cdn.md)
- [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md)
- [TLS-Terminierung und weitergeleitete Header](tls-terminierung-und-weitergeleitete-header.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
