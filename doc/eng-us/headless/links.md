# Links

**What this is.** The feature set `links` ([Feature sets](feature-sets.md)) gives an editor's tool what the URL
management (Setup > URL management) shows: the external links of published content, whether the link check found them
broken, when it last looked, and which content uses each one. A front end builds a link report, a dashboard widget
"12 broken links" or a fix-it list from it.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `links.list` | `GET /api/content/v1/links` | `linksList` | links of published content: `total`, `items` (`id`, `url`, `valid`, `lastChecked`, `modified`) |
| `links.get` | `GET /api/content/v1/links/{id}` | `linksGet` | one link with `usages` (published content that links to it) and `hiddenUsages` |
| `links.setValid` | `PATCH /api/content/v1/links/{id}` | `linksSetValid` | marks it valid or invalid, as "Set valid" and "Set invalid" of the URL management |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=links
```

## links.list

| Parameter | What |
|---|---|
| `valid` | `true`: only valid links; `false`: only broken ones |
| `checked` | `never`: links the link check has not seen yet; `checked`: the others |
| `q` | text the address contains, in any case |
| `sort` | `address` (default), `checked` (last checked first), `modified`, `id` |
| `limit`, `offset` | 1 to 200 (default 50); from 0 |

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/links?valid=false&limit=20'
```

```graphql
{ linksList(valid: false, limit: 20) { total items { id url lastChecked } } }
```

```ts
import { linksList, linksGet } from '@exponentialcms/api/links';
const broken = await linksList(client, { valid: false, limit: 20 });
const where = await linksGet(client, { id: broken.items[0].id });
```

## links.get and links.setValid

`usages` lists up to 100 published versions that link to the address, each with `contentId`, `version`, `name`,
`nodeId` and `urlAlias` (the main location), but only content the requester may read; the rest is counted in
`hiddenUsages`, never named. `links.setValid` with `{"valid": false}` or `true` sets the state and the time of the
change; the next run of the link check (`linkcheck.php`, `[LinkCheckSettings]`) may set it again from what it finds.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all three | `url/*` (the URL management module); `links.setValid` also needs an API key's scope `edit` | never (internal) |

The addresses are those of the URL management, which shows every link of the site to whoever may use it; a link in a
field hidden from the API (`graphql.ini HiddenFieldList[]`) is still listed here, because the policy is the same as for
the administration's list. Content names come only with `content/read`.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a parameter outside its schema (with `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | not signed in; no `url/*`; a key without scope `edit` for `links.setValid` |
| 404 | `not_found` | a link id that does not exist; the set is off |

## Settings

None of its own; the link check is configured in `site.ini [LinkCheckSettings]` as before.

## Tests

`tests/tests/kernel/classes/api/expApiLinkOperationsTest.php`: valid descriptors that name their problems, the set
registered and off, only `url/*` and never public, the shape of a link, the list parameters.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
