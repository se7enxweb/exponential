# Navigation

**What this is.** The feature set `navigation` ([Feature sets](feature-sets.md)) gives a front end its menus and the
breadcrumb, as the requester may read them, so it needs no query of its own for the site's structure.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `navigation.menu` | `GET /api/content/v1/navigation/menu[?rootNodeId=&kind=&classes=&depth=&limit=]` | `navigationMenu` | the tree below a node (the site's root by default), 1 to 4 levels, at most `limit` (50, up to 100) children per level; each item has `nodeId`, `name`, `url`, `classIdentifier`, `hasChildren` and `children` |
| `navigation.breadcrumb` | `GET /api/content/v1/navigation/breadcrumb?nodeId=` | `navigationBreadcrumb` | the path from the site's root to the node |

```bash
curl -s 'https://www.example.com/api/content/v1/navigation/menu?kind=top&depth=2'
curl -s 'https://www.example.com/api/content/v1/navigation/breadcrumb?nodeId=331'
# {"items":[{"nodeId":97,"name":"Fit & Healthy","url":"/","classIdentifier":"ng_landing_page"},
#  {"nodeId":200,"name":"Showcase","url":"/showcase",...},{"nodeId":331,"name":"Test Product","url":"/showcase/test-product",...}]}
```

**Which items.** `kind=top` (default) takes the classes of `menu.ini [MenuContentSettings] TopIdentifierList[]`,
`kind=left` those of `LeftIdentifierList[]`, `kind=all` every class; `classes=` names them instead. Children come in the
order their parent sorts them, hidden nodes as the siteaccess shows them. The root is `content.ini [NodeSettings]
RootNode` of the siteaccess; `url` is the node's address from that root (`/` for the root itself), as the set `seo`
resolves it.

**Who.** Public: every item is one the requester may read; a node they may not read is left out of the menu, an
ancestor they may not read out of the breadcrumb, and a node they may not read answers 404 to the breadcrumb.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=navigation
```

Tests: `tests/tests/kernel/classes/api/expApiNavigationOperationsTest.php` (no database).
