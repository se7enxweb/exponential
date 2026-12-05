# Collaboration

**What this is.** The feature set `collaboration` ([Feature sets](feature-sets.md)) gives a front end what the
collaboration pages (My account > Collaboration) show and do: the requester's collaboration groups, the items filed in
them with their state and read state, one item with its participants and messages, and the page actions: groups
created, renamed and deleted, an item filed in a group, a message added, an item marked read. The set
[editorial](versions-and-editorial.md) keeps the inbox counts and the decisions of approvals; this set is the rest of
the module.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `collaboration.groups` | `GET /api/content/v1/collaboration/groups` | `collaborationGroups` | the requester's groups with `items` and `unreadItems`; `mainGroupId` |
| `collaboration.groups.create` | `POST /api/content/v1/collaboration/groups` `{"title":"Legal","parentId":0}` | `collaborationGroupsCreate` | a new group, at the top or below one of the requester's groups |
| `collaboration.groups.rename` | `PATCH /api/content/v1/collaboration/groups/{id}` `{"title":"..."}` | `collaborationGroupsRename` | renames a group; never the main group |
| `collaboration.groups.delete` | `DELETE /api/content/v1/collaboration/groups/{id}` | `collaborationGroupsDelete` | deletes a group and its subgroups; their items go to the main group, never away |
| `collaboration.items` | `GET /api/content/v1/collaboration/items?groupId=&status=&role=&type=&read=&limit=&offset=` | `collaborationItems` | the requester's items, newest first, with `unread`, `unreadMessages`, `messageCount`, the group |
| `collaboration.item` | `GET /api/content/v1/collaboration/items/{id}?messageLimit=&messageOffset=` | `collaborationItem` | one item with `participants` and `messages` (oldest first); reading it does not mark it read |
| `collaboration.items.move` | `POST /api/content/v1/collaboration/items/{id}/group` `{"groupId":7}` | `collaborationItemsMove` | files the item in one of the requester's groups |
| `collaboration.items.markRead` | `POST /api/content/v1/collaboration/items/{id}/read` | `collaborationItemsMarkRead` | marks the item and its messages read, as opening it on the page does |
| `collaboration.messages.add` | `POST /api/content/v1/collaboration/items/{id}/messages` `{"text":"..."}` | `collaborationMessagesAdd` | adds a message, as the approval page's comment: only while the item is open or waiting |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=collaboration
```

## Items and read state

`collaboration.items` takes the filters of the collaboration page: `groupId` (0: every group), `status` (`waiting`,
`approved`, `denied` for approvals; `open`, `closed` for other types), `role` (`approver`, `author`), `type` (a
collaboration type such as `ezapprove`) and `read`: `unread` lists items not opened since they changed or with
messages of others the requester has not read, `read` the others. `unreadItems` counts every unread item of the
requester, whatever the filters.

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/collaboration/items?read=unread&status=waiting'
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"text":"Please check the second paragraph."}' https://www.example.com/api/content/v1/collaboration/items/42/messages
```

```graphql
{ collaborationGroups { mainGroupId items { id title items unreadItems } } }
{ collaborationItem(id: 42) { title state participants { id name role isMe } messages { authorName text created unread } } }
```

```ts
import { collaborationItems, collaborationItem, collaborationItemsMarkRead } from '@exponentialcms/api/collaboration';
const unread = await collaborationItems(client, { read: 'unread' });
const item = await collaborationItem(client, { id: unread.items[0].id });
await collaborationItemsMarkRead(client, { id: item.id });
```

## Participants and messages

A participant is named by `id` (the user, or the user group's object), `type` (`user`, `group`, `custom`), `role`
(`standard`, `observer`, `owner`, `approver`, `author`, `custom`), `name` and `isMe`. A message has `authorId`,
`authorName`, `text`, `created`, `isMine` and `unread` (written by someone else after the requester last read the
item). Nothing else of an account is answered: never an e-mail address, login or other field of the user.

A message is taken as the approval page takes a comment (`expCollaborationActions::messageRefusal()`): an approval
only while it waits, an item of another type only while it is open or waiting and only when its type keeps messages,
never an empty one, at most 2000 characters through the API. `editorial.approval.comment` follows the same rule.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all | `collaboration/*` (the collaboration module: its pages have no function of their own); the mutations also need an API key's scope `edit` | never (internal) |

Groups are always the requester's own (`expCollaborationGroupManager`). An item is answered only to whoever may open
it on the page (`expCollaborationActions::canOpen()`): its participants, and anyone the filter
`collaboration/item/access` lets in; another user's item answers 404 like an unknown one, a participant that filter
keeps out gets 403. The pages call the same functions, so a fix in one is a fix in both.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter outside its schema (with `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | not signed in; no `collaboration/*`; a key without scope `edit`; a participant kept out by `collaboration/item/access` |
| 404 | `not_found`, `group_not_found`, `parent_not_found` | an item the requester may not open or that does not exist; a group that is not the requester's; the set is off |
| 409 | `duplicate_title`, `too_deep`, `too_many_groups`, `main_group` | a sibling group with that name; deeper than 5 levels; more than 100 groups; renaming or deleting the main group |
| 409 | `closed`, `no_messages`, `no_handler` | the item is decided or closed; its type keeps no messages; its type has no handler (mark read) |
| 422 | `empty_title`, `empty`, `too_long` | an empty group name; an empty message; a message over 2000 characters |

## Events

None of its own. The editorial events (`approval.requested`, `approval.decided`) stay in the set editorial; a
notification about a new message is a matter of the user's notification settings, not of this set.

## Settings

None of its own; the collaboration types are `collaboration.ini [HandlerSettings] Active[]` as before.

## Tests

`tests/tests/kernel/classes/api/expApiCollaborationOperationsTest.php`: valid descriptors that name their problems,
registered and off, only `collaboration/*` and never public, the shapes of an item, a participant (no address) and a
message, the group manager's refusals as problems, a message refused as the page refuses it, the pages calling the
shared functions.

## Related pages

- [Versions and editorial work](versions-and-editorial.md)
- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
