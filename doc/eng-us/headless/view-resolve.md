# View resolve: what the design renders for an address

**What this is.** The feature set `view` ([Feature sets](feature-sets.md)) tells a front end what the site's own
design does with an address: which location it shows, in which view mode, which template override of `override.ini`
`content/view` picks for it, and which view parameters the address carries. A front end that copies a design (a React
or Node copy of the `media` design, say) asks it for every request and renders the component that stands for that
override, so it follows the same rules the PHP design follows without reading `override.ini` itself.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `view.resolve` | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` | `viewResolve` | everybody | routing as `seo.resolve` (content, redirect, module, forbidden, notFound); for content the location, the view mode, the override and the template file, the view parameters |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php, or settings/siteaccess/<name>/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view
```

Clear the INI cache and the GraphQL caches afterwards (`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`,
`--clear-id=graphql`). The content API must be on (`rest.ini [ContentApiSettings] Enabled`).

## Which siteaccess answers

The answer is made in the siteaccess the request runs in, as every request of the contract: the one its host or path
matches, or the one the header `X-Siteaccess` names. Its URL aliases, its `override.ini`, its design list
(`[DesignSettings]` SiteDesign, AdditionalSiteDesignList, StandardDesign and the design extensions) and its
`ShowHiddenNodes` decide the answer, never those of another siteaccess. `siteaccess` in the answer names it.

```bash
curl -s -H 'X-Siteaccess: media' 'https://www.example.com/api/content/v1/view/resolve?path=/Fit-Healthy/(offset)/10'
```

The siteaccess must be switched on for the set (`EnabledSetList[]=view` in its settings) and, with a key limited to
siteaccesses, be one of the key's.

## The answer

An example (ids and dates for illustration):

```json
{"path":"/Fit-Healthy","kind":"content","status":200,"location":null,"siteaccess":"media",
 "node":{"id":556,"contentId":778,"remoteId":"9a1c5e0b7d3f4e2a8b6c0d1e2f3a4b5c","name":"Fit & Healthy",
         "classIdentifier":"frontpage","parentNodeId":2,"depth":2,"urlAlias":"/Fit-Healthy","languageCode":"eng-US",
         "mainNodeId":556,"modified":"2026-11-30T10:12:44+00:00"},
 "viewMode":"full",
 "override":{"block":"full_frontpage","source":"node/view/full.tpl","matchFile":"full/frontpage.tpl",
             "file":"extension/sevenx_themes_media/design/media/override/templates/full/frontpage.tpl",
             "design":"media","conditions":{"class_identifier":"frontpage"}},
 "template":{"source":"node/view/full.tpl",
             "file":"extension/sevenx_themes_media/design/media/override/templates/full/frontpage.tpl",
             "design":"media","overridden":true},
 "viewParameters":{"offset":10}}
```

| Field | Meaning |
|---|---|
| `path` | the address asked for, normalized, **without** its view parameters (for `nodeId`: the location's address) |
| `kind`, `status`, `location` | as `seo.resolve`: `content` 200, `redirect` 301/302/303/307/308 with its target, `module` 200, `forbidden` 403, `notFound` 404 |
| `kernelError` | the kernel error the site shows for the address, so a front end can draw the same error page: `1` access denied (`forbidden`), `3` not available (no such location), `20` module not found (nothing at the address; the site's page names the first part of the address); `null` for content, redirects, modules, and a hidden location or one of a class the contract does not show |
| `siteaccess` | the siteaccess the answer was made in |
| `node` | content only: node id, content id, remote id, name, class, parent node, depth, `urlAlias` (inside the siteaccess), language, main node, last change (ISO 8601) |
| `viewMode` | `full` unless `viewMode=` asks for another (`line`, `embed` ...); a system address `content/view/line/12` names its own |
| `override` | content only: the block of `override.ini` that `content/view` picks for `node/view/<viewMode>.tpl` (`block` is the block name), its `MatchFile`, the file found and the design it was found in, its `Match[]` conditions; `null` when the template itself is used |
| `template` | content only: the file `content/view` renders: the override's, else `node/view/<viewMode>.tpl` of the first design that has it (`overridden` says which); `file` is `null` when no design has the template |
| `viewParameters` | the view parameters of the address, `/(offset)/10/(tag)/news` as `{"offset":10,"tag":"news"}` (`offset` a number, the others strings; none when `template.ini [ControlSettings] AllowUserVariables=false`) |

File paths are from the installation root. A redirect that leads to an address of the site keeps the view parameters,
as the web kernel does for a moved alias (`/old/(offset)/10` to `/new/(offset)/10`).

## How the override is found

Nothing is guessed: the operation uses the kernel's own code.

1. The design keys of the location are those `content/view` gives its templates
   (`eZNodeviewfunctions::nodeViewKeys()`): `object`, `node`, `parent_node`, `class`, `class_identifier`,
   `view_offset`, `viewmode`, `remote_id`, `node_remote_id`, `navigation_part_identifier`, `depth`, `url_alias`,
   `class_group`, `state`, `state_identifier`, `section`, `section_identifier`, `parent_node_remote_id`,
   `parent_object_remote_id`, `parent_class`, `parent_class_identifier`, and `layout` (empty).
2. The overrides of `node/view/<viewMode>.tpl` come from `eZTemplateDesignResource::overrideArray()` of the
   siteaccess (its `override.ini` in `Priority` order and its designs).
3. `eZTemplateDesignResource::matchingOverride()` picks the rule, the same function the template engine uses when it
   loads the template: the first rule whose `Match[]` conditions all hold (`url_alias` is a prefix, a subtree; a list
   key such as `state` or `class_group` contains the value), else the last rule without conditions, else none.

An override that the template engine would only find through keys a template sets while it renders (an `{include}`
with its own keys, `{set-block}`) is not the node view's and is not reported.

## Routing a front end

```ts
const r = await api.viewResolve({ path: url.pathname });
if (r.kind === 'redirect') return Response.redirect(new URL(r.location!, url), r.status);
if (r.kind === 'forbidden') return signIn(403);
if (r.kind === 'notFound') return notFound();
if (r.kind === 'module') return proxyToSite(url);
const Component = components[r.override?.block ?? `node/view/${r.viewMode}`];
return render(Component, { node: r.node, viewParameters: r.viewParameters });
```

`nodeId=` resolves a location without its address (an embed, a line view of a list):
`GET /api/content/v1/view/resolve?nodeId=101&viewMode=line`.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| `view.resolve` | public; content by `content/read`, the classes the contract shows, and `ShowHiddenNodes` of the siteaccess | yes |

A location the requester may not read is `kind: forbidden`, `status: 403`, with no node, as the site answers it (403
and its sign-in page): the answer says only that the address needs another account, which the site's own 403 page
says too. A location of a class the contract does not show, or hidden where the siteaccess does not show hidden
locations, is `kind: notFound`, `status: 404`, with no node, so a front end never learns of hidden content.

## Errors

| HTTP | `code` | When |
|---|---|---|
| 422 | `invalid` | neither `path` nor `nodeId`; a view mode that is not `[a-z][a-z0-9_]*` |
| 404 | `not_found` | the set is off |

`view.resolve` itself answers 200 with `kind: notFound` and `status: 404`: the route's own answer is data.

## Caching

The answer carries the cache tags `exp-routing` and `exp-content-<contentId>`; anonymous answers may be kept by a
shared cache for `[ContentApiSettings] AnonymousMaxAge` seconds. A change of `override.ini` or of a design is seen
after the INI cache is cleared. Reading the override list scans the template directories of the siteaccess's designs
once per process.

## Tests

`tests/tests/kernel/classes/api/expApiViewOperationsTest.php`: the descriptor, public and off by default, view
parameters, redirects keeping them, the override matching (first match, every condition, url_alias prefix, list keys,
rules without conditions), the reported override, template and design, answers fitting the schema.

## Related pages

- [SEO and routing](seo-and-routing.md)
- [Feature sets: operations on the contract](feature-sets.md)
- [Multi-site](multi-site.md)
