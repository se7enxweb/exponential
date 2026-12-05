# Workflows

**Was das ist.** Der Funktionsbereich `workflows` ([Funktionsbereiche](funktionsbereiche.md)) liest die Workflows der
Installation mit ihren Ereignissen, die Auslöser, die sie starten, und die Workflow-Prozesse mit dem, worauf jeder
wartet, für ein Überwachungs-Frontend oder das Dashboard eines Betreibers. Ein wartender Prozess kann abgebrochen
werden. Jede Antwort kommt aus dem Code der Prozessliste der Administration (Einstellungen, Workflow-Prozesse): dieselben
Statuswörter, dieselbe Übersicht, derselbe Abbruch. Workflows und Auslöser anlegen und bearbeiten bleibt in der
Administration.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `workflows.list` | `GET /api/content/v1/workflows/definitions` | `workflowsList` | die Workflow-Gruppen und alle Workflows nach Namen: `enabled`, `eventCount`, `groups`; `groupId` filtert |
| `workflows.get` | `GET /api/content/v1/workflows/definitions/{id}` | `workflowsGet` | ein Workflow: seine `events` in Reihenfolge (`type`, `typeName`, `description`) und seine `triggers` |
| `workflows.triggers` | `GET /api/content/v1/workflows/triggers` | `workflowsTriggers` | alle Auslöser: `module`, `function`, `connect` (`before`/`after`), `label` in Worten, der gestartete Workflow |
| `workflows.processes` | `GET /api/content/v1/workflows/processes` | `workflowsProcesses` | Prozesse eines `status` (`waiting`, der Standard, `stopped` oder `all`) mit der `summary` der Prozessliste; `limit`, `offset` |
| `workflows.process` | `GET /api/content/v1/workflows/processes/{id}` | `workflowsProcess` | ein Prozess |
| `workflows.processes.cancel` | `POST /api/content/v1/workflows/processes/{id}/cancel` | `workflowsProcessesCancel` | bricht einen Prozess ab wie die Prozessliste |

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=workflows
```

## Beispiele

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/workflows/processes?status=waiting'
curl -s -X POST -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/workflows/processes/6528/cancel
```

```graphql
{ workflowsProcesses(status: waiting) { total summary { waiting cron person stuck oldestWaiting }
    items { id status { key label } contentId version contentName step { typeName } waitingFor approvalItemId } } }
```

```ts
import { workflowsProcesses, workflowsProcessesCancel } from '@exponentialcms/api/workflows';
const { items } = await workflowsProcesses(client, { status: 'waiting' });
const stuck = items.filter((p) => p.stuck);
await workflowsProcessesCancel(client, { id: stuck[0].id });
```

Ein Prozess nennt seinen Inhalt (`contentId`, `version`), wer ihn gestartet hat (`userId`, `userName`), den Workflow und
den Schritt, an dem er steht (`step` mit dem Ereignistyp und seinem Status), `status` mit `key` (`cron`, `person`,
`parent`, `failed`, `running`, `ended`), `label` und der Statusnummer, `waitingFor` als einen Satz, `approvalItemId`, wenn
er in einer Freigabe wartet (das Element des Kollaborations-Eingangs, siehe
[Versionen und redaktionelle Arbeit](versionen-und-redaktion.md)), und `stuck`, wenn er sich seit mehr als einem Tag
nicht bewegt hat. `contentName` ist null, wenn der Inhalt fehlt oder der Anfragende ihn nicht lesen darf. Die
Einstellungen eines Ereignisses (Freigebende, Gruppen, Daten) und der Memento-Schlüssel werden nie gezeigt.

**Abbrechen** tut, was „Abbrechen“ in der Prozessliste tut, in einer Transaktion: eine Version, die auf ihre
Veröffentlichung wartet (eine Freigabe, eine verschobene Veröffentlichung aus [dem Plan](versionen-und-redaktion.md)),
wird wieder ein Entwurf, eine Freigabe im Kollaborations-Eingang wird geschlossen, die Mementos und der Prozess werden
entfernt. Nichts wird veröffentlicht und kein Inhalt gelöscht. Ein Prozess, den es nicht mehr gibt, antwortet mit 404.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| `workflows.list`, `workflows.get`, `workflows.processes`, `workflows.process` | `workflow/*` | nie (intern) |
| `workflows.triggers` | `trigger/*` | nie (intern) |
| `workflows.processes.cancel` | `workflow/*`; ein API-Schlüssel braucht den Scope `edit` | nie (intern) |

## Ereignisse

Keine. Ein abgebrochener Prozess hinterlässt einen Entwurf; der Entwurf ist kein Ereignis.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter außerhalb seines Schemas (mit `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | nicht angemeldet; kein `workflow/*` (`trigger/*`); ein Schlüssel ohne `edit` bricht ab |
| 404 | `not_found` | ein Workflow oder Prozess, den es nicht gibt (ein Prozess kann inzwischen fertig sein); der Bereich ist aus |
| 409 | `not_cancelled` | der Abbruch ist in der Datenbank gescheitert; nichts wurde geändert |

## Tests

`tests/tests/kernel/classes/api/expApiWorkflowOperationsTest.php`: gültige Deskriptoren, die ihre Probleme nennen, der
Bereich registriert und aus, nur `workflow/*` und `trigger/*` und nie öffentlich, die Form eines Prozesses (aus
`processView()` der Prozessliste selbst, ohne Memento-Schlüssel, der Name nur, wenn er gelesen werden darf) und der
Übersicht. Die Statuswörter und der Abbruch sind durch `eZWorkflowProcessListPageTest` abgedeckt.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Versionen und redaktionelle Arbeit](versionen-und-redaktion.md)
