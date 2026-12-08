---
title: Leeren mit dem Webhook
audience: admin, hosting
category: hosting
order: 73
summary: Den Webhook des Kernels registrieren, damit jede Veröffentlichung die React-Site innerhalb einer Minute leert - exp:graphql:webhooks --add, das Geheimnis in EXP_SSR_WEBHOOK_SECRET, der Test, der Cronjob-Teil graphqlwebhooks, die Ereignisse, das Geheimnis wechseln.
keywords: Webhook, leeren, Purge, exp:graphql:webhooks, --add, --test, --rotate, --grace, EXP_SSR_WEBHOOK_SECRET, /_ssr/webhook, graphqlwebhooks, runcronjobs, publish, update, trash, delete, move, hide, reveal, clear, layout.publish, Signatur
type: help
---
# Leeren mit dem Webhook

Mit dem Webhook erreicht jede Veröffentlichung die Besucher innerhalb etwa einer Minute.

## Registrieren

Auf der Installation, als ihr Systembenutzer (ohne `--apply` ein Probelauf):

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
# PASS ... the signing secret, shown this once: <64 hexadecimal digits>
```

1. Tragen Sie das Geheimnis in die Umgebung des Dienstes als `EXP_SSR_WEBHOOK_SECRET` ein (für systemd in
   `/etc/exp-react-ssr/<Benutzer>.env`) und starten Sie den Dienst neu. `GET /_ssr/health` zeigt nun
   `"webhook":true`.
2. Testen Sie: `./console exp:graphql:webhooks --test=react_ssr --apply` muss `204` antworten. Der Dienst
   protokolliert `{"event":"webhook","status":204,"kind":"ping"}`.
3. Sorgen Sie dafür, dass Zustellungen jede Minute hinausgehen: Sie werden vom Cronjob-Teil `graphqlwebhooks`
   gesendet. Führen Sie ihn eigenständig aus:

   ```bash
   php runcronjobs.php -q graphqlwebhooks
   ```

Beschränken Sie diesen Endpunkt nicht auf einen Siteaccess, eine Klasse oder einen Teilbaum: Ereignisse ohne
Inhaltsobjekt (`clear`, `layout.publish`) würden ihn sonst nie erreichen.

## Was der Dienst mit einer Zustellung tut

Er prüft die Signatur über den Inhalt und die Zeit (sonst 401), ignoriert eine Zustellung, die er schon bearbeitet hat,
verwirft die API-Antworten mit den veralteten Tags und markiert dann die Seiten mit ihnen für das Warm-up. Scheitert
ein Leeren (Valkey nicht erreichbar), antwortet er mit 500, und der Kernel sendet die Zustellung erneut.

## Das Geheimnis wechseln

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

Tragen Sie das neue Geheimnis innerhalb dieses Tages in die Umgebung des Dienstes ein; bis dahin werden beide
Signaturen angenommen.

## Mehrere Webknoten

Der Dienst jedes Knotens hat seinen eigenen Seitencache: Registrieren Sie einen Endpunkt pro Knoten, siehe
[Mehrere Webknoten](mehrere-webknoten.md).

## Verwandte Seiten

- [Wann Ihre Änderungen erscheinen](wann-ihre-aenderungen-erscheinen.md)
- [Von Hand leeren](von-hand-leeren.md)
