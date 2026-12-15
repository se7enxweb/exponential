---
title: Die Referenz-VCL erklärt
audience: admin, hosting, developer
summary: share/varnish/default.vcl Subroutine für Subroutine gelesen - Backend und Health-Probe, die ACLs purgers und debuggers, das Purge-Token, PURGE mit xkey-purge und xkey-softpurge, URL-Leerungen der http- und https-Kopie, BAN per Tags und per Präfix, die Regeln für anonyme und angemeldete Besucher, statische Dateien, Hashing, Grace, nicht cachebare Antworten und was Besucher nie sehen.
keywords: VCL, default.vcl, vcl 4.1, import xkey, import std, Backend, Probe, acl purgers, acl debuggers, exp_purge_allowed, exp_purge, std.fileread, purge.token, X-Purge-Token, xkey-purge, xkey-softpurge, xkey.purge, xkey.softpurge, return (purge), vcl_purge, Restart, BAN, std.ban, std.ban_error, X-Ban-Tags, X-Ban-Header, X-Ban-Url, X-Ban-Host, Lurker, vcl_recv, vcl_hash, X-Forwarded-Proto, std.querysort, req.grace, std.healthy, vcl_backend_response, beresp.grace, beresp.keep, uncacheable, hit-for-miss, do_gzip, vcl_deliver, X-Cache, ESI, backend, probe, restart, lurker
type: guide
---
# Die Referenz-VCL erklärt

[Varnish-Anleitung](README.md) · Zurück: [Varnish einrichten](einrichtung-schritt-fuer-schritt.md) · Weiter: [httpcache.ini für Varnish](einstellungen-in-httpcache-ini.md)

Diese Seite geht [`share/varnish/default.vcl`](../../../../share/varnish/default.vcl) in der Reihenfolge der Datei
durch. Halten Sie die Datei daneben offen. Die Namen von Einstellungen stehen genau so da wie im Code.

## Inhalt

1. [Kopf und Imports](#kopf-und-imports)
2. [Backend und Probe](#backend-und-probe)
3. [Die ACLs](#die-acls)
4. [exp_purge_allowed: wer leeren darf](#exp_purge_allowed-wer-leeren-darf)
5. [exp_purge: PURGE und BAN](#exp_purge-purge-und-ban)
6. [vcl_recv](#vcl_recv)
7. [vcl_hash](#vcl_hash)
8. [vcl_backend_response](#vcl_backend_response)
9. [vcl_deliver](#vcl_deliver)
10. [vcl_purge und vcl_synth](#vcl_purge-und-vcl_synth)
11. [ESI](#esi)
12. [Änderungen testen](#änderungen-testen)

## Kopf und Imports

`vcl 4.1;` ist die VCL-Syntax von Varnish 6 und 7. `import std;` liefert `std.fileread`, `std.ban`, `std.healthy` und
`std.querysort`; `import xkey;` lädt den Tag-Index aus varnish-modules. Wenn `import xkey` nicht kompiliert, passt der
Build von varnish-modules nicht zum laufenden Varnish.

## Backend und Probe

```vcl
backend exponential {
    .host = "127.0.0.1";
    .port = "8080";
    .first_byte_timeout = 60s;
    ...
    .probe = { .request = "HEAD / HTTP/1.1" "Host: www.example.com" ... .expected_response = 200; }
}
```

- `first_byte_timeout = 60s`: Eine kalte Seite einer großen Website kann Sekunden brauchen; eine Veröffentlichung, die
  den Cache leert, darf nicht in eine Welle von `503` münden.
- Die Probe ruft die Startseite **mit dem Host der Website** ab, prüft also PHP, die Datenbank und den Siteaccess, nicht
  nur einen offenen Port. Alle zehn Sekunden; drei gute Antworten aus fünf machen das Backend gesund.
- Eine Website, deren `/` auf ein Sprachsegment umleitet, antwortet `301`: Proben Sie die Zieladresse, oder setzen Sie
  `.expected_response = 301`.

## Die ACLs

`purgers` sind die Adressen, die `PURGE` und `BAN` senden dürfen: jeder Webserver und Cron-Host, auf dem Exponential
läuft (veröffentlicht wird in Web-Anfragen und in Skripten). `debuggers` sind die Adressen, die `X-Cache`, `xkey` und
`X-Exp-Cache` in den Antworten sehen. Beide enthalten ab Werk nur Loopback. Tragen Sie in keine von beiden einen
öffentlichen Bereich ein.

## exp_purge_allowed: wer leeren darf

```vcl
set req.http.X-Exp-Purge-Token = regsub(std.fileread("/etc/varnish/purge.token"), "\s+$", "");
if (req.http.X-Exp-Purge-Token != "" && req.http.X-Purge-Token != req.http.X-Exp-Purge-Token) {
    return (synth(403, "Forbidden"));
}
```

- Die Adresse muss in `purgers` stehen, sonst `403`.
- Wenn `/etc/varnish/purge.token` existiert und nicht leer ist, muss die Anfrage denselben Wert in `X-Purge-Token`
  tragen (`exp_proxy_purge`: `AuthHeaderName=X-Purge-Token`, `AuthHeaderValueFile` eine 0600-Datei mit dem Wert).
  Fehlt die Datei oder ist sie leer, entscheidet die ACL allein; der mitgelieferte Test belegt beide Fälle.
- `std.fileread` liest die Datei einmal pro geladener VCL. Führen Sie nach einer Änderung des Tokens `varnishreload` aus.
- Der Token-Header wird vor allem anderen entfernt, sodass er nie das Backend oder eine Log-Zeile davon erreicht.
- Ein Restart (`req.restarts > 0`) ist die zweite Hälfte einer URL-Leerung und wird nicht erneut geprüft.

## exp_purge: PURGE und BAN

| Anfrage | Header | Wirkung | Antwort |
|---|---|---|---|
| `PURGE /` | `xkey-purge: c57 l2` | `xkey.purge()`: Jedes Objekt mit einem der Tags wird entfernt | `200 Purged <n> objects` |
| `PURGE /` | `xkey-softpurge: c57 l2` | `xkey.softpurge()`: Die Objekte laufen ab und bleiben für die Grace nutzbar | `200 Soft-purged <n> objects` |
| `PURGE /news` | keiner der beiden, `Host: www.example.com` | diese URL auf diesem Host, die https-Kopie, dann die http-Kopie | `200 Purged` |
| `BAN /` | `X-Ban-Tags: (^\|[ ,])(l2\|c57)([ ,]\|$)`, `X-Ban-Header: xkey` | `std.ban()` auf `obj.http.xkey` | `200 Banned tags` |
| `BAN /` | `X-Ban-Url: ^/news`, `X-Ban-Host: www.example.com` | `std.ban()` auf die gespeicherte URL und den Host | `200 Banned URLs` |

Einzelheiten, auf die es ankommt:

- `xkey-purge` ist der Header, den `exp_proxy_purge` mit `TagMode=xkey` sendet (`TagRequestHeader=xkey-purge`, bis zu
  `TagsPerRequest=50` Tags pro Anfrage).
- **URL-Leerungen** laufen über `return (purge)`, das jede Variante eines Hashes entfernt (gzip und unkomprimiert). Der
  Hash enthält auch `X-Forwarded-Proto`, also leert die VCL die `https`-Kopie, und `vcl_purge` startet die Anfrage
  einmal neu, um die `http`-Kopie zu leeren.
- **Bans per Tags** (`TagMode=ban`) brauchen kein vmod. `exp_proxy_purge` sendet einen regulären Ausdruck mit `[ ,]`
  darin. Ein Ban-Argument endet am ersten Leerzeichen; deshalb schreibt die VCL jedes `[ ,]` in `[[:space:],]` um, das
  dasselbe trifft, und weist jedes andere Leerzeichen ab. `X-Ban-Header` darf nur `xkey`, `Surrogate-Key` oder
  `Cache-Tag` sein: Ein Absender von Leerungen darf nicht auf einen beliebigen Header bannen können.
- **Bans per URL** prüfen `obj.http.x-url` und `obj.http.x-host`, Header, die `vcl_backend_response` in jedes Objekt
  schreibt. Bans, die nur `obj.*` prüfen, arbeitet der Ban-Lurker im Hintergrund ab, und sie stauen sich nicht.
- `std.ban()` gibt bei einem fehlerhaften Ausdruck false zurück, und die Antwort ist `400` mit `std.ban_error()` als
  Grund.

## vcl_recv

In dieser Reihenfolge:

1. `X-Forwarded-Proto` wird auf `http` gesetzt, wenn der TLS-Terminator ihn nicht gesetzt hat.
2. Leerungen ([oben](#exp_purge-purge-und-ban)).
3. Alles außer `GET` und `HEAD` wird durchgereicht (`POST`, `PUT`, `PATCH`, `DELETE`, `OPTIONS`) oder bei einer
   unbekannten Methode mit `405` abgewiesen.
4. WebSocket-Upgrades werden durchgeleitet (pipe).
5. **Statische Dateien** unter `/design/`, `/extension/<name>/design/`, `/share/icons/`, `/var/<site>/cache/public/` und
   `/var/<site>/storage/images/` mit der Endung einer statischen Datei: Das Cookie wird entfernt und die Datei für alle
   gecacht.
6. Der **Administrations-Host** (ab Werk `^(admin|edit)\.`) wird durchgereicht.
7. **Modulansichten**, die einem Besucher gehören oder Zustand ändern, werden durchgereicht, mit oder ohne
   Siteaccess-Segment davor: `user`, `shop`, `content/edit`, `content/action`, `content/versionview`,
   `content/download`, `content/collectedinfo`, `content/tipafriend`, `notification`, `ezjscore/call`,
   `exp_proxy_purge`, `layout/set`, `ezmultiupload`, `collaboration`, `search`, `content/search`, `ezinfo`.
8. **Angemeldete Besucher und Sitzungen** werden durchgereicht: ein Cookie namens `eZSESSID...` (`site.ini [Session]
   SessionNamePrefix` mit `SessionNameHandler=custom`), `PHPSESSID` (`SessionNameHandler=default`) oder ein nicht
   leeres `is_logged_in`.
9. Alle anderen sind **anonym**: Der Header `Cookie` wird entfernt, Tracking-Parameter (`utm_*`, `gclid`, `fbclid`,
   `msclkid`, `mc_*`) fallen weg, die Query wird sortiert (`std.querysort`).
10. Solange das Backend gesund ist, wird ein abgelaufenes Objekt höchstens 60 Sekunden lang verwendet, während ein
    frisches geholt wird (`req.grace = 60s`, so viel wie die Voreinstellung `StaleWhileRevalidate` des Kernels). Ein
    krankes Backend erlaubt die ganze `beresp.grace`.

## vcl_hash

URL, Host und `X-Forwarded-Proto`. Das Schema gehört zum Schlüssel, weil eine für `https` gerenderte Seite
`https`-Links und ein Cookie-Flag enthält, die eine `http`-Seite nicht hat. Nehmen Sie `Cookie` nicht hinzu: Anonyme
Anfragen haben keins mehr, und alles andere wird durchgereicht.

## vcl_backend_response

1. `x-url` und `x-host` werden in jedes Objekt geschrieben, für Bans per URL.
2. Ein optionaler Block kopiert `Surrogate-Key` (oder `Cache-Tag`) nach `xkey`, wenn `TagHeader` einen anderen Header
   nennt.
3. Ein `5xx` wird nie gespeichert; bei einem Abruf im Hintergrund bleibt das alte Objekt (`return (abandon)`).
4. Statische Dateien verlieren jedes `Set-Cookie` und bekommen einen Tag, wenn das Backend keine Lebensdauer sandte.
5. Eine Antwort mit `Set-Cookie`, mit `private`, `no-store` oder `no-cache` in `Cache-Control` oder mit `Vary: *` wird
   für 120 Sekunden als nicht cachebar markiert ("hit-for-miss": Die nächsten Anfragen gehen direkt ans Backend, ohne
   aufeinander zu warten).
6. Eine Antwort ohne Lebensdauer ist ebenfalls nicht cachebar. Der Kernel sendet standardmäßig `no-cache`; Antworten
   seines HTTP-Caches an anonyme Besucher tragen `public, max-age=300` (und `s-maxage`, wenn eine Seite früher abläuft,
   [Zeitabhängige Inhalte cachen](../zeitabhaengige-inhalte-cachen.md)).
7. Optional (auskommentiert): Mit Leerungen können getaggte Seiten eine Stunde lang aufbewahrt werden
   (`beresp.ttl = 1h`). Der Browser bekommt weiterhin das `max-age` des Backends.
8. `beresp.grace = 24h` und `beresp.keep = 1h`: Abgelaufene Objekte bleiben, um einen Ausfall des Backends zu
   überbrücken und für bedingte Anfragen.
9. Textantworten werden komprimiert gespeichert (`do_gzip`).

## vcl_deliver

Ein Client in `debuggers` bekommt `X-Cache` (`HIT`, `MISS`, `PASS`) und `X-Cache-Hits`. Alle anderen bekommen kein
`xkey`, `Surrogate-Key`, `Cache-Tag`, `X-Exp-Cache`, `Via` oder `X-Varnish`. Die Ban-Hilfsheader `x-url` und `x-host`
werden für alle entfernt.

## vcl_purge und vcl_synth

`vcl_purge` startet eine URL-Leerung einmal mit `X-Forwarded-Proto: http` neu (siehe oben). `vcl_synth` beantwortet
jede synthetische Antwort als `text/plain` mit dem Grund als Inhalt, sodass `curl` `Purged 3 objects` oder `Forbidden`
zeigt.

## ESI

Exponential gibt keine `<esi:include>`-Tags aus, deshalb schaltet die Referenz-VCL ESI nicht ein. Die Teile einer Seite,
die sich pro Besucher unterscheiden (das Formular-Token), setzt der HTTP-Cache des Kernels wieder ein, der angemeldete
Besucher selbst bedient.

## Änderungen testen

Bei jeder Änderung: `varnishd -C -f /etc/varnish/default.vcl > /dev/null`, dann die mitgelieferten Tests:

```bash
sed '/\.probe = {/,/^    }/d' share/varnish/default.vcl > var/tmp/test.vcl
varnishtest -Dvcl=$PWD/var/tmp/test.vcl share/varnish/tests/*.vtc
```

Die Probe wird für den Test entfernt, weil das Test-Backend keine Health-Checks beantwortet. `purge-token.vtc` braucht
außerdem `/etc/varnish/purge.token` mit dem Inhalt `s3cret`; führen Sie ihn in einem Container aus
([Testen, varnishtest](testen-mit-curl-varnishlog-varnishstat.md#varnishtest)). Ergänzen Sie für jede Regel, die Sie
hinzufügen, einen Fall in den `.vtc`-Dateien.

## Verwandte Seiten

- [Leeren: Tags, URLs und Bans](leeren-tags-urls-und-bans.md)
- [Angemeldete Benutzer und der rollenbewusste Cache](angemeldete-benutzer-und-rollenbewusster-cache.md)
- [Sicherheit](sicherheit.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
