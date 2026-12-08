---
title: Der Service Worker und React-Seiten
audience: admin, editor, user
category: support
order: 93
summary: Warum eine React-Seite ein- oder zweimal alt aussehen kann - der Service Worker des Media-Designs, den PHP-Seiten für anonyme Besucher registrieren, kann Navigationen zu React-Seiten desselben Origins beantworten - wie Sie das erkennen und ausschließen.
keywords: Service Worker, sw.js, index.js, exp-service-worker.js, veraltete Seite, alte Seite, Browser, Entwicklerwerkzeuge, Anwendung, Für Netzwerk umgehen, X-Exp-Render fehlt, offline, Cache
type: help
---
# Der Service Worker und React-Seiten

Das PHP-Media-Design registriert für anonyme Besucher einen **Service Worker** (`exp-service-worker.js` registriert
`/index.js`, auf älteren Installationen `/sw.js`). React-Seiten registrieren ihn nicht. Ein Service Worker gehört
aber zur Adresse der Website, nicht zu einer Seite: Wer einmal eine PHP-Seite derselben Site gesehen hat (ein
Anmeldeformular, eine Seite, die React ablehnt), hat ihn vielleicht installiert, und er kann dann auch React-Seiten
beantworten.

## Symptome

- Eine Seite sieht nach einer Auslieferung oder Veröffentlichung ein- oder zweimal alt aus.
- Im Netzwerkbereich des Browsers hat die Antwort der Seite keinen Header `X-Exp-Render` (sie kam vom Worker).
- `curl` zeigt die neue Seite, der Browser die alte.

## Ausschließen

1. Öffnen Sie die Entwicklerwerkzeuge, **Anwendung**, **Service Worker**.
2. Ist ein Worker für die Site aktiv? Aktivieren Sie **Für Netzwerk umgehen** und laden Sie neu, oder klicken Sie
   **Registrierung aufheben**.
3. Oder öffnen Sie die Seite in einem privaten Fenster.

`curl` nutzt nie einen Worker, und der Screenshot-Vergleich von `exp:react:parity --screens` blockiert Service
Worker; beide zeigen also immer, was der Server sendet.

## Für Administratoren

Der Worker tritt für Besucher mit Session-Cookie beiseite; angemeldete Redakteure sind nicht betroffen. Der Worker
eines Besuchers aktualisiert sich bei einem späteren Besuch selbst; auf dem Server ist dafür nichts zu leeren.

## Verwandte Seiten

- [Eine Seite ist nach dem Veröffentlichen veraltet](veraltete-seite-nach-dem-veroeffentlichen.md)
- [Caching im Überblick](caching-im-ueberblick.md)
