---
title: LiteSpeed Cache mit curl testen
audience: admin, hosting, developer
summary: LSCache vor Exponential von der Shell aus nachweisen - erst Fehltreffer, dann Treffer (X-LiteSpeed-Cache, ein gleichbleibendes Rendering; OpenLiteSpeed sendet keinen Age-Header), angemeldete Anfragen nie mit der anonymen Kopie bedient, private Kopien getrennt, Tags bei einem Fehltreffer sichtbar, bevor die Header entfernt werden, Leeren von Hand und durch Veröffentlichen, ein PURGE von außen abgewiesen, die Prüfung auf fremde Seiten und die Trefferquote.
keywords: testen, curl, X-LiteSpeed-Cache, hit, miss, Age-Header, Rendering, angemeldet, privat, _lscache_vary, is_logged_in, Tags, von Hand leeren, veröffentlichen, PURGE 405, lspurge 403, Prüfung auf fremde Seiten, Trefferquote, Lasttest, testing
type: guide
---
# Testen

[LiteSpeed-Anleitung](README.md) · Zurück: [Notfälle](notfaelle.md)

Ersetzen Sie `www.example.com` durch Ihre Website.

## Erst Fehltreffer, dann Treffer

```bash
curl -s -D - -o /dev/null https://www.example.com/ | grep -i x-litespeed-cache    # x-litespeed-cache: miss
curl -s -D - -o /dev/null https://www.example.com/ | grep -i x-litespeed-cache    # x-litespeed-cache: hit
```

OpenLiteSpeed 1.9.6 sendet bei einem Treffer **keinen Header `Age`** (getestet), ein steigendes `Age` taugt dort also
nicht als Nachweis. Vergleichen Sie stattdessen die Antworten: Ein Treffer ist Byte für Byte dasselbe Rendering
(`curl -s URL | sha1sum` zweimal).

## Angemeldet und privat

```bash
# ein angemeldeter Besucher (Cookies aus dem Browser kopieren): nie ein "hit" auf die anonyme Kopie
curl -s -D - -o /dev/null -H 'Cookie: is_logged_in=true; eZSESSID...=<id>; _lscache_vary=signed-in' https://www.example.com/
```

Die erste Antwort ist ein Fehltreffer (die private Kopie entsteht), die nächste innerhalb von zwei Minuten ein
`hit,private`. Die Cookies einer anderen Sitzung erhalten sie nie, eine Anfrage ohne Cookies auch nicht.

## Tags

Die Tags sind nur bei einem Fehltreffer sichtbar, und nur solange das `extraHeaders`-`unset` noch nicht gesetzt ist:
`curl -sI https://www.example.com/ | grep -i x-litespeed-tag`. Danach darf außer `X-LiteSpeed-Cache` nichts
`X-LiteSpeed-*` erscheinen. Die Tags einer Seite sehen Sie dann mit
`./console ext:exp_proxy_purge:purge --node=<id> --dry-run`.

## Leeren

1. Eine Seite abfragen, bis sie ein `hit` ist.
2. `./console ext:exp_proxy_purge:purge --tag=l<Knoten-ID> --driver=litespeed` (gibt `OK ... -> 200` aus).
3. Erneut abfragen: `miss`.
4. Die Seite im Admin veröffentlichen, erneut abfragen: `miss` und der neue Text.

## Leeren von außen schlägt fehl

```bash
curl -s -o /dev/null -w '%{http_code}\n' -X PURGE https://www.example.com/            # 405 von jeder nicht vertrauten Adresse
curl -s -o /dev/null -w '%{http_code}\n' -X POST -H 'X-Exp-Purge-Token: falsch' \
     --data '{"purge":["*"]}' https://www.example.com/exp_proxy_purge/lspurge          # 403
```

## Prüfung auf fremde Seiten und Trefferquote

`./console ext:exp_proxy_purge:litespeed --check --dry-run` muss `PASS` ausgeben. Für die Trefferquote spielen Sie Ihr
Zugriffslog gegen die Website ab (oder nutzen ein Lastwerkzeug), mit und ohne LSCache, und vergleichen den Anteil der
Antworten `x-litespeed-cache: hit` und die PHP-Last mit Ihren Zahlen für Varnish oder den Kernel-Cache.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
