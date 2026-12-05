# Workflows

**What this is.** The feature set `workflows` ([Feature sets](feature-sets.md)) reads the workflows of the installation
with their events, the triggers that start them, and the workflow processes with what each one waits for, for a
monitoring front end or an operator's dashboard. A waiting process can be cancelled. Every answer comes from the code of
the administration's process list (Setup, Workflow processes): the same status words, the same overview, the same
cancel. Creating and editing workflows and triggers stays in the administration.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `workflows.list` | `GET /api/content/v1/workflows/definitions` | `workflowsList` | the workflow groups and every workflow by name: `enabled`, `eventCount`, `groups`; `groupId` filters |
| `workflows.get` | `GET /api/content/v1/workflows/definitions/{id}` | `workflowsGet` | one workflow: its `events` in order (`type`, `typeName`, `description`) and its `triggers` |
| `workflows.triggers` | `GET /api/content/v1/workflows/triggers` | `workflowsTriggers` | every trigger: `module`, `function`, `connect` (`before`/`after`), `label` in words, the workflow it starts |
| `workflows.processes` | `GET /api/content/v1/workflows/processes` | `workflowsProcesses` | processes of a `status` (`waiting`, the default, `stopped` or `all`), with the `summary` of the process list; `limit`, `offset` |
| `workflows.process` | `GET /api/content/v1/workflows/processes/{id}` | `workflowsProcess` | one process |
| `workflows.processes.cancel` | `POST /api/content/v1/workflows/processes/{id}/cancel` | `workflowsProcessesCancel` | cancels a process as the process list does |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=workflows
```

## Examples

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

A process answers its content (`contentId`, `version`), who started it (`userId`, `userName`), the workflow and the step
it is at (`step` with the event type and its status), `status` with `key` (`cron`, `person`, `parent`, `failed`,
`running`, `ended`), `label` and the status number, `waitingFor` as one sentence, `approvalItemId` when it waits in an
approval (the item of the collaboration inbox, see [Versions and editorial work](versions-and-editorial.md)), and `stuck`
when it has not moved for more than a day. `contentName` is null when the content is gone or the requester may not read
it. The settings of an event (approvers, groups, dates) and the memento key are never shown.

**Cancelling** does what "Cancel" on the process list does, in one transaction: a version waiting to be published (an
approval, a deferred publish of [the schedule](versions-and-editorial.md)) becomes a draft again, an approval waiting in
the collaboration inbox is closed, the mementos and the process are removed. Nothing is published and no content is
deleted. A process that is already gone answers 404.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| `workflows.list`, `workflows.get`, `workflows.processes`, `workflows.process` | `workflow/*` | never (internal) |
| `workflows.triggers` | `trigger/*` | never (internal) |
| `workflows.processes.cancel` | `workflow/*`; an API key needs the scope `edit` | never (internal) |

## Events

None. A cancelled process leaves a draft; the draft is no event.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter outside its schema (with `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | not signed in; no `workflow/*` (`trigger/*`); a key without `edit` cancels |
| 404 | `not_found` | a workflow or process that does not exist (a process may have finished in the meantime); the set is off |
| 409 | `not_cancelled` | the cancel failed in the database; nothing was changed |

## Tests

`tests/tests/kernel/classes/api/expApiWorkflowOperationsTest.php`: valid descriptors that name their problems, the set
registered and off, `workflow/*` and `trigger/*` only and never public, the shapes of a process (from the process list's
own `processView()`, without the memento key, the name only when it may be read) and of the overview. The status words
and the cancel are covered by `eZWorkflowProcessListPageTest`.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Versions and editorial work](versions-and-editorial.md)
- [Workflows in the administration](../guides/workflows.md)
