---
title: Der SSR-Seitencache
audience: admin, hosting
category: hosting
order: 71
summary: Wie der SSR-Dienst gerenderte Seiten aufbewahrt - 60 Sekunden frisch, danach in jedem Alter veraltet ausgeliefert, während ein Rendervorgang sie erneuert, über Neustarts hinweg auf der Platte, vom Warm-up ab der Startseite vorgewärmt, höchstens 2000 Seiten - und der Header X-Exp-SSR-Cache.
keywords: Seitencache, X-Exp-SSR-Cache, HIT, STALE, MISS, BYPASS, stale-while-revalidate, EXP_SSR_CACHE_TTL, EXP_SSR_CACHE_DIR, var/react-ssr-cache, Warm-up, EXP_SSR_REWARM_SECONDS, EXP_SSR_FRONT_SECONDS, 2000 Einträge, Neustart
type: help
---
# Der SSR-Seitencache

## Frisch, veraltet, fehlend

| Zustand | `X-Exp-SSR-Cache` | Was der Besucher erhält |
|---|---|---|
| Eine Kopie jünger als 60 s (`EXP_SSR_CACHE_TTL`) | `HIT` | die Kopie |
| Eine ältere Kopie, jedes Alters | `STALE` | sofort die Kopie; ein Rendervorgang erneuert sie im Hintergrund |
| Keine Kopie | `MISS` | der Besucher wartet auf das Rendern, höchstens 3,5 s, sonst antwortet PHP |
| Eine Seite für eine Session | `BYPASS` | nur für diese Anfrage gerendert |

Fragen mehrere Besucher nach derselben fehlenden Seite, teilen sie sich einen Rendervorgang.

## Über Neustarts hinweg

Jeder gelungene Rendervorgang wird als Datei in `EXP_SSR_CACHE_DIR` geschrieben (Standard `var/react-ssr-cache` der
Installation) und beim Start des Dienstes zurückgelesen. Ein neu gestarteter Dienst antwortet sofort aus seinen
letzten Kopien.

## Warm-up

- Beim Start: die Startseite, dann jede Adresse, auf die sie verlinkt (Menüs, Listen, Fußzeile), jeweils zwei
  gleichzeitig.
- Alle `EXP_SSR_REWARM_SECONDS` (1800): die bekannten Seiten erneut.
- Alle `EXP_SSR_FRONT_SECONDS` (60): die Startseite.
- Nach einem Leeren: die markierten Seiten.

Modul- und Systemadressen (`content/`, `user/`, `shop/`, `tags/` und ähnliche) werden nicht abgerufen.

## Grenzen

Höchstens 2000 Seiten werden aufbewahrt; die älteste geht zuerst. Suchen haben einen eigenen kleinen Cache (200
Suchen, nur im Speicher). Auch Entscheidungen, eine Seite PHP zu überlassen, werden gecacht; die API wird also nicht
bei jedem Besuch erneut gefragt.

## Verwandte Seiten

- [Caching im Überblick](caching-im-ueberblick.md)
- [Von Hand leeren](von-hand-leeren.md)
