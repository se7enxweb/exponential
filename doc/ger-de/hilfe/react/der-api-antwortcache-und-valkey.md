---
title: Der API-Antwortcache und Valkey
audience: admin, hosting
category: hosting
order: 72
summary: Der SSR-Dienst bewahrt GraphQL-Antworten mit ihren Cache-Tags auf - im Prozess oder gemeinsam in Valkey oder Redis über Dienste und Knoten hinweg - was gecacht wird, die Einstellungen, die Schlüssel, und warum ein Valkey-Ausfall nie eine Seite scheitern lässt.
keywords: API-Antwortcache, GraphQL, Valkey, Redis, EXP_SSR_API_CACHE, EXP_SSR_VALKEY_URL, EXP_SSR_VALKEY_PREFIX, EXP_SSR_API_CACHE_TTL, rediss, Unix-Socket, Cache-Tags, hits, misses, bypassed, gemeinsamer Cache
type: help
---
# Der API-Antwortcache und Valkey

Eine Seite braucht zwei bis vier API-Abfragen. Die meisten davon (Menüs, Site-Informationen, Fußzeilen-Links, das
gemeinsame Kopf- und Fußzeilen-Layout) sind für jede Seite gleich. Der Dienst bewahrt jede Antwort auf; eine neue
Seite braucht von der API meist nur ihren eigenen Knoten und ihr Layout.

## Was gecacht wird

Nur anonyme, erfolgreiche, lesende Antworten. Eine Mutation, eine Antwort mit Fehlern, eine Anfrage mit
Session-Cookie oder `Authorization`-Header (einem öffentlichen Leseschlüssel) geht immer an die API.

## Im Prozess oder in Valkey

| Einstellung | Wo Antworten aufbewahrt werden |
|---|---|
| kein `EXP_SSR_VALKEY_URL` | im Prozess des Dienstes (beim Neustart verloren) |
| `EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/2` | in Valkey oder Redis, gemeinsam für jeden Dienst mit derselben Adresse und demselben Präfix |

Angenommene Adressen: `redis://[user:password@]host[:port][/db]`, `rediss://` mit TLS (`valkey://` und `valkeys://`
ebenso), `unix:///pfad/zum/socket?db=N`. Geben Sie jeder Site ihr eigenes `EXP_SSR_VALKEY_PREFIX` (Standard
`expssr:<Siteaccess>:`).

Mit Valkey ist eine Antwort, die ein Knoten geholt hat, auf den anderen ein Treffer, und ein Leeren auf einem Knoten
verwirft sie überall.

## Wie lange

`EXP_SSR_API_CACHE_TTL`: 3600 Sekunden, wenn der Webhook eingerichtet ist (das Leeren hält den Cache aktuell), sonst
60.

## Wenn Valkey ausfällt

Der Cache antwortet innerhalb einer halben Sekunde „nicht gecacht“, und die Seite wird aus der API gerendert. Ein
Valkey-Ausfall lässt nie eine Seite scheitern.

## Beobachten

`GET /_ssr/health` zeigt `apiCache` mit `hits`, `misses`, `bypassed`, `stored` und `storeErrors`.

## Verwandte Seiten

- [Leeren mit dem Webhook](leeren-mit-dem-webhook.md)
- [Der öffentliche Leseschlüssel](der-oeffentliche-leseschluessel.md)
