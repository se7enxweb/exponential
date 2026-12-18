# Access: what may I do?

**What this is.** The feature set `access` ([Feature sets](feature-sets.md)) tells a front end what the requester may
do, so it shows only the actions that work: an edit button, a "new article" menu, a translate link, a basket button.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `access.capabilities` | `GET /api/content/v1/access/capabilities?nodeIds=2,61` | `accessCapabilities` | per node (up to 50): `read`, `edit`, `remove`, `hide`, `move`, `addLocation`, `removeLocation`, `create` and `createClasses` (the class identifiers the requester may create below it), `editLanguages` and `createLanguages` (locales), `diff` |
| `access.check` | `GET /api/content/v1/access/check?functions=content/create,shop/buy` | `accessCheck` | per module/function pair (up to 50): `yes`, `limited` or `no` |

```bash
curl -s -H "Authorization: Bearer $KEY" 'https://www.example.com/api/content/v1/access/capabilities?nodeIds=2'
# {"signedIn":true,"nodes":[{"nodeId":2,"read":true,"edit":true,"remove":false,"hide":true,"move":false,
#  "addLocation":true,"removeLocation":false,"create":true,"createClasses":["article","folder",...],
#  "editLanguages":["eng-GB"],"createLanguages":["ger-DE"],"diff":true}]}
```

```graphql
{ accessCheck(functions: ["content/create", "shop/buy"]) { items { module function access } } }
```

**The answers, exactly.** Both are in the core contract (`AccessCapabilities`, `AccessNode`, `AccessChecks`,
`AccessResult`); every member is always there, and nothing else is:

| Schema | Members |
|---|---|
| `AccessCapabilities` | `signedIn` (boolean: the request runs as a signed-in user), `nodes` (one `AccessNode` per distinct node id asked for, in the order of `nodeIds`) |
| `AccessNode` | `nodeId` (integer), `read`, `edit`, `remove`, `hide`, `move`, `addLocation`, `removeLocation`, `create`, `diff` (booleans), `createClasses`, `editLanguages`, `createLanguages` (arrays of strings, possibly empty). `create` is true exactly when `createClasses` is not empty. A node the requester may not read, or that does not exist, answers `read: false`, every other boolean false and every list empty |
| `AccessChecks` | `items` (one `AccessResult` per distinct pair of `functions`, in its order) |
| `AccessResult` | `module`, `function` (strings, as asked), `access`: `yes` (without limitations), `limited` (by sections, subtrees, classes or the like, which are not answered) or `no` (also for a module or function that does not exist) |

**Who.** Public operations: everybody asks about themselves, anonymous requests about the anonymous role. The answers
apply the requester's policies with their limitations to the nodes asked for (the same checks as the admin's
buttons), but never show a limitation itself: `access.check` answers `limited` without saying which sections,
subtrees or classes. A node the requester may not read answers `read: false` and nothing else, like a node that does
not exist. The answers are what the policies allow now; the operation itself checks again when it runs.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=access
```

Tests: `tests/tests/kernel/classes/api/expApiAccessOperationsTest.php` (no database).
