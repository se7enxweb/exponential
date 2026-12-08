# Layouts: pages of Exponential Layouts over the API

**What this is.** How a headless front end reads the pages built with Exponential Layouts (the page builder:
explayouts) and, optionally, edits them in place: the published layout of a page with its zones and blocks, shared
layouts and linked zones, cache tags, and the opt-in layout editor (drafts, block changes, publish, previews). Every
field named here is in the GraphQL API at `/api/graphql`; the [GraphQL API reference](graphql-reference.md#tags-layouts-migrations-and-the-website-sidebar)
lists them with the rest of the schema, and [the GraphQL feature page](../features/6.0/graphql.md#changing-layouts-drafts-blocks-publish)
has every rule of the editor.

**When to use it.** Your site's pages are made with Exponential Layouts and you render them in your own front end,
or you build a live editor that changes a page where it is shown.

**A first request** (anonymous; the front page's layout):

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' \
  -d '{"query":"{ layout(urlAlias: \"\") { id name zones { identifier blocks { definition viewType items { name url } } } } }"}'
```

`layout` is `null` when no rule of Exponential Layouts gives the page a layout. The fields exist only while explayouts
is active in the siteaccess.

## Reading a layout

| Field | Arguments | What |
|---|---|---|
| `layout` | exactly one of `id`, `identifier`, `urlAlias` | the published layout: `id`, `identifier`, `name`, `zones`, `zone(identifier:)` |
| `Location.layout` | | the layout the rules give the page of that location |
| `LayoutZone` | | `identifier`, `linkedLayoutId`, `linkedZone`, `sourceLayoutId`, `sourceZone`, `blocks` |
| `LayoutBlock` | | `id`, `uuid`, `definition`, `viewType`, `itemViewType`, `name`, `position`, `placeholder`, `parameters { name value }`, `parameter(name:)`, `collectionType` (`manual`, `dynamic` or `null`), `totalCount`, `items`, `children` |

- **Shared layouts and linked zones.** A zone linked to a zone of a shared layout (a header, a footer) shows that
  zone's blocks. `sourceLayoutId` and `sourceZone` name the end of the link chain; a zone of its own names its own
  layout and itself.
- **Block identity.** A block's `uuid` stays the same in the draft and after the publish; its `id` changes with every
  copy. Key your components by `uuid`.
- **Items.** `items` lists the content of a block's collection, as `Content` (ask for the fields your component
  needs): the content placed by hand (within the collection's stored offset and limit, as the page shows it), or the result of a dynamic collection's query as the classic page renders it;
  `collectionType` says which kind a block has. For `layout(urlAlias:)` and `Location.layout` a dynamic collection runs for that page, so a list of the page's own children, a list without the page itself and the content of the page's topic answer as on the page; `layout(id:)` and `layout(identifier:)` name no page. `totalCount` is the number of items of the whole collection (all results of a dynamic collection's query, `items` being one page of them), for paging; null for a block without a collection.
- **Rendering.** The API gives data: map `definition` (and `viewType`) to your own components, and keep a fallback
  for definitions you do not know.

```graphql
query LayoutPage($alias: String!) {
  layout(urlAlias: $alias) {
    id name
    zones {
      identifier sourceLayoutId
      blocks {
        uuid definition viewType name
        parameters { name value }
        items { name url ... on ng_article { title } }
        children { uuid definition }
      }
    }
  }
}
```

## Cache tags

An answer with a published layout names the purge tag `lay<id>` of that layout and of every shared layout it shows,
beside the content tags of the items (`c<object>`, `l<node>` ...). With the layout editor switched on, a publish writes
the event `layout.publish` to the event journal, so a webhook or a subscription that asks for it can purge `lay<id>`
([Cache tags and invalidation](caching.md), [Events, webhooks and subscriptions](events-and-webhooks.md)). Without the
layout editor switched on, no `layout.publish` event is written: keep layout answers for a short time, or purge
`ez-all` after a layout change.

## The layout editor over the API (opt-in)

Off by default. Switch it on per siteaccess, and also in the siteaccess where layouts are published (the
administration's), so the publish notes `layout.publish` there:

```bash
./console exp:graphql:enable --layout-editor --apply                      # every siteaccess
./console exp:graphql:enable --layout-editor --siteaccess=site --apply    # one
```

This sets `graphql.ini [GraphQLSettings] LayoutEditor=enabled` and needs explayouts_core. Switched off, the fields
below and the event kind `layout.publish` are not in the schema (a query of them is `VALIDATION`). Every one needs the
policy `explayouts_ui_api/edit` (`FORBIDDEN` without it); the mutations follow the rules of every mutation (`POST`,
signed in, the scope `graphql:write` for an API key, the form token for a session, the audit).

| Field | Does |
|---|---|
| `layoutDraft(id \| identifier)` | the draft of a layout (`LayoutDraft`: the fields of `Layout` and `publishedId`), or null |
| `createLayoutDraft(id \| identifier)` | makes the draft from the published layout, or returns the one there is (`LayoutDraftPayload`) |
| `updateLayoutBlock(layoutId, blockId \| uuid, parameters, viewType, itemViewType, name)` | changes a block of the draft; a null parameter value removes it |
| `publishLayout(id)` | publishes the draft; notes `layout.publish` |
| `discardLayoutDraft(id)` | removes the draft |
| `createLayoutPreviewToken(layoutId, contents, ttl)` | a token (prefix `expl1`) for `layoutPreview`, naming up to 50 content versions the user may read |
| `layoutPreview(token, language)` | the draft (else the published layout) with those content versions; no sign-in needed, never for a shared cache |

A block of a linked zone belongs to the shared layout and is refused here (`FORBIDDEN`): change it in the draft of the
shared layout. A view type the block definition does not list, a bad parameter name, more than 100 parameters or a
value over 64 KiB are `BAD_USER_INPUT`.

```graphql
mutation { createLayoutDraft(identifier: "home") { status layout { id publishedId } } }
mutation {
  updateLayoutBlock(layoutId: 29, uuid: "9f0c2f4e-5b1a-4d43-8a43-1f0b8f1c1e2a",
                    parameters: [{ name: "title", value: "Spring" }]) { status block { uuid parameters { name value } } }
}
mutation { publishLayout(id: 29) { status published { id } } }
```

An installation that updates explayouts to 1.4.58 runs that release's database update and
`php bin/php/ezexec.php extension/explayouts/bin/php/backfill_block_uuids.php` once, so the blocks of existing drafts
get the uuids of the blocks they were copied from.

## With the TypeScript SDK

`@exponentialcms/layouts` (available on npm as `@exponentialcms/layouts`) reads a layout, maps blocks to your
components in React, Vue, Svelte or Astro with a fallback, follows zone links, returns the cache tags, and with
`@exponentialcms/layouts/edit` drives the live editor over the mutations above:

```sh
npm install @exponentialcms/layouts @exponentialcms/client @exponentialcms/query
```

```ts
import { createClient } from '@exponentialcms/client';
import { createBlockRegistry, fetchLayout } from '@exponentialcms/layouts';

const client = createClient({ url: 'https://www.example.com', siteaccess: 'site' });
const { layout, cacheTags } = await fetchLayout(client, { urlAlias: '' }, { items: 'name url' });
```

See [The TypeScript SDK](typescript-sdk.md) and the package's README.

## Other ways in

- The services bridge exposes the `explayout` server functions of expservices as typed operations when a site
  allows them ([The services bridge](services-bridge.md)).
- The classic page of a location renders the layout with the site's templates; nothing here changes it.

## Related pages

- [GraphQL API reference](graphql-reference.md) · [Cookbook, "Pages of the page builder"](cookbook.md#12-pages-of-the-page-builder-layouts)
- [Authentication](authentication.md#roles-and-policies-you-need) · [Operations, "Switching the API on"](operations.md#switching-the-api-on)
