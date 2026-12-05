# Die Webhooks-API

**Worum es geht.** Der Bereich `webhooks` ([Funktionsbereiche](funktionsbereiche.md)) verwaltet die Webhooks der
Installation ([Ereignisse und Webhooks](ereignisse-und-webhooks.md)) über den API-Vertrag statt nur über die Konsole:
die Endpunkte mit ihrem Zustand, das Zustellprotokoll, einen signierten Test-Ping, jede Ereignisart, die ein
Endpunkt abonnieren kann, und das Anlegen, Ändern und Entfernen von Endpunkten mit ihren Signaturgeheimnissen.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `webhooks.list` | `GET /api/content/v1/webhooks/endpoints` | `webhooksList` | alle Endpunkte: Adresse, Ereignisse, Filter, Payload, Zustellung, aktiv, `secretSet`, `problem`, Warnungen, wartende und fehlgeschlagene Zustellungen, letztes Ergebnis |
| `webhooks.get` | `GET /api/content/v1/webhooks/endpoints/{name}` | `webhooksGet` | ein Endpunkt |
| `webhooks.deliveries` | `GET /api/content/v1/webhooks/deliveries[?endpoint=&result=&limit=]` | `webhooksDeliveries` | das Zustellprotokoll, neueste zuerst; `result` sent, retry oder gave-up |
| `webhooks.test` | `POST /api/content/v1/webhooks/endpoints/{name}/test` | `webhooksTest` (Mutation) | sendet sofort einen signierten `ping`; antwortet `sent`, Status des Empfängers, Dauer und Fehler |
| `webhooks.eventKinds` | `GET /api/content/v1/webhooks/event-kinds` | `webhooksEventKinds` | Inhaltsereignisse, `clear`, `ping` und die Ereignisarten installierter Pakete mit Beschreibung |
| `webhooks.create` | `POST /api/content/v1/webhooks/endpoints` | `webhooksCreate` (Mutation) | ein neuer Endpunkt (`name`, `url` und `events`, `siteAccesses`, `classes`, `subtrees`, `delivery`, `enabled`); liefert ihn mit seinem **Signaturgeheimnis, nur dieses eine Mal** |
| `webhooks.update` | `PATCH /api/content/v1/webhooks/endpoints/{name}` | `webhooksUpdate` (Mutation) | ändert, was genannt ist, der Rest bleibt; das Signaturgeheimnis bleibt (`secret` ist null) |
| `webhooks.delete` | `DELETE /api/content/v1/webhooks/endpoints/{name}` | `webhooksDelete` (Mutation) | entfernt den Endpunkt und sein eigenes Signaturgeheimnis; noch wartende Zustellungen werden beim nächsten Lauf aufgegeben |
| `webhooks.secret.rotate` | `POST /api/content/v1/webhooks/endpoints/{name}/secret` | `webhooksSecretRotate` (Mutation) | ein neues Signaturgeheimnis, nur dieses eine Mal gezeigt; jede Zustellung ab jetzt, auch wartende, wird damit signiert |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=webhooks
```

## Endpunkte anlegen und ändern

Die Änderungen laufen über den Code von Setup > GraphQL (`expGraphQLWebhooks::save()`, `removeEndpoint()`,
`rotateSecret()`): ein Endpunkt wird in `settings/override/graphql.ini.append.php` geschrieben (`[GraphQLWebhooks]
EndpointList[]` und sein Block `[GraphQLWebhook_<name>]`), sein Signaturgeheimnis in den Secret Store (Setup > Secrets)
als `graphql.webhook.<name>`. Endpunkte aus anderen Einstellungsdateien lassen sich ebenso ändern: der Override gewinnt.

```bash
curl -s -X POST -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
  -d '{"name":"front","url":"https://front.example.com/hooks/in","events":["publish","trash"],"classes":["article"]}' \
  https://www.example.com/api/content/v1/webhooks/endpoints
# {"endpoint":{"name":"front",...,"secretSet":true},"secret":"9f2c...64 Hexadezimalziffern"}
```

```graphql
mutation { webhooksUpdate(name: "front", enabled: false) { endpoint { enabled } secret } }
mutation { webhooksSecretRotate(name: "front") { secret } }
```

- **Das Geheimnis wird einmal geliefert**, vom Aufruf, der es erzeugt hat (`webhooks.create`,
  `webhooks.secret.rotate`); keine Leseoperation liefert es erneut. Hinterlegen Sie es sofort beim Empfänger. Die
  Rotation ersetzt es sofort: es gibt keine Zeit mit zwei Signaturen, also den Empfänger direkt nach dem Aufruf
  umstellen (oder dort kurz beide Geheimnisse annehmen).
- Was die API nie setzt: den Namen des Geheimnisses (Endpunkte mit `env:VARIABLE` lesen weiter die Umgebung, die
  Rotation antwortet für sie 422), `payload: query` mit der gespeicherten Abfrage und dem Benutzer, als der sie läuft.
  Diese bleiben, wo Konsole oder Einstellungen sie hingesetzt haben; `webhooks.update` behält sie.
- **Ereignisse für eine einzige Empfängerin gehen nie an einen Webhook**: ein Endpunkt, der eine solche Art nennt
  (eine Paket-Ereignisart mit `recipient`, etwa `notification.created`), wird mit 422 `recipient_only` abgelehnt. Ein
  Namensraum (`notification.*`) wird angenommen; seine Empfänger-Arten werden beim Senden ausgelassen.
- Die Adresse wird wie auf der Konsole geprüft: `http://` oder `https://` mit Host, ohne Benutzer oder Passwort.

## Keine Geheimnisse in Antworten

- `url` ist Schema, Host, Port und Pfad: **Benutzerteil, Query oder Fragment werden nie gezeigt** (ein Token in
  `?token=` bleibt auf dem Server).
- Das Signaturgeheimnis wird nie geliefert, auch nicht sein Name im Secret Store: nur `secretSet`; ein neues nur
  einmal, vom Aufruf, der es erzeugt hat.
- Query und Query-Benutzer eines Endpunkts mit `payload: query` werden nicht geliefert.
- Ein Test liefert Status und Fehler des Empfängers, nicht dessen Antworttext.

## Berechtigungen

Alle brauchen `graphql/administrate` (wie `exp:graphql:webhooks`) und werden einer öffentlichen Anfrage nie gezeigt.
`webhooks.test` ist eine Mutation: ein API-Schlüssel braucht den Scope `edit` (oder `graphql:write`).
`webhooks.create`, `update`, `delete` und `secret.rotate` brauchen einen Schlüssel mit dem Scope `webhooks`
(`rest.ini [ApiKeySettings] Scopes[webhooks]`, Besitzer mit `graphql/administrate`).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | ohne `graphql/administrate`; `test` mit einem Nur-Lese-Schlüssel |
| 404 | `not_found` | kein solcher Endpunkt; oder der Bereich ist aus |
| 409 | `exists` | `webhooks.create` mit dem Namen eines bestehenden Endpunkts (ändern mit `webhooks.update`) |
| 422 | `invalid` | eine Adresse, Ereignisart, ein Siteaccess oder Name, der nicht funktionieren würde; Rotation eines Geheimnisses aus der Umgebung |
| 422 | `recipient_only` | eine Ereignisart für eine einzige Empfängerin |
| 500 | `not_written` | die Einstellungsdatei konnte nicht geschrieben werden (Rechte von `settings/override`) |
| 500 | `secret_not_stored` | der Secret Store konnte das Geheimnis nicht ablegen (Setup > Secrets); der Endpunkt ist gespeichert, `webhooks.secret.rotate` erzeugt eines |

## Als Nächstes in diesem Bereich

Rotation des Geheimnisses mit Übergangszeit (zwei `v1=`-Signaturen), erneutes Zustellen einer Zustellung oder eines Zeitraums, und die
Richtlinien-Funktionen `webhook/read` und `webhook/manage`.

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`.

## Verwandte Seiten

- [Ereignisse und Webhooks](ereignisse-und-webhooks.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
