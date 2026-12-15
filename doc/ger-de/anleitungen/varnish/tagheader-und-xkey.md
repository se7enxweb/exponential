---
title: TagHeader und xkey - die Purge-Tags jeder Seite
audience: admin, hosting, developer
summary: Wie httpcache.ini [HttpCacheSettings] TagHeader=xkey jede Seite ihre Purge-Tags nennen lässt, was jedes Tag (ez-all, c, ct, l, pl, p, s, dq, r, rl) bedeutet, wie das xkey-vmod sie indiziert und wie die Tags einer Seite und die Tags einer Leerung zusammenfinden.
keywords: TagHeader, xkey, Surrogate-Key, Cache-Tag, ProxyHeaders, Purge-Tags, ez-all, l<node>, pl<parent>, c<object>, ct<class>, s<section>, p<path>, dq, r, rl, xkey-vmod, xkey.purge, xkey.softpurge, ezpHttpCacheContract, tagHeaders, tagHeaderName, addTags, ContentChangePurges, purge tags, xkey vmod
type: guide
---
# TagHeader und xkey

[Varnish-Anleitung](README.md) · Zurück: [Die HTTP-Cache-Schichten](http-cache-ueberblick.md) · Weiter: [Varnish einrichten](einrichtung-schritt-fuer-schritt.md)

Eine Seite wird per Tag aus Varnish geleert, wenn die Seite ihre Tags **trägt** und die Leerung eines davon **nennt**.
Der Kernel sendet die Tags; das xkey-vmod merkt sich, welches gespeicherte Objekt welche Tags hat; `exp_proxy_purge`
nennt die Tags einer Änderung. Diese Seite beschreibt alle drei.

## Inhalt

1. [Den Header einschalten](#den-header-einschalten)
2. [Die Tags](#die-tags)
3. [Wie xkey sie verwendet](#wie-xkey-sie-verwendet)
4. [Was eine Änderung leert](#was-eine-änderung-leert)
5. [Andere Header-Namen](#andere-header-namen)
6. [Eigene Tags](#eigene-tags)

## Den Header einschalten

Der Header gehört zum rollenbewussten HTTP-Cache, also muss dieser eingeschaltet sein:

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
TagHeader=xkey
```

Leeren Sie danach den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`) und rufen Sie eine Seite ab:

```bash
curl -sI https://www.example.com/ | grep -i -E '^(xkey|x-exp-cache|cache-control):'
# xkey: ez-all c57 ct23 l2 pl1 s1 p1 p2
# x-exp-cache: MISS
# cache-control: public, max-age=300
```

Fakten aus dem Code (`kernel/private/classes/httpcache/ezphttpcachecontract.php`):

- `TagHeader=disabled` (die Voreinstellung), leer, `false`, `off` oder `none` sendet keinen Header. Die ältere
  Einstellung `ProxyHeaders=enabled` bedeutet weiterhin `xkey`, wenn `TagHeader` nichts anderes sagt (`tagHeaderName()`).
- Der Wert muss ein gültiger Header-Name sein; `Content-Length`, `Transfer-Encoding`, `Connection`, `Content-Type` und
  `Set-Cookie` werden abgelehnt.
- Die Tags sind durch Leerzeichen getrennt, außer bei `Cache-Tag`: Dort trennen Kommas, weil Cloudflare eine
  Kommaliste liest (`tagHeaderValue()`).
- Eine gerade gerenderte Seite (`MISS`) und eine aus dem HTTP-Cache ausgelieferte Seite (`HIT`) tragen denselben Header,
  im Early Exit und in Velocity. Eine gespeicherte Seite wiederholt nie einen Tag-Header anderen Namens, den ein älterer
  Eintrag aufbewahrt hat.

## Die Tags

| Tag | Bezeichnet | Gesetzt aus |
|---|---|---|
| `ez-all` | jede Seite des HTTP-Caches | immer |
| `c<object>` | das angezeigte Inhaltsobjekt | der Inhaltsansicht |
| `ct<class>` | seine Inhaltsklasse | der Inhaltsansicht |
| `l<node>` | den angezeigten Knoten und den Hauptknoten des Objekts | der Inhaltsansicht; `fetch( 'content', 'node' )` |
| `pl<parent>` | den Elternknoten | der Inhaltsansicht; `fetch( 'content', 'list' )` und `list_count` der Kinder eines Elternknotens |
| `s<section>` | die Sektion | der Inhaltsansicht |
| `p<node>` | jeden Knoten des Pfades, von der Wurzel bis zur Seite | der Inhaltsansicht |
| `dq` | Seiten mit Listen, die sich nicht genau benennen lassen (tiefere `tree`-Fetches, Abfrage-Blöcke von Layouts) | beim Rendern |
| `r<object>`, `rl<node>` | Seiten, die mit einem Objekt oder Knoten verwandt sind | nur Erweiterungen, über `ezpHttpCacheListener::addTags()` |

`ezpHttpCacheListener::tags()` bildet die erste Gruppe; Templates fügen beim Rendern weitere hinzu.

## Wie xkey sie verwendet

Das xkey-vmod liest den Antwort-Header namens **`xkey`** jedes Objekts, das Varnish speichert, und führt einen Index
von jedem Tag zu den Objekten, die es tragen. Dafür muss nichts in die VCL geschrieben werden; `import xkey;` genügt.
Eine Leerung ruft dann auf:

- `xkey.purge("c57 l2")`: Jedes Objekt mit `c57` oder `l2` wird sofort entfernt;
- `xkey.softpurge("c57 l2")`: Dieselben Objekte werden als abgelaufen markiert, bleiben aber innerhalb ihrer Grace
  nutzbar, sodass der nächste Besucher sofort bedient wird, während eine frische Kopie geholt wird.

Beide geben die Zahl der berührten Objekte zurück, die die Referenz-VCL in die Antwort schreibt: `200 Purged 3 objects`.

Die Tags bleiben in den Headern des gespeicherten Objekts. Die Referenz-VCL entfernt den Header `xkey` in `vcl_deliver`
für jeden Client außerhalb der ACL `debuggers` ([Sicherheit](sicherheit.md)).

## Was eine Änderung leert

`exp_proxy_purge` sendet die Tags, die der Kernel in seinem eigenen HTTP-Cache leeren würde (`[GeneralSettings]
ChangePurges=inherit` folgt `httpcache.ini ContentChangePurges`):

| `ContentChangePurges` | Eine Veröffentlichung von Objekt 57 an Knoten 62 leert zum Beispiel |
|---|---|
| `all` (die Voreinstellung) | `ez-all`: jede Seite in Varnish |
| `tags` | `l<node> pl<node> rl<node>` für jeden Knoten, den Smart View Cache Clear des Kernels nennt (Knoten 62, sein Elternknoten, verwandte Knoten), `c57 r57` und `dq` |

`all` ist sicher und einfach: Jede Änderung leert den Cache (auch den eigenen HTTP-Cache des Kernels), und jede Seite
wird bei ihrer nächsten Anfrage einmal neu gerendert. `tags` lässt den Rest der Website im Cache und ist für
Installationen gedacht, deren Templates Inhalte nicht auf Wegen lesen, die die Tags nicht sehen
([Der rollenbewusste HTTP-Cache](../../bc/6.0/httpcache.md)).

## Andere Header-Namen

| `TagHeader` | Für | In Varnish |
|---|---|---|
| `xkey` | Varnish mit dem xkey-vmod | direkt indiziert |
| `Surrogate-Key` | Fastly, oder Varnish-Setups, die ihn kopieren | in `vcl_backend_response` nach `xkey` kopieren (auskommentierter Block in der Referenz-VCL) |
| `Cache-Tag` | Cloudflare (Leeren per Tag) | kommagetrennt: mit `regsuball(beresp.http.Cache-Tag, ",", " ")` kopieren |

Eine Installation sendet einen Header. Wenn Cloudflare per Tag leert und Varnish dahinter steht, senden Sie `Cache-Tag`
und kopieren ihn in Varnish nach `xkey` ([Cloudflare vor Varnish](cloudflare-vor-varnish.md)).

## Eigene Tags

Eine Erweiterung, die etwas rendert, das die Standard-Tags nicht beschreiben, versieht die Seite beim Rendern mit Tags:

```php
ezpHttpCacheListener::addTags( array( 'r' . $objectID ) );
```

und leert sie über den Kernel (`ezpHttpCacheListener` leert seine eigenen Kopien) und über
`ext:exp_proxy_purge:purge --tag=r57` für Varnish.

## Verwandte Seiten

- [httpcache.ini für Varnish](einstellungen-in-httpcache-ini.md)
- [Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md)
- [Cache-Steuerung von der Konsole](../../bc/6.0/cache-konsole.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
