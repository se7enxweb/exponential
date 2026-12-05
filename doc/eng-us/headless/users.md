# Users directory

**What this is.** The feature set `users` ([Feature sets](feature-sets.md)) is the directory of user accounts for
administrators: list and search the accounts, read one account with its role assignments and profile fields, and read
the user groups. It is the page **Check user accounts** (`user/hygiene`, [User account hygiene](../features/6.0/user-hygiene.md))
as an API: the list is made by the same code (`expUserHygiene`), with the same filters, search, orders and states, so
the page and the API never disagree. It only reads: disable, enable and unlock stay on the page, after its
confirmation.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `users.list` | `GET /api/content/v1/users` | `usersList` | the accounts, paged (`limit` 1 to 100, `offset`): `id`, `login`, `email`, `name`, `states`, `enabled`, `unactivated`, `locked`, `failedLoginAttempts`, `loginCount`, `lastLogin`, `idleDays`, `object`, `mainNodeId`, `groups`, `roles`, `sharedLogin`, `sharedEmail`; `total` and `emailShown` |
| `users.groups` | `GET /api/content/v1/users/groups` | `usersGroups` | the user groups below the users root (`content.ini [NodeSettings] UserRootNode`) in tree order: `nodeId`, `objectId`, `name`, `parentNodeId`, `depth`, `memberCount`, `subgroupCount`, and the `roles` assigned to each group with their limitation |
| `users.get` | `GET /api/content/v1/users/{id}` | `usersGet` | one account (its content object id): everything of the list, plus `maxLogin`, `created`, `modified`, `roleAssignments` (each role with `via` user or group, the group, the limitation) and `fields` |

The filters of `users.list`:

| Input | Values |
|---|---|
| `filter` | `all` (default), `enabled`, `disabled`, `unactivated`, `locked`, `never` (never signed in), `inactive` (not seen for `days`), `orphaned` (no object, a draft only, or no location), `duplicate_login`, `duplicate_email` |
| `days` | for `inactive`, 1 to 36500 (default 180) |
| `groupNodeId` | only accounts placed below this group node |
| `q` | text the login or name contains (also the address for a requester who sees addresses) |
| `sort`, `order` | `name` (default), `login`, `email`, `lastLogin`, `loginCount`, `id`; `asc` (default) or `desc` |

`states` lists the most pressing first: `disabled` or `unactivated`, `locked`, `no_object`, `draft_only`,
`no_location`, `never`; `active` when none applies. `lastLogin` is the time of the last sign-in or of the last request
after a longer pause, null when never. Accounts whose object is in the trash are not listed.

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=users
```

## Examples

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/users?filter=inactive&days=365&sort=lastLogin'
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/users/14
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/users/groups
```

```graphql
{
  usersList(filter: locked, limit: 50) { total items { id login name failedLoginAttempts groups { name } } }
  usersGet(id: 14) { login roleAssignments { name via groupName limitation { identifier value } } fields { identifier value } }
}
```

```ts
import { usersList, usersGet, usersGroups } from '@exponentialcms/api/users';
const { items } = await usersList(client, { filter: 'never', sort: 'name' });
const account = await usersGet(client, { id: items[0].id });
```

## What it never answers

No password and no password hash, no hash type, no account key, no session and no passkey. The profile `fields` of
`users.get` go through the field rule of the API ([Feature sets, "Content fields and privacy"](feature-sets.md#content-fields-and-privacy)): graphql.ini
`HiddenFieldList[]` and `HiddenDatatypeList[]` are left out, and the account (`ezuser`), a password (`ezpassword`) and
the two-factor setup (`sevenxauthentication2fa`) always, whatever the settings say. `fields` is null when the
requester may not read the account's object (`content/read`).

**E-mail addresses** are answered, searched, ordered and compared only for a requester who may assign roles
(`role/assign`), as on the page. Without it `email` and `sharedEmail` are null, `emailShown` is false, and the filter
`duplicate_email` and the order `email` answer 403 (which accounts share an address is itself something about their
addresses).

## The services bridge

`services.expusergroup.rolesOf` (the roles of a group, `role/list`) is deprecated in favour of `users.groups` through
`[EzjscoreBridgeSettings] SupersededFunctionList[]` ([The services bridge](services-bridge.md#a-function-a-feature-set-replaces)).
The other `expuser` and `expusergroup` reads on the allowlist (`expuser::count`, the group tree, a group's subgroups
and member count ...) are open to every signed-in user, a different audience than this set, and stay as they are.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all three | `user/hygiene` (the page Check user accounts); addresses also `role/assign`; `fields` also `content/read` on the account | never (internal) |

Like the page, the list is not narrowed by `content/read`: whoever holds `user/hygiene` sees the login and name of
every account, also of accounts a `content/read` limitation hides and of those without an object or a location. Grant
the function only to roles that may see all accounts.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | not signed in; no `user/hygiene`; `duplicate_email` or `sort=email` without `role/assign` |
| 404 | `not_found` | an id that is no listed account; a `groupNodeId` that does not exist; the set is off |
| 422 | `invalid` | a parameter outside its schema (with `errors`) |
| 503 | `unavailable` | a database without SQL (MongoDB without the SQL fallback), where the page shows its notice too |

## Tests

`tests/tests/kernel/classes/api/expApiUserOperationsTest.php`: valid descriptors that only read and name their
problems, the set registered and off, only `user/hygiene` and never public, `/users/groups` routed before
`/users/{id}`, the filters of the page with addresses only for `role/assign`, the shapes against their schemas, no
password, hash, account key, session or passkey read, the field rule applied, and the bridged group roles deprecated
for the set. The SQL of the filters is tested by `expUserHygieneTest` on SQLite.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [Roles](roles.md)
- [User account hygiene](../features/6.0/user-hygiene.md)
- [The services bridge](services-bridge.md)
