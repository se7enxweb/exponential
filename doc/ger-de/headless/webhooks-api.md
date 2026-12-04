# Die Webhooks-API

**Worum es geht.** Der Bereich `webhooks` ([Funktionsbereiche](funktionsbereiche.md)) verwaltet die Webhooks der
Installation ([Ereignisse und Webhooks](ereignisse-und-webhooks.md)) über den API-Vertrag statt nur über die Konsole:
die Endpunkte mit ihrem Zustand, das Zustellprotokoll, einen signierten Test-Ping und jede Ereignisart, die ein
Endpunkt abonnieren kann.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `webhooks.list` | `GET /api/content/v1/webhooks/endpoints` | `webhooksList` | alle Endpunkte: Adresse, Ereignisse, Filter, Payload, Zustellung, aktiv, `secretSet`, `problem`, Warnungen, wartende und fehlgeschlagene Zustellungen, letztes Ergebnis |
| `webhooks.get` | `GET /api/content/v1/webhooks/endpoints/{name}` | `webhooksGet` | ein Endpunkt |
| `webhooks.deliveries` | `GET /api/content/v1/webhooks/deliveries[?endpoint=&result=&limit=]` | `webhooksDeliveries` | das Zustellprotokoll, neueste zuerst; `result` sent, retry oder gave-up |
| `webhooks.test` | `POST /api/content/v1/webhooks/endpoints/{name}/test` | `webhooksTest` (Mutation) | sendet sofort einen signierten `ping`; antwortet `sent`, Status des Empfängers, Dauer und Fehler |
| `webhooks.eventKinds` | `GET /api/content/v1/webhooks/event-kinds` | `webhooksEventKinds` | Inhaltsereignisse, `clear`, `ping` und die Ereignisarten installierter Pakete mit Beschreibung |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=webhooks
```

## Keine Geheimnisse in Antworten

- `url` ist Schema, Host, Port und Pfad: **Benutzerteil, Query oder Fragment werden nie gezeigt** (ein Token in
  `?token=` bleibt auf dem Server).
- Das Signaturgeheimnis wird nie geliefert, auch nicht sein Name im Secret Store: nur `secretSet`.
- Query und Query-Benutzer eines Endpunkts mit `payload: query` werden nicht geliefert.
- Ein Test liefert Status und Fehler des Empfängers, nicht dessen Antworttext.

## Berechtigungen

Alle fünf brauchen `graphql/administrate` (wie `exp:graphql:webhooks`) und werden einer öffentlichen Anfrage nie
gezeigt. `webhooks.test` ist eine Mutation: ein API-Schlüssel braucht den Scope `edit` (oder `graphql:write`).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | ohne `graphql/administrate`; `test` mit einem Nur-Lese-Schlüssel |
| 404 | `not_found` | kein solcher Endpunkt; oder der Bereich ist aus |

## Als Nächstes in diesem Bereich

Endpunkte in einer Tabelle neben den INI-Endpunkten (anlegen, ändern, löschen über die API), Rotation des Geheimnisses
mit Übergangszeit (zwei `v1=`-Signaturen), erneutes Zustellen einer Zustellung oder eines Zeitraums, und die
Richtlinien-Funktionen `webhook/read` und `webhook/manage`.

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`.

## Verwandte Seiten

- [Ereignisse und Webhooks](ereignisse-und-webhooks.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
