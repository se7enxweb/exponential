# URL aliases and wildcards

**What this is.** The feature set `urlaliases` ([Feature sets](feature-sets.md)) reads and manages the addresses of the
site as the URL alias pages of the administration do: the generated address of a node in each language, its custom
aliases (add, remove), and the URL wildcards (list, create, remove). Every change runs through the code of those pages:
the same cleanup of the text, the same caches cleared, the same audit event `content.urlalias.change`. For redirects of
old addresses see [SEO and routing](seo-and-routing.md) (`seo.redirects`); to see where an address leads, `seo.resolve`.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `urlaliases.node` | `GET /api/content/v1/urlaliases/nodes/{nodeId}` | `urlaliasesNode` | `names` (the generated address per language) and the custom `aliases` (`key`, `path`, `language`, `redirects`), paged |
| `urlaliases.node.add` | `POST /api/content/v1/urlaliases/nodes/{nodeId}/aliases` | `urlaliasesNodeAdd` | adds a custom alias: `alias`, `language` (a locale), `atRoot`, `redirects` |
| `urlaliases.node.remove` | `DELETE /api/content/v1/urlaliases/nodes/{nodeId}/aliases/{key}` | `urlaliasesNodeRemove` | removes one custom alias of that node |
| `urlaliases.wildcards` | `GET /api/content/v1/urlaliases/wildcards` | `urlaliasesWildcards` | wildcards by text (`q`) and `kind` (`all`, `redirect`, `direct`), paged |
| `urlaliases.wildcards.add` | `POST /api/content/v1/urlaliases/wildcards` | `urlaliasesWildcardsAdd` | creates a wildcard: `source` (`*` is any text), `destination` (`{n}` is the n-th `*`), `redirect` |
| `urlaliases.wildcards.remove` | `DELETE /api/content/v1/urlaliases/wildcards/{id}` | `urlaliasesWildcardsRemove` | removes one wildcard |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=urlaliases
```

## Examples

```bash
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"alias":"Summer sale","language":"eng-US","atRoot":true}' https://www.example.com/api/content/v1/urlaliases/nodes/60/aliases
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"source":"old-shop/*","destination":"shop/{1}","redirect":true}' https://www.example.com/api/content/v1/urlaliases/wildcards
```

```graphql
{ urlaliasesNode(nodeId: 60) { names { path language } total aliases { key path language redirects } } }
```

```ts
import { urlaliasesNode, urlaliasesNodeRemove } from '@exponentialcms/api/urlaliases';
const { aliases } = await urlaliasesNode(client, { nodeId: 60 });
await urlaliasesNodeRemove(client, { nodeId: 60, key: aliases[0].key });
```

The text of a new alias is cleaned up as on the page (`Summer Sale Ünïcode` becomes `summer-sale-uenicode` with the
default transformation); `path` answers the stored text and `cleanedFrom` the text asked for when they differ. Without
`atRoot` the alias is placed below the node's parent, as on the page. `redirects: true` makes the alias redirect to the
node's address instead of showing the node there. A custom alias is named by its `key`
(`<parent>.<text md5>.<locale>`, the value of the page's checkboxes); only a key of that node's own custom aliases is
removed. "Remove all" (aliases or wildcards) is not offered: it stays a button of the administration. A wildcard with a
`{n}` that has no n-th `*` in the pattern is refused before anything is stored, as on the page.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all six | `content/urltranslator`; the changes need an API key with the scope `edit`; a node must be readable by the requester | never (internal) |

## Events

None on the event feed; every change writes the audit event `content.urlalias.change` (see [Analytics and audit](analytics-and-audit.md)).

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter outside its schema; an alias, pattern or destination that is empty after trimming |
| 400 | `invalid_language` | the locale is not a language of the installation |
| 400 | `invalid_placeholder` | the destination uses `{n}` but the pattern has fewer `*` |
| 401 / 403 | `unauthorized` / `forbidden` / `insufficient_scope` | not signed in; no `content/urltranslator`; a key without `edit` changes |
| 404 | `not_found` | a node that does not exist or may not be read; a key that is not a custom alias of the node; a wildcard id that does not exist; the set is off |
| 409 | `alias_taken` / `wildcard_exists` | the address is used by another node or module; there is a wildcard for the pattern already |

## Tests

`tests/tests/kernel/classes/api/expApiUrlAliasOperationsTest.php`: valid descriptors that name their problems, the set
registered and off, only `content/urltranslator` and never public, the wildcard shape, every answer of the pages mapped to
a problem or success, the page's own placeholder check. `expUrlAdminPagesTest` covers the pages, whose actions are now
the shared functions `Urlalias::addAlias()`, `removeAliases()`, `audit()` and `UrlaliasWildcard::createWildcard()`,
`removeWildcards()`, `audit()`.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [SEO and routing](seo-and-routing.md)
