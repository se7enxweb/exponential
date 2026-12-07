# Roles

**What this is.** The feature set `roles` ([Feature sets](feature-sets.md)) reads the roles of the installation for an
access review, a compliance report or an administration front end: each role with its policies (module, function and
limitations) and the users and user groups it is assigned to, with the limitation of each assignment. It only reads:
creating, editing and assigning roles stay in the administration, with its form tokens and its audit.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `roles.list` | `GET /api/content/v1/roles` | `rolesList` | every role by name, with `policyCount` and `assignmentCount` |
| `roles.get` | `GET /api/content/v1/roles/{id}` | `rolesGet` | one role: `policies` (`module`, `function`, `limitations` with `identifier` and `values`) |
| `roles.assignments` | `GET /api/content/v1/roles/{id}/assignments` | `rolesAssignments` | to whom it is assigned: `contentId`, `name`, `limitation` (`Subtree`, `Section` or null), `limitationValue`; `q`, `limit`, `offset` |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=roles
```

## Examples

```bash
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/roles/3
```

```graphql
{ rolesGet(id: 3) { name policies { module function limitations { identifier values } } } }
```

```ts
import { rolesList, rolesAssignments } from '@exponentialcms/api/roles';
const { items } = await rolesList(client, {});
const who = await rolesAssignments(client, { id: items[0].id, limit: 20 });
```

`*` as module or function means every module or every function. A limitation's values are as the administration stores
them: class ids, section ids, node ids, subtree paths (`/1/2/60/`), `1` for "own", language codes. An assignment whose
user or group was removed answers `contentId: null, name: null`; the assignments are sorted as the role view sorts them
(those whose object is gone first, then by name).

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all three | `role/*` (the role module of the administration) | never (internal) |

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter outside its schema (with `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | not signed in; no `role/*` |
| 404 | `not_found` | a role id that does not exist (or a draft of a role); the set is off |

## Tests

`tests/tests/kernel/classes/api/expApiRoleOperationsTest.php`: valid descriptors that only read and name their
problems, the set registered and off, only `role/*` and never public, the shapes of an assignment and a limitation.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Access: what may I do?](access.md)
