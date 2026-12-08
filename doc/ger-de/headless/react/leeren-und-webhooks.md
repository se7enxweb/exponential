# Leeren mit den Webhooks des Kernels
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Wie eine Veröffentlichung in der Administration die React-Seiten innerhalb von Sekunden erreicht: der signierte
Webhook des Kernels, der Empfänger des Dienstes, was eine Leerung mit jedem Cache macht und wie Sie von Hand leeren.

## Was eine Leerung tut

Beide Caches werden über die Cache-Tags der API geleert; `ez-all` oder gar kein Tag leert alles.

1. **API-Antworten** mit einem der Tags werden entfernt (Valkey: über die Mengen `t:<tag>`).
2. **Seiten**, die einen der Tags zeigten, werden als veraltet markiert (`at = 0`), nicht gelöscht; der Suchcache
   wird geleert.
3. Das Aufwärmen stellt die markierten Seiten neu dar, zwei gleichzeitig; bis die neue Kopie da ist, wird die alte
   ausgeliefert.

Die Reihenfolge ist wichtig: Eine neu dargestellte Seite darf nicht die alten Antworten finden. Scheitert der
gemeinsame Speicher, werden die Seiten trotzdem markiert, und die Leerung antwortet mit einem Fehler, damit der Kernel
es erneut versucht.

## Den Webhook registrieren

Auf der Installation, als deren Systembenutzer (ohne `--apply` ein Probelauf):

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
# PASS ... the signing secret, shown this once: <64 hexadecimal digits>
```

1. Tragen Sie das Geheimnis als `EXP_SSR_WEBHOOK_SECRET` in die Umgebung des Dienstes ein und starten Sie ihn neu.
2. Prüfen: `./console exp:graphql:webhooks --test=react_ssr --apply` muss `204` antworten; der Dienst protokolliert
   `{"event":"webhook","status":204,"kind":"ping"}`.
3. Zustellungen sendet der Cron-Teil `graphqlwebhooks` (Gruppe `frequent`). Für Leerungen innerhalb einer Minute
   führen Sie ihn jede Minute für sich aus: `php runcronjobs.php -q graphqlwebhooks`.

Filtern Sie diesen Endpunkt nicht nach Siteaccess, Klasse oder Teilbaum: `clear` und `layout.publish` tragen kein
Inhaltsobjekt und kämen nie an.

## Der Empfänger

`POST /_ssr/webhook` (auch `<prefix>/_ssr/webhook`) gibt es nur mit `EXP_SSR_WEBHOOK_SECRET`; ohne ist die Antwort
`404`. `makeWebhookHandler()` in `ssr/src/webhook.ts` verwendet `createWebhookReceiver()` von
`@exponentialcms/client`:

| Prüfung | Antwort |
|---|---|
| Body größer als 1 MiB (`MAX_WEBHOOK_BODY`) | `413` |
| Signatur über den rohen Body oder Zeitstempel falsch | `401` |
| eine bereits verarbeitete Zustellung | `200` (`duplicate`) |
| geleert | `204` |
| die Leerung schlug fehl (Valkey nicht erreichbar) | `500`, und Exponential versucht es erneut |

Die Tags stammen aus den `purgeTags` des Ereignisses (`tagsForEvent()`).

## Das Geheimnis wechseln

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

Während der Übergangszeit werden beide Signaturen gesendet und jede wird angenommen; tragen Sie das neue Geheimnis
innerhalb dieses Tages in die Umgebung des Dienstes ein und starten Sie ihn neu.

## Von Hand leeren

Auf dem Knoten (der Endpunkt lauscht nur auf Loopback):

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'
# {"purged":4,"answers":9}
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'      # alles
```

`/_ssr/purge` wird nur unter genau diesem Pfad bedient, nie unterhalb des Präfixes. Leiten Sie ihn nie vom
öffentlichen Frontend weiter.

## Wann Sie von Hand leeren

- nachdem Sie eine Klasse in `enabledTypes` abgeschaltet oder eine Adresse zu `holdAliases` hinzugefügt haben, damit
  gespeicherte React-Kopien sofort neu entstehen;
- nach dem Ausliefern eines neuen Builds (der Seitencache auf der Platte enthält noch das alte Markup);
- nach einer Änderung der Stylesheets von media (der Kopfbereich wird innerhalb von fünf Minuten neu gelesen; eine
  Leerung stellt die Seiten neu dar).

## Siehe auch

- [Der Seitencache](seitencache.md)
- [Der API-Antwortcache](api-antwortcache.md)
- [Ereignisse, Webhooks und Abonnements](../ereignisse-und-webhooks.md)
- [Veraltete Seiten](veraltete-seiten.md)
- [Mehrere Webknoten](mehrere-webknoten.md)
