---
title: Wann Ihre Änderungen auf einer React-Site erscheinen
audience: editor, admin
category: publishing
order: 32
summary: Wie lange eine veröffentlichte Änderung bis zu den Besuchern einer React-Site braucht - etwa eine Minute mit dem Veröffentlichungs-Webhook, einige Minuten ohne - warum bis dahin die alte Seite gezeigt wird, und was zu tun ist, wenn eine Seite alt bleibt.
keywords: veröffentlichen, Verzögerung, wie lange, Cache, veraltet, alte Seite, Webhook, leeren, Purge, Warm-up, Seitencache, X-Exp-SSR-Cache, STALE, HIT, neu laden, Service Worker
type: help
---
# Wann Ihre Änderungen auf einer React-Site erscheinen

React-Seiten liegen in einem Seitencache bereit; Besucher warten nie. Nach dem Veröffentlichen erfährt der Cache, was
sich geändert hat, und die Seiten, die es zeigten, werden neu gerendert.

## Wie lange es dauert

| Die Website hat | Ihre Änderung ist sichtbar |
|---|---|
| Den Veröffentlichungs-Webhook (empfohlen) | nach etwa einer Minute: Ein Cronjob sendet den Webhook jede Minute, dann wird die Seite neu gerendert |
| Keinen Webhook | wenn die gecachten Kopien veralten: bis etwa eine Minute für die Seite selbst, plus die Zeit bis zum neuen Rendern |

Bis die neue Seite gerendert ist, erhalten Besucher die **vorherige** Seite. Sie bekommen nie einen Fehler oder eine
leere Seite, während die Website aufholt.

## Prüfen, ob Ihre Änderung da ist

Öffnen Sie die Seite und laden Sie neu. Sieht sie nach einigen Minuten noch alt aus:

1. Laden Sie mit **Strg+Umschalt+R** neu (Cmd+Umschalt+R auf dem Mac): Ihr Browser hat die Seite vielleicht behalten.
2. Öffnen Sie sie in einem privaten Fenster: Vielleicht hat ein Service Worker der Site geantwortet
   ([Der Service Worker](der-service-worker.md)).
3. Nennen Sie dem Administrator die Adresse und die Uhrzeit Ihrer Veröffentlichung. Er sieht unter
   [Eine Seite ist nach dem Veröffentlichen veraltet](veraltete-seite-nach-dem-veroeffentlichen.md) nach.

## Änderungen, die länger dauern

- **Menüs** der React-Site werden aus den Einstellungen der Site gelesen. Ein neuer Menüeintrag erscheint, nachdem der
  Administrator `exp:react:config` erneut ausgeführt hat: siehe [Menüs und Fußzeile](menues-und-fusszeile.md).
- **Layouts** werden wie Inhalte veröffentlicht: Ein veröffentlichtes Layout leert die Seiten, die es verwenden.

## Verwandte Seiten

- [Veröffentlichen, Versionen und Papierkorb](../veroeffentlichen-und-versionen.md)
- [Leeren mit dem Webhook](leeren-mit-dem-webhook.md)
