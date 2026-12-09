---
title: Eine Seite ist nach dem Veröffentlichen veraltet
audience: admin, editor, hosting
category: support
order: 92
summary: Eine veröffentlichte Änderung erscheint nicht auf einer React-Seite - prüfen Sie Cache-Zustand, Webhook, Cronjob-Teil, fehlschlagende Rendervorgänge, Browser und Service Worker, in dieser Reihenfolge, mit den Befehlen für jeden Schritt.
keywords: veraltet, alte Seite, nicht aktualisiert, veröffentlichen, Cache, X-Exp-SSR-Cache, HIT, STALE, Webhook, graphqlwebhooks, render-failed, Browser-Cache, Service Worker, leeren
type: help
---
# Eine Seite ist nach dem Veröffentlichen veraltet

**Symptom:** Ein Redakteur hat vor Minuten eine Änderung veröffentlicht, und die React-Seite zeigt noch den alten
Inhalt.

## 1. Was hat der Server gesendet?

```bash
curl -sI https://www.example.com/react/<Adresse> | grep -i '^x-exp'
```

- `php-fallback`: keine Frage des React-Caches; es gelten die eigenen Caches von PHP.
- `X-Exp-SSR-Cache: HIT` mit altem Inhalt: Das Leeren ist nicht angekommen. Weiter mit 2.
- Minutenlang `STALE`: Rendervorgänge scheitern. Weiter mit 3.
- Der Server sendet die neue Seite, aber der Browser zeigt die alte: weiter mit 4.

## 2. Ist das Leeren angekommen?

- Zeigt `curl -s http://127.0.0.1:7390/_ssr/health` `"webhook":true`? Wenn nicht, richten Sie den Webhook ein
  ([Leeren mit dem Webhook](leeren-mit-dem-webhook.md)).
- Antwortet `./console exp:graphql:webhooks --test=react_ssr --apply` mit `204`?
- Läuft der Cronjob-Teil jede Minute? `php runcronjobs.php -q graphqlwebhooks`.
- Hat das Protokoll des Dienstes nach der Veröffentlichung Zeilen `{"event":"webhook", ...}`?

## 3. Scheitern Rendervorgänge?

Suchen Sie im Protokoll des Dienstes nach Zeilen mit `"status":503` oder `"error"`. Übliche Ursachen: Die API ist
langsam oder für den Siteaccess aus, der Shield lehnt die Anfragen des Dienstes ab (`self.key` nicht lesbar),
Valkey-Fehler (`storeErrors` in der Zustandsprüfung).

## 4. Der Browser

Laden Sie mit Strg+Umschalt+R neu oder öffnen Sie ein privates Fenster. Zeigt der Netzwerkbereich für die Seite kein
`X-Exp-Render`, hat ein Service Worker geantwortet: siehe [Der Service Worker](der-service-worker.md).

## Schnelle Abhilfe

Leeren Sie das Tag der Seite oder alles: [Von Hand leeren](von-hand-leeren.md). Die alte Kopie wird ausgeliefert, bis
die neue gerendert ist, meist innerhalb von Sekunden.
