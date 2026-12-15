---
title: Varnish leeren - Tags, URLs und Bans
audience: admin, hosting, developer
summary: Was eine Veröffentlichung an Varnish sendet und wann, Leeren von Hand über die Konsole und mit curl, PURGE per xkey-Tag gegen BAN per regulärem Ausdruck, weiches Leeren, URL-Leerungen und umbenannte Seiten, alles leeren und wie Sie sicherstellen, dass der HTTP-Cache des Kernels und Varnish gemeinsam geleert werden.
keywords: leeren, Purge, PURGE, BAN, xkey-purge, xkey-softpurge, weiches Leeren, X-Ban-Tags, X-Ban-Header, X-Ban-Url, X-Ban-Host, ez-all, content/cache, content/cache/all, Smart View Cache Clear, ext:exp_proxy_purge:purge, exp:cache httpcache purge, ban.list, varnishadm, HistoryUrlsPerNode, alles leeren, curl -X PURGE, purge, soft purge, purge everything
type: guide
---
# Leeren: Tags, URLs und Bans

[Varnish-Anleitung](README.md) · Zurück: [Einstellungen von exp_proxy_purge](einstellungen-von-exp-proxy-purge.md) · Weiter: [Angemeldete Benutzer](angemeldete-benutzer-und-rollenbewusster-cache.md)

## Inhalt

1. [Was eine Veröffentlichung sendet](#was-eine-veröffentlichung-sendet)
2. [Leeren von Hand](#leeren-von-hand)
3. [PURGE, weiches Leeren oder BAN](#purge-weiches-leeren-oder-ban)
4. [URL-Leerungen und umbenannte Seiten](#url-leerungen-und-umbenannte-seiten)
5. [Alles leeren](#alles-leeren)
6. [Reihenfolge: erst der Kernel, dann Varnish](#reihenfolge-erst-der-kernel-dann-varnish)

## Was eine Veröffentlichung sendet

1. Der Redakteur veröffentlicht. Der Kernel leert seine View-Caches (Smart View Cache Clear) und löst `content/cache` mit
   den IDs von Knoten und Objekten aus.
2. Der HTTP-Cache des Kernels leert bei diesem Ereignis seine eigenen Kopien (`ContentChangePurges`).
3. `exp_proxy_purge` sammelt die Tags (`l`, `pl`, `rl`, `c`, `r`, `dq` oder `ez-all`) und die URLs der geänderten
   Knoten, entfernt Doppelte und sendet sie am Ende der Anfrage an jeden Server jedes Treibers:

```
PURGE / HTTP/1.1
Host: 127.0.0.1:6081
X-Purge-Token: ...
xkey-purge: l62 pl62 rl62 l2 pl2 rl2 c57 r57 dq

PURGE /news/my-article HTTP/1.1
Host: www.example.com
X-Purge-Token: ...
```

Große Stapel (mehr als `QueueThreshold` Einträge) und fehlgeschlagene Sendungen warten auf den Cron-Teil. Verschieben,
Verbergen, Löschen, die Änderung einer Rolle oder einer Klasse (`content/cache/all`) laufen genauso; Letzteres leert
alles.

## Leeren von Hand

Über Exponential, das dieselben Anfragen baut wie eine Veröffentlichung:

```bash
./console ext:exp_proxy_purge:purge --node=62 --dry-run
./console ext:exp_proxy_purge:purge --node=62
./console ext:exp_proxy_purge:purge --tag=c57,pl2
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news
./console ext:exp_proxy_purge:purge --prefix=https://www.example.com/news/
./console ext:exp_proxy_purge:purge --all
```

Der eigene HTTP-Cache des Kernels wird getrennt geleert:

```bash
./console exp:cache httpcache purge --node=62
./console exp:cache httpcache purge --tag=c57,pl2
./console exp:cache httpcache clear
```

Direkt gegen Varnish, von einer Adresse in `purgers`:

```bash
TOKEN=$(cat /etc/exponential/varnish-purge.token)
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'xkey-purge: l62' http://127.0.0.1:6081/
# Purged 2 objects
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'xkey-softpurge: l62' http://127.0.0.1:6081/
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'Host: www.example.com' http://127.0.0.1:6081/news
curl -s -X BAN -H "X-Purge-Token: $TOKEN" -H 'X-Ban-Url: ^/news/' -H 'X-Ban-Host: www.example.com' http://127.0.0.1:6081/
varnishadm ban.list
```

## PURGE, weiches Leeren oder BAN

| | `PURGE` + `xkey-purge` | `PURGE` + `xkey-softpurge` | `BAN` |
|---|---|---|---|
| Braucht | xkey-vmod | xkey-vmod | nichts |
| Wirkung | Objekte sofort entfernt | Objekte abgelaufen, innerhalb der Grace ausgeliefert, während sie neu geholt werden | ein Eintrag in der Ban-Liste; Objekte werden beim Nachschlagen oder vom Lurker geprüft |
| Nächster Besucher | wartet auf das Backend | wird sofort mit der alten Kopie bedient | wartet auf das Backend |
| Verwendung | die Voreinstellung | sehr belebte Seiten, bei denen ein paar Sekunden alter Inhalt hinnehmbar sind | kein vmod verfügbar, oder ein Pfad-Präfix |

`exp_proxy_purge` sendet `xkey-purge`. Damit es weich leert, setzen Sie `TagRequestHeader=xkey-softpurge`; die
Referenz-VCL verarbeitet beides.

## URL-Leerungen und umbenannte Seiten

Eine URL-Leerung entfernt eine Adresse auf einem Host, sowohl ihre `https`- als auch ihre `http`-Kopie (die
Referenz-VCL startet einmal neu). Nach einer Umbenennung liegt die Seite noch unter ihrem alten Alias im Cache:
`exp_proxy_purge` leert bis zu `HistoryUrlsPerNode` ältere Aliasse jedes Knotens, dazu Übersetzungen und eigene
Aliasse. `SiteUrls[]` und `PathPrefix` müssen die öffentliche Website beschreiben, sonst sind die geleerten URLs nicht
die URLs, die Besucher verwenden.

Tags umgehen all das: Eine Tag-Leerung findet die Seite unabhängig von ihrer Adresse, ihrer Query oder ihrer Kodierung.

## Alles leeren

- `exp_proxy_purge`: `./console ext:exp_proxy_purge:purge --all` sendet das Tag `ez-all` (`TagMode=xkey`), das jede
  Seite des HTTP-Caches des Kernels trägt. Statische Dateien tragen keine Tags und bleiben.
- Varnish selbst, alles einschließlich statischer Dateien: `varnishadm 'ban req.url ~ .'`.
- Ein Neustart von Varnish leert auch seinen Speicher und ist der langsamste Weg.

## Reihenfolge: erst der Kernel, dann Varnish

Der Kernel leert seine eigenen Kopien während der veröffentlichenden Anfrage; `exp_proxy_purge` sendet am Ende derselben
Anfrage an Varnish. Wenn Varnish die Seite erneut holt, rendert der Kernel sie frisch. Leeren Sie nur Varnish (mit
`curl`), während der HTTP-Cache des Kernels noch die alte Seite hält, füllt sich Varnish nur wieder mit der alten Seite.
Leeren Sie von Hand in derselben Reihenfolge wie eine Veröffentlichung: zuerst `exp:cache httpcache purge`, dann
`ext:exp_proxy_purge:purge`.

## Verwandte Seiten

- [TagHeader und xkey](tagheader-und-xkey.md)
- [Testen mit curl, varnishlog und varnishstat](testen-mit-curl-varnishlog-varnishstat.md)
- [Cache-Steuerung von der Konsole](../../bc/6.0/cache-konsole.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
