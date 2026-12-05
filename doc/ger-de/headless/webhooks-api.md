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
| `webhooks.secret.rotate` | `POST /api/content/v1/webhooks/endpoints/{name}/secret` `{"graceSeconds":86400}` | `webhooksSecretRotate` (Mutation) | ein neues Signaturgeheimnis, nur dieses eine Mal gezeigt; jede Zustellung ab jetzt, auch wartende, wird damit signiert, mit `graceSeconds` bis `graceUntil` auch mit dem alten |
| `webhooks.replay` | `POST /api/content/v1/webhooks/deliveries/replay` `{"delivery":"..."}` oder `{"endpoint":"front","from":"...","to":"..."}` | `webhooksReplay` (Mutation) | stellt eine Zustellung mit ihrer eigenen ID erneut zu, oder die eines Endpunkts in einem Zeitraum; antwortet je Zustellung mit `queued` oder dem `reason`, warum nicht |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=webhooks
```

## Endpunkte anlegen und ändern

Die Änderungen laufen über den Code von Setup > GraphQL (`expGraphQLWebhooks::save()`, `removeEndpoint()`,
`rotate()`): ein Endpunkt wird in `settings/override/graphql.ini.append.php` geschrieben (`[GraphQLWebhooks]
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
  Rotation ohne `graceSeconds` ersetzt es sofort; mit `graceSeconds` signiert das alte so lange neben dem neuen weiter
  (unten).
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

Die Lesezugriffe (`webhooks.list`, `get`, `deliveries`, `eventKinds`) brauchen `webhook/read`; der Test und die
Änderungen brauchen `webhook/manage`, das `webhook/read` einschließt. **`graphql/administrate` behält beides** (der
Upgrade-Pfad: es war die Richtlinie vor diesen Funktionen; [Upgrade-Hinweise](../bc/6.0/webhook-richtlinien.md)).
Setup > GraphQL entscheidet ebenso (`expGraphQLWebhooks::mayRead()`, `mayManage()`). Keine wird einer öffentlichen
Anfrage gezeigt. `webhooks.test` ist eine Mutation: ein API-Schlüssel braucht den Scope `edit` (oder `graphql:write`).
`webhooks.create`, `update`, `delete`, `secret.rotate` und `replay` brauchen einen Schlüssel mit dem Scope `webhooks`
(`rest.ini [ApiKeySettings] Scopes[webhooks]=webhook/manage,graphql/administrate`: der Besitzer braucht eine davon).

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | ohne `graphql/administrate`; `test` mit einem Nur-Lese-Schlüssel |
| 404 | `not_found` | kein solcher Endpunkt; eine Zustellung weder in der Outbox, in `failed/` noch im Protokoll (`webhooks.replay`); oder der Bereich ist aus |
| 409 | `exists` | `webhooks.create` mit dem Namen eines bestehenden Endpunkts (ändern mit `webhooks.update`) |
| 422 | `invalid` | eine Adresse, Ereignisart, ein Siteaccess oder Name, der nicht funktionieren würde; Rotation eines Geheimnisses aus der Umgebung; ein Replay mit Zustellung und Zeitraum zugleich, oder ein Zeitraum über 7 Tage |
| 422 | `recipient_only` | eine Ereignisart für eine einzige Empfängerin |
| 500 | `not_written` | die Einstellungsdatei konnte nicht geschrieben werden (Rechte von `settings/override`) |
| 500 | `secret_not_stored` | der Secret Store konnte das Geheimnis nicht ablegen (Setup > Secrets); der Endpunkt ist gespeichert, `webhooks.secret.rotate` erzeugt eines |

## Rotation mit Übergangszeit

`webhooks.secret.rotate` mit `graceSeconds` (1 bis 604800, 7 Tage) behält das alte Geheimnis im Secret Store als
`<Name des Geheimnisses>.previous` bis `graceUntil`. Bis dahin trägt jede Anfrage zwei Signaturen, die des neuen
Geheimnisses zuerst:

```text
X-Exponential-Signature: sha256=<hex mit dem neuen Geheimnis>, sha256=<hex mit dem alten Geheimnis>
```

Ein Empfänger ist gültig, wenn eine davon zu seinem Geheimnis passt (die Beispiele unter
[Die Signatur prüfen](ereignisse-und-webhooks.md#die-signatur-prüfen) und `verifyWebhook()` tun das); er kann also
jederzeit in dieser Zeit wechseln. Am Ende wird das alte Geheimnis entfernt, und es geht wieder eine Signatur. Eine
zweite Rotation, mit oder ohne Übergangszeit, beendet eine laufende; das Löschen des Endpunkts entfernt beide
Geheimnisse. Beide Werte folgen dem Signaturschema, das die Installation immer schon verwendet (`sha256=`); ein zweites
Schema gibt es nicht.

Die Konsole tut dasselbe mit demselben Code (`expGraphQLWebhooks::rotate()`, abgelehnt aus denselben Gründen durch
`rotateRefusal()`); ohne `--apply` sagt sie nur, was sie tun würde:

```bash
./console exp:graphql:webhooks --rotate=front --grace=86400 --apply
# PASS the new signing secret of front, shown this once: ...
# PASS until 2026-12-06T12:00:00Z every delivery carries both signatures ...
```

## Zustellungen erneut senden

`webhooks.replay` stellt eine Zustellung **mit ihrer eigenen ID** erneut zu; ein Empfänger, der nach
`X-Exponential-Delivery` entdoppelt, sieht dieselbe Zustellung (die Versuche zählen wieder ab 1; Zeitstempel und
Signatur sind neu):

- eine aufgegebene Zustellung (in `failed/`) kommt zurück in die Outbox;
- eine gesendete wird aus dem Ereignisjournal neu gebaut, solange das Journal ihr Ereignis noch hält; danach `event_gone`;
- `{"endpoint", "from", "to", "result"}` stellt die Zustellungen eines Endpunkts aus diesem Zeitraum erneut zu (höchstens
  7 Tage, höchstens 100 Zustellungen; `more` sagt, dass es mehr gab), nach dem Ergebnis ihres letzten Versuchs:
  `gave-up` (Standard), `sent` oder `any`.

Erneute Zustellungen gehen immer über die Outbox (auch bei `Delivery=queue`: die Job-Queue führt einen Job unter der
Zustell-ID und würde den schon gelaufenen nennen) und werden beim nächsten Lauf des Cronjob-Teils gesendet. Jede
Zustellung wird mit `queued` beantwortet oder mit einem `reason`: `pending` (wartet noch), `endpoint_gone`,
`event_gone` (auch ein Test-Ping), `not_wanted` (der Endpunkt will das Ereignis nicht mehr), `recipient_only` (ein
Ereignis für eine Empfängerin: nie an einen Webhook), `not_written`.

Auf der Konsole nimmt `--replay` eine Zustell-ID oder einen Endpunkt mit `--from`, `--to` und `--result`; es ruft
`replay()` und `replayRange()` auf und prüft den Zeitraum mit `replayRangeProblem()`, wie die Operation. Ohne `--apply`
ist es ein Probelauf, der alles prüft und nichts schreibt; mit `--apply` ist der Exit-Code 1, wenn eine Zustellung nicht
eingereiht wurde (ihr Grund wird ausgegeben), 2 bei einer Zustellung, die es nicht gibt, oder einem Zeitraum über 7 Tage.

```bash
./console exp:graphql:webhooks --replay=1796474501633366-f2f3bf8a --apply
./console exp:graphql:webhooks --replay=front --from=2026-12-05T08:00:00Z --to=2026-12-05T10:00:00Z --apply
```

## Als Nächstes in diesem Bereich

Endpunkte in einer Tabelle neben denen der INI (die Einstellungen bleiben über die API nur lesbar).

## Tests

`tests/tests/kernel/classes/api/expApiWebhookOperationsTest.php`.

## Verwandte Seiten

- [Ereignisse und Webhooks](ereignisse-und-webhooks.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
