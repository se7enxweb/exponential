---
title: Caching auf einer React-Site im Überblick
audience: admin, hosting, website-creator
category: hosting
order: 70
summary: Die Caches zwischen einer Veröffentlichung und einem Besucher auf einer React-Site - der SSR-Seitencache, der API-Antwortcache (wahlweise in Valkey), Browser und CDN, der Service Worker und die eigenen Caches des Kernels für PHP-Seiten - und wie eine Veröffentlichung sie leert.
keywords: Caching, Cache-Ebenen, Seitencache, API-Antwortcache, Valkey, Redis, CDN, Browser-Cache, Service Worker, Cache-Control, leeren, Purge, Webhook, Cache-Tags, X-Exponential-Cache-Tags, exphttpcache, Velocity-Antwortcache
type: help
---
# Caching auf einer React-Site im Überblick

| Ebene | Enthält | Frisch für | Geleert durch |
|---|---|---|---|
| SSR-Seitencache | jede gerenderte Seite, mit ihren Cache-Tags | 60 s, danach ausgeliefert, während ein Rendervorgang sie erneuert | den Webhook, nach Tag; `POST /_ssr/purge` |
| API-Antwortcache | jede GraphQL-Antwort, mit ihren Tags | 3600 s mit Webhook, sonst 60 s | dieselben Leervorgänge |
| Browser und CDN | anonyme React-Seiten | `public, max-age=60` | Ablauf; ein CDN kann nach `X-Exponential-Cache-Tags` leeren |
| Service Worker von media | Seiten, die er gesehen hat, im Browser eines Besuchers | seine eigenen Regeln | die nächste Auslieferung des Workers |
| Kernel-Caches (View-Cache, Antwortcache von Velocity, exphttpcache) | die PHP-Seiten | ihre eigenen Einstellungen | die eigenen Leervorgänge des Kernels |

## Wie eine Veröffentlichung die Besucher erreicht

1. Sie veröffentlichen in der Administration.
2. Der Webhook des Kernels teilt dem SSR-Dienst mit, welche Cache-Tags veraltet sind (gesendet vom Cronjob-Teil
   `graphqlwebhooks`, jede Minute).
3. Der Dienst verwirft die API-Antworten mit diesen Tags und **markiert** die Seiten mit diesen Tags als veraltet.
4. Das Warm-up rendert die markierten Seiten neu, jeweils zwei gleichzeitig. Bis dahin wird die vorherige Kopie
   ausgeliefert.

Ohne Webhook veralten die Kopien von selbst: die Seite nach 60 Sekunden, die API-Antworten nach 60 Sekunden.

## Was nie gecacht wird

- Eine Seite, die für eine Session gezeichnet wird (ein Warenkorb mit Artikeln, ein Anmeldeformular): `private, no-store`.
- Seiten für angemeldete Besucher: aus dem Cache ausgeliefert, aber `private, no-store` gesendet; kein gemeinsamer
  Cache bewahrt sie auf.
- Seiten, die an PHP gehen, die Zustandsprüfung und Antworten auf Leervorgänge: `no-store`.
- Fehlerseiten: `no-cache, must-revalidate`.

## Die Seiten dieses Abschnitts

- [Der SSR-Seitencache](der-ssr-seitencache.md)
- [Der API-Antwortcache und Valkey](der-api-antwortcache-und-valkey.md)
- [Leeren mit dem Webhook](leeren-mit-dem-webhook.md)
- [Von Hand leeren](von-hand-leeren.md)
- [Velocity, exphttpcache und ein CDN](velocity-exphttpcache-und-cdn-vor-react.md)
- [Der Service Worker](der-service-worker.md)
