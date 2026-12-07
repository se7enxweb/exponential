# Webhook-Endpunkte in der Datenbank: die Tabelle exp_webhook_endpoint

Lesen Sie diese Seite, wenn Sie eine Installation aktualisieren, die Webhooks nutzt (graphql.ini `[GraphQLWebhooks]`),
Endpunkte über Setup > GraphQL oder den Bereich `webhooks` der API anlegt oder `settings/` je Knoten hält. Die Webhooks
selbst erklären [Ereignisse und Webhooks](../../headless/ereignisse-und-webhooks.md) und
[Die Webhooks-API](../../headless/webhooks-api.md).

## Kurz

| | |
|---|---|
| Was sich ändert | Eine neue Kernel-Tabelle `exp_webhook_endpoint` hält Webhook-Endpunkte neben denen der `graphql.ini`: Name, Adresse, Filter, den *Namen* des Signaturgeheimnisses im Geheimnisspeicher (nie das Geheimnis) und ob er an ist. `webhooks.create` und Setup > GraphQL legen neue Endpunkte dort an, statt `settings/override/graphql.ini.append.php` zu schreiben. `webhooks.update` und `webhooks.delete` lehnen einen Endpunkt der `graphql.ini` mit 409 `ini_endpoint` ab. |
| Wen es betrifft | Skripte, die `webhooks.update` oder `webhooks.delete` für einen Endpunkt der `graphql.ini` aufrufen (sie bekommen jetzt 409); Werkzeuge, die in `settings/override/graphql.ini.append.php` nach Endpunkten der API oder von Setup suchen (neue stehen in der Tabelle: `exp:graphql:webhooks --format=json` listet beide, mit `source`). |
| Was bleibt | Jeder Endpunkt der `graphql.ini` arbeitet weiter wie bisher, mit demselben Geheimnis signiert. `--add` der Konsole schreibt weiter `settings/override`. Antworten bekommen nur `source` und `readOnly` dazu. |
| Wie prüfen | `./console exp:upgrade --plan` nennt den Schritt `6.0.15-webhook-endpoint-table`, solange die Tabelle fehlt; `./console exp:graphql:webhooks` zeigt `ini` oder `table` neben jedem Endpunkt. |
| Was tun | Das Upgrade ausführen (`./console exp:upgrade`) oder die SQL-Update-Datei Ihrer Datenbank. Um bestehende Endpunkte über die API zu verwalten, verschieben Sie sie: `./console exp:graphql:webhooks --import` (Probelauf), dann `--import --apply`. |

## Die Tabelle

`share/db_schema.dba` beschreibt sie für jede Datenbank: MySQL/MariaDB, PostgreSQL und SQLite (Kernel-Schemas und
`update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql`, abgesichert, ein zweiter Lauf ändert nichts), Oracle (über
ezoracle) und MongoDB (eine Collection) aus derselben Beschreibung durch den Upgrade-Schritt
`6.0.15-webhook-endpoint-table` (`expUpgradeStepWebhookEndpointTable`), der sie nur anlegt, wenn sie fehlt.

| Spalte | |
|---|---|
| `id` | der Primärschlüssel (eine ganze Zahl, von der Datenbank vergeben) |
| `name` | eindeutig, wie in `EndpointList[]` |
| `url` | die Adresse |
| `settings` | die Filter als JSON: `Events`, `SiteAccessList`, `ClassList`, `SubtreeList`, `Payload`; `Query` und `QueryUser` nur mit `Payload=query`, `Delivery` nur bei `queue` oder wenn es gesetzt wurde |
| `secret` | der Name des Signaturgeheimnisses im Geheimnisspeicher (Setup > Secrets) oder `env:VARIABLE`; nie das Geheimnis |
| `enabled` | 1 an, 0 aus |
| `created`, `creator_id`, `modified`, `modifier_id` | wer ihn angelegt und geändert hat, wann |

Solange die Tabelle fehlt, schreiben `webhooks.create` und Setup > GraphQL wie bisher `settings/override`, und
`--import --apply` schreibt nichts: es meldet `not_written` und bittet darum, zuerst `./console exp:upgrade` auszuführen.

## Endpunkte in die Tabelle verschieben

```bash
./console exp:graphql:webhooks --import                 # welche Endpunkte verschoben würden (nichts geschrieben)
./console exp:graphql:webhooks --import=front --apply   # einer
./console exp:graphql:webhooks --import --apply         # alle der graphql.ini
```

Jeder Endpunkt wird eine Zeile mit demselben Namen, denselben Einstellungen und demselben Geheimnisnamen; das
Geheimnis, eine Rotation in ihrer Übergangszeit, der Journal-Cursor und die wartenden Zustellungen bleiben. Sein Block
verlässt `settings/override`. Ein Endpunkt aus einer anderen Einstellungsdatei (ein Siteaccess, eine Erweiterung) wird
ebenfalls übernommen, und der Befehl warnt: der der `graphql.ini` gilt, solange er dort steht (die Konsole führt die
Zeile als verdeckt). Ein Name, den die Tabelle schon hat, wird übersprungen.

## An beiden Stellen zugleich

Haben `graphql.ini` und die Tabelle einen Endpunkt gleichen Namens, gilt der aus den Einstellungen und die Zeile nicht:
nichts wird doppelt gesendet. Entfernen Sie den Block oder die Zeile (`--remove=<name> --apply` entfernt den
Endpunkt, der gilt).

## Abkündigung

Nichts wird abgekündigt: Endpunkte in der `graphql.ini` bleiben für Installationen unterstützt, die ihre Konfiguration
in Dateien halten.
