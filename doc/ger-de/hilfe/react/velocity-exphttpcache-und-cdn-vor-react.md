---
title: Velocity, exphttpcache und ein CDN vor React
audience: admin, hosting
category: hosting
order: 75
summary: Wie die React-Seiten mit Caches davor zusammenarbeiten - das Cache-Control jeder Antwort, die Cache-Tags für das Leeren nach Tag in einem CDN oder Reverse Proxy, die Antwortcaches des Kernels, die weiterhin die PHP-Seiten bedienen, und was nie gecacht werden darf.
keywords: CDN, Cloudflare, Reverse Proxy, Varnish, Velocity-Antwortcache, exphttpcache, Cache-Control, public, max-age=60, private, no-store, X-Exponential-Cache-Tags, Leeren nach Tag, unveränderliche Assets, _ssr/assets
type: help
---
# Velocity, exphttpcache und ein CDN vor React

## Was jede Antwort erlaubt

| Antwort | `Cache-Control` |
|---|---|
| React-Seite, anonymer Besucher | `public, max-age=60` |
| React-Seite, Besucher mit Session-Cookie | `private, no-store` |
| Seite für eine Session (Warenkorb, Anmeldung) | `private, no-store` |
| Weiterleitung einer Autorenseite (302) | `public, max-age=300` |
| Fehlerseite (404) | `no-cache, must-revalidate` |
| Browser-Bundle unterhalb von `<Präfix>/_ssr/assets/` | `public, max-age=31536000, immutable` (Dateinamen tragen einen Hash) |
| Abgelehnte Seiten, Zustand, Leeren | `no-store` |

Ein CDN oder Reverse Proxy, der diesen Headern folgt, cacht React-Seiten eine Minute lang und bewahrt nie eine
persönliche Seite auf.

## Leeren nach Tag

Jede React-Seite trägt `X-Exponential-Cache-Tags`, dieselben Tags, die der Kernel leert. Ein CDN, das das Leeren nach
Tag beherrscht, kann darauf aufbauen; versorgen Sie es mit denselben Ereignissen, die der Webhook sendet
([Leeren mit dem Webhook](leeren-mit-dem-webhook.md)).

## Die Caches des Kernels

Die PHP-Seiten der Website, einschließlich jeder Fallback-Seite, behalten ihre gewohnten Caches: den View-Cache, den
Antwortcache von Velocity und exphttpcache, vom Kernel geleert wie auf jeder Site. React-Seiten liegen dort nicht.

Leeren Sie nach einer Auslieferung den Antwortcache von Velocity und den View-Cache **nach** dem Neuladen von PHP-FPM,
wie bei jeder PHP-Änderung, damit keine Seite des alten Codes aufbewahrt wird.

## Das Session-Cookie

Achten Sie darauf, dass das CDN die Cookies `eZSESSID...` und `is_logged_in` durchlässt und einer Anfrage, die sie
trägt, keine gecachte Seite ausliefert, oder lassen Sie es `private, no-store` folgen.

## Verwandte Seiten

- [Caching im Überblick](caching-im-ueberblick.md)
- [Der Request Shield und React](der-request-shield-und-react.md): ein CDN davor und der Shield
