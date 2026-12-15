---
title: LiteSpeed Cache aus Exponential leeren
audience: admin, hosting, developer
summary: Was eine Veröffentlichung leert und wie es LSCache erreicht - der Header X-LiteSpeed-Purge auf der Antwort der Veröffentlichung (Standard), der mit Token geschützte Endpunkt exp_proxy_purge/lspurge für Cron-Teile, die Konsole und Importe, die Methode PURGE von vertrauten Adressen, URL-Leeren mit nacktem Pfad, weiches Leeren, das Tag-Präfix, alles, und ein CDN davor, das nach LiteSpeed geleert wird.
keywords: leeren, Purge, X-LiteSpeed-Purge, Leeren per Tag, Leeren per URL, nackter Pfad, url=, Delivery, header, both, http, lspurge, X-Exp-Purge-Token, Methode PURGE, vertraut T, accessControl, Stale, weiches Leeren, Grace, TagPrefix, ez-all, ContentChangePurges, Präfix-Ban, CDN, Cloudflare, Reihenfolge, exp_proxy_purge, Cron-Teil, Konsole, purge, tag purge, URL purge
type: guide
---
# Leeren

[LiteSpeed-Anleitung](README.md) · Zurück: [Angemeldete Benutzer](angemeldete-benutzer.md) · Weiter: [Sicherheit](sicherheit.md)

## Was eine Veröffentlichung leert

Dasselbe wie bei Varnish: Der Kernel meldet jede Änderung, für die er den View-Cache leert (`content/cache`), und
`exp_proxy_purge` macht daraus die Purge-Tags des eigenen HTTP-Caches des Kernels: mit `ContentChangePurges=tags` die
geänderten Knoten (`l`), die Listen ihrer Kinder (`pl`), auf sie bezogene Seiten (`rl`), die Objekte (`c`, `r`) und
`dq`; mit `ContentChangePurges=all` (Standard, für den Anfang empfohlen) das Tag `ez-all`, das jede Seite trägt. Die
URLs der geänderten Knoten (ihr Alias, nach einer Umbenennung oder Verschiebung auch der alte) werden ebenfalls geleert.

## Wie das Leeren LiteSpeed erreicht

LiteSpeed wendet `X-LiteSpeed-Purge` an, wenn er ein Header einer Antwort seines eigenen virtuellen Hosts ist, und
entfernt ihn, bevor die Antwort den Server verlässt. `[Driver_litespeed] Delivery`:

- **`header` (Standard).** Eine Veröffentlichung in einer Web-Anfrage (content/edit im Admin, eine Bearbeitung im
  Frontend) sendet den Header mit ihrer eigenen Antwort, meist dem `302` nach der Veröffentlichung; LiteSpeed wendet ihn
  bei einem `302` wie bei einem `200` an (getestet). Der Header wird nach jeder Änderung der Anfrage neu geschrieben,
  sodass die Antwort den ganzen Stapel einmal trägt. Wo keine Antwort unterwegs ist (Cron-Teile, `./console`-Befehle,
  Importe, die Warteschlange), wo die Ausgabe schon begonnen hatte, oder für das, was eine Antwort nicht erreicht (ein
  anderer Host, siehe [URLs](#urls)), sendet der Treiber automatisch über HTTP.
- **`both`.** Header und HTTP-Anfrage, immer.
- **`http`.** Nur HTTP.

**Über HTTP** sendet der Treiber ein POST an den Purge-Endpunkt der Website, `PurgePath` (die Modulansicht
`exp_proxy_purge/lspurge`), über den LiteSpeed-Listener aus `Servers[]` mit dem `Host` jedes Eintrags in `SiteUrls[]`.
Die Anfrage trägt `X-Exp-Purge-Token` (aus `TokenFile`, Modus `0600`). Der Endpunkt antwortet `405` auf alles außer
POST, `403` einem Aufrufer außerhalb von `[LiteSpeedSettings] PurgeAllowedAddresses[]` (standardmäßig Loopback) oder
mit falschem Token (in konstanter Zeit verglichen), und sonst mit den Zeilen `X-LiteSpeed-Purge`, die LiteSpeed
anwendet.

Ein fehlgeschlagenes Senden kommt in die Warteschlange und wird vom Cron-Teil `exp_proxy_purge` wiederholt; eine
Veröffentlichung wartet nie darauf (siehe [Notfälle](notfaelle.md)).

## Tags und das Präfix

Tags werden nackt und durch Kommas getrennt gesendet, fünfzig pro Header-Zeile:
`X-LiteSpeed-Purge: e1a2b3c_l59975,e1a2b3c_pl2`. Die LiteSpeed-Dokumentation erlaubt, `tag=` bei Tags wegzulassen;
beide Formen leerten auf OpenLiteSpeed 1.9.6 (getestet).

Jedes Tag trägt das Präfix der Installation (`httpcache.ini [LiteSpeedSettings] TagPrefix=auto`: `e`, sechs
Hexadezimalziffern des Installationspfads, `_`), auf den Seiten wie beim Leeren, sodass Installationen in einem
gemeinsamen virtuellen Host nie die Seiten der anderen leeren. „Alles" für eine Installation ist ihr `ez-all` mit
Präfix; `*` (alles im virtuellen Host) senden nur der Notschalter und „Alles leeren".

## URLs

Das Leeren einer URL ist eine Header-Zeile mit dem nackten Pfad und der Query: `X-LiteSpeed-Purge: /news/a?x=1`.
OpenLiteSpeed 1.9.6 ignorierte die dokumentierte Form `url=` und Komma-Listen von Pfaden und leerte einen nackten Pfad,
einen pro Zeile, für den Host der Antwort, die ihn trug (getestet). Der Treiber setzt deshalb auf die Antwort der
Veröffentlichung nur die URLs ihres eigenen Hosts und sendet die übrigen mit dem richtigen `Host` über HTTP. Eine
Veröffentlichung aus einem Admin auf eigenem Host (womöglich ein anderer virtueller Host) sendet alles über HTTP.

Mit `UrlMethod=PURGE` gehen URLs stattdessen als `PURGE`-Anfragen, die LiteSpeed nur von einer vertrauten Adresse
annimmt (`accessControl` mit nachgestelltem `T`, getestet). Das Leeren von `/x` verwarf keine Kopie, die über
`/x?utm_source=...` entstanden war (getestet): Dafür sind die Tags da.

## Weiches Leeren

Mit `Stale=enabled` beginnt jede Purge-Zeile mit `stale,`. Auf OpenLiteSpeed 1.9.6 rendert die erste Anfrage danach
die Seite neu, während die Anfragen, die inzwischen kommen, die alte Kopie erhalten (getestet): das Gegenstück zu Grace
bei Varnish. Ein normales Leeren lässt jede gleichzeitige Anfrage rendern. Standardmäßig aus, damit Redakteure ihre
Änderung schon bei der nächsten Anfrage sehen.

## Von Hand leeren

```bash
./console ext:exp_proxy_purge:purge --tag=l2,pl2 --driver=litespeed
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news --driver=litespeed
./console ext:exp_proxy_purge:purge --node=59975 --dry-run
./console ext:exp_proxy_purge:litespeed --purge-all
```

Die Statusseite (`exp_proxy_purge/status`) bietet dasselbe als Schaltflächen: alles leeren, Tags leeren, URLs leeren.

## Ein CDN davor

Erst LiteSpeed leeren, dann das CDN: Zuerst geleert, holte das CDN die alte Seite wieder von LiteSpeed und bewahrte sie
eine weitere Lebensdauer auf. `exp_proxy_purge` sendet jeden Treiber eines CDN (`cloudflare`) nach den übrigen,
gleich in welcher Reihenfolge `Drivers[]` sie nennt.

## Was keine Entsprechung hat

Varnish kann jede Seite unter einem URL-Präfix bannen. LSCache kennt kein Leeren nach Präfix oder Muster (seine
Dokumentation: „Regex and wildcards are not supported"). Ein Teilbaum wird über seine Tags geleert (jede Seite trägt die
Tags ihres Pfads), jede geänderte URL über ihr eigenes Leeren.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
