---
title: Varnish für Exponential testen mit curl, varnishlog und varnishstat
audience: admin, hosting, developer
summary: Von der Shell aus belegen, dass Varnish anonyme Seiten zwischenspeichert, angemeldete Besucher durchreicht, Leerungen empfängt und ausführt und seine Trefferquote hält - curl-Prüfungen, varnishlog-Abfragen für Fehltreffer, Durchreichungen und Leerungen, varnishstat-Zähler, varnishncsa-Zeilen, die Ban-Liste und die mitgelieferten varnishtest-Dateien.
keywords: testen, curl, curl -I, varnishlog, varnishlog -q, varnishlog -g request, varnishstat, MAIN.cache_hit, MAIN.cache_miss, MAIN.cache_hitpass, MAIN.cache_hitmiss, MAIN.n_object, varnishncsa, Varnish:hitmiss, varnishadm, ban.list, backend.list, varnishtest, vtc, X-Cache, Age, X-Exp-Cache, xkey, testing
type: guide
---
# Testen mit curl, varnishlog und varnishstat

[Varnish-Anleitung](README.md) · Zurück: [TLS-Terminierung](tls-terminierung-und-weitergeleitete-header.md) · Weiter: [Fehlersuche](fehlersuche.md)

Führen Sie die curl-Prüfungen von einer Adresse aus, die in der ACL `debuggers` der Referenz-VCL steht, sonst sehen Sie
weder `X-Cache` noch `xkey`.

## Inhalt

1. [curl](#curl)
2. [varnishlog](#varnishlog)
3. [varnishstat](#varnishstat)
4. [varnishncsa](#varnishncsa)
5. [varnishadm](#varnishadm)
6. [varnishtest](#varnishtest)

## curl

```bash
H='Host: www.example.com'; V=http://127.0.0.1

# 1. anonymous: MISS, then HIT with a growing Age
curl -sI -H "$H" $V/news | grep -i -E '^(x-cache|age|cache-control|xkey|x-exp-cache):'
curl -sI -H "$H" $V/news | grep -i -E '^(x-cache|age):'

# 2. an analytics cookie changes nothing
curl -sI -H "$H" -H 'Cookie: _ga=GA1.1.1' $V/news | grep -i '^x-cache:'      # HIT

# 3. signed in: never a HIT, always private
curl -sI -H "$H" -H 'Cookie: is_logged_in=true' $V/news | grep -i -E '^(x-cache|cache-control):'

# 4. tag purge, then MISS
curl -s -X PURGE -H "X-Purge-Token: $(cat /etc/exponential/varnish-purge.token)" -H 'xkey-purge: l62' $V:6081/
curl -sI -H "$H" $V/news | grep -i '^x-cache:'                                 # MISS

# 5. a purge from elsewhere is refused
curl -s -X PURGE -H 'xkey-purge: ez-all' http://<public address>/               # Forbidden

# 6. a visitor never sees the tags
curl -sI https://www.example.com/news | grep -i -c '^xkey:'                     # 0 from outside
```

| Prüfung | Erwartet |
|---|---|
| 1 | `X-Cache: MISS`, dann `HIT`; `Cache-Control: public, max-age=300`; `xkey: ez-all ...` |
| 2 | `HIT` |
| 3 | `PASS` oder `MISS`, `Cache-Control: private, no-store` |
| 4 | `Purged <n> objects`, dann `MISS` |
| 5 | `Forbidden` (403) |
| 6 | `0` |

## varnishlog

```bash
# every purge and ban, with its answer
varnishlog -g request -q 'ReqMethod ~ "PURGE|BAN"' -i ReqMethod,ReqURL,ReqHeader,RespStatus,RespReason

# why a page is not cached: the backend's caching headers
varnishlog -g request -q 'ReqURL eq "/news"' -i ReqURL,VCL_call,VCL_return,BerespHeader,TTL

# every pass caused by a cookie
varnishlog -g request -q 'VCL_return eq "pass" and ReqHeader:Cookie' -i ReqURL,ReqHeader

# slow backend fetches
varnishlog -g request -q 'Timestamp:Beresp[3] > 1.0' -i ReqURL,Timestamp
```

`TTL RFC 300 ...` zeigt die Lebensdauer, die Varnish aus `Cache-Control` übernommen hat; `TTL VCL ... uncacheable` das
Hit-for-Miss einer Antwort, die nicht gespeichert werden darf.

## varnishstat

```bash
varnishstat -1 -f MAIN.cache_hit -f MAIN.cache_miss -f MAIN.cache_hitpass -f MAIN.cache_hitmiss \
  -f MAIN.n_object -f MAIN.backend_fail -f MAIN.n_expired -f MAIN.n_lru_nuked
```

- Trefferquote: `cache_hit / (cache_hit + cache_miss)`. Durchgereichte Anfragen (angemeldet, POST) werden anderswo
  gezählt und senken sie nicht.
- `n_lru_nuked` wächst: Der Speicher (`-s malloc,...`) ist zu klein.
- `backend_fail` wächst: Das Backend weist Verbindungen ab oder läuft in Zeitüberschreitungen.

## varnishncsa

Ein Zugriffsprotokoll mit dem Cache-Ergebnis je Zeile:

```bash
varnishncsa -F '%h %m %U%q %s %{Varnish:hitmiss}x %{Varnish:handling}x %D'
```

## varnishadm

```bash
varnishadm backend.list         # Healthy or Sick, and the probe history
varnishadm ban.list             # bans waiting; should stay short
varnishadm vcl.list             # the loaded VCLs, the active one
```

## varnishtest

Das Repository liefert zwei Testdateien für die Referenz-VCL mit:

```bash
sed '/\.probe = {/,/^    }/d' share/varnish/default.vcl > var/tmp/test.vcl
varnishtest -Dvcl=$PWD/var/tmp/test.vcl share/varnish/tests/anonymous-signed-in-and-purges.vtc
```

`purge-token.vtc` braucht zusätzlich `/etc/varnish/purge.token` mit dem Inhalt `s3cret`; führen Sie ihn in einem
Container aus statt auf einem Server, auf dem die echte Token-Datei liegt:

```bash
printf 's3cret\n' > var/tmp/purge.token
podman run --rm -v $PWD/share/varnish:/v:ro -v $PWD/var/tmp:/t:ro \
  -v $PWD/var/tmp/purge.token:/etc/varnish/purge.token:ro docker.io/library/varnish:7.7 \
  varnishtest -Dvcl=/t/test.vcl /v/tests/anonymous-signed-in-and-purges.vtc /v/tests/purge-token.vtc
```

Beide bestehen auf Varnish 7.7.3.

## Verwandte Seiten

- [Fehlersuche](fehlersuche.md)
- [Die VCL erklärt](die-vcl-erklaert.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
