---
title: Von Hand leeren
audience: admin, hosting
category: hosting
order: 74
summary: Die Caches des SSR-Dienstes auf dem Server leeren - alles oder nach Cache-Tag - was ein Leeren tut (Seiten markieren, neu rendern, bis dahin die alte Kopie ausliefern), und wann Sie es brauchen.
keywords: leeren, Purge, /_ssr/purge, curl, Cache-Tags, ez-all, alles, markieren, neu rendern, Warm-up, Schalteränderung, Menüänderung, nach der Auslieferung
type: help
---
# Von Hand leeren

Auf dem Server, auf dem der Dienst läuft:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'                    # alles
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'     # Seiten und Antworten mit dem Tag c312
```

Die Antwort sagt, wie viele Seiten und Antworten geleert wurden. `{}`, eine leere Liste oder das Tag `ez-all` leeren
alles.

## Was ein Leeren tut

- Die API-Antworten mit diesen Tags werden **verworfen**.
- Die Seiten mit diesen Tags werden als veraltet **markiert**. Das Warm-up rendert sie neu, jeweils zwei
  gleichzeitig. Bis die neue Kopie einer Seite da ist, wird die alte ausgeliefert; ein Leeren macht die Website also
  nie langsam.
- Der Suchcache wird geleert.

## Wann Sie von Hand leeren

- Nachdem Sie eine Klasse aus `enabledTypes` entfernt oder eine Adresse in `holdAliases` eingetragen haben, damit die
  Seiten sofort an PHP gehen.
- Nachdem `exp:react:config` die Menüs geändert hat.
- Nach einer Stylesheet-Änderung, die die Links im Head von media geändert hat.
- Wenn eine Seite veraltet bleibt und Sie den Cache ausschließen wollen ([eine veraltete Seite](veraltete-seite-nach-dem-veroeffentlichen.md)).

Die Adresse zum Leeren antwortet nur auf Loopback, wie der ganze Dienst. Mit `EXP_SSR_ALLOW_PUBLIC=1` ist sie auch
unter der privaten Adresse erreichbar, die nach außen geschlossen sein muss.

## Welche Tags hat eine Seite?

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exponential-cache-tags'
```

## Verwandte Seiten

- [Der SSR-Seitencache](der-ssr-seitencache.md)
- [Leeren mit dem Webhook](leeren-mit-dem-webhook.md)
