# The page query: loadPage() step by step

> Exponential React · developer and operations guide · [All pages](README.md)

`loadPage()` in `ssr/src/data.ts` turns a URL alias into everything a content page needs: the node with the fields
of its class, the menus and footer links, the layout, the breadcrumb and the cache tags. This page follows it line by
line, so you can extend it for a new class or read its answers when a page looks wrong.

## The query

`pageQuery()` builds one named query, `ReactMediaPage`, with the menu node ids of `site.config.json` written in:

```graphql
query ReactMediaPage($alias: String!, $siteInfo: String!, $footerLinks: String!) {
  node(urlAlias: $alias) { id name classIdentifier remoteId published location { id pathString }
    ... on ng_article { title main_topic { keyword url } tags { keyword url } authors { name urlAlias }
                       image { alt url(alias: "i1320") } full_intro { html } body { html } }
    ... on ng_category { title full_intro { html } body { html } show_children view_type grid_columns }
    ... on ng_topic { topicIntro: full_intro { html } }
    # ng_news, ng_gallery, ng_blog_post, ng_recipe ...
  }
  siteInfo: content(remoteId: $siteInfo) { ... on ng_site_info { facebook { url } twitter { url } instagram { url } linkedin { url } } }
  footerLinks: content(remoteId: $footerLinks) { mainLocation { children(classes: ["ng_menu_item"], limit: 50) { ... } } }
  m92: node(id: 92) { id name urlAlias }   # one per menu entry
}
```

- `$alias` is the URL alias inside the siteaccess without its view parameters (`parseRequestPath()`); `""` is the
  front page.
- `$siteInfo` and `$footerLinks` are `siteInfoRemoteId` and `footerLinksRemoteId` of `site.config.json`.
- Every class fragment names only the fields media's full view reads. A field the class does not have makes the whole
  query fail (`Cannot query field ...`), so fields that only some installations have go into `pageExtras()`.

## The order of work

| Step | Code | Declines with |
|---|---|---|
| 1. Start the layout and the topics | `fetchLayout(...)`, `TOPICS_QUERY(homeNodeId)` | |
| 2. Wait for the page query | `client.execute(pageQuery(...))` | |
| 3. No node | `whyNoContent()` asks `viewResolve` | an error page, or `no content at the address (...)` |
| 4. Held address | `holdAliases[alias]` | `held back: <reason>` |
| 5. Class switched off | `enabledTypes` | `switched off: <class>` |
| 6. Redirected class | `REDIRECT_TO_ROOT` (`ng_person`) | a 302 to the site root, as media sends |
| 7. Class without component | `FULL_VIEWS`, `LAYOUT_PAGES` | `not ported: <class>` |
| 8. Class extras | `CHILDREN_QUERY`, `GALLERY_QUERY`, `CONTACT_FORM_QUERY` | `contact form: ...` |
| 9. The layout | `await layoutPromise` | `no layout for the page` |
| 10. Unported blocks | `layoutDeclineReason()` | `block not ported: ...` and the collection reasons |
| 11. Breadcrumb, video posters, block links | `loadBreadcrumb()`, `resolveVideoThumbs()`, `resolveBlockLinks()` | |

Steps 3 to 7 run before the layout answer is awaited, so a page that goes to PHP costs no extra wait.

## Extra queries per class

```graphql
query ReactMediaChildren($alias: String!) { node(urlAlias: $alias) {
  children(limit: 12, sortField: PUBLISHED, sortOrder: DESC) { totalCount edges { node { id ... } } } } }
```

`CATEGORY_PAGE_SIZE = 12`, as media's `ng_query('subtree')` pages a category. The children are a query of their own
because of the API's complexity limit, and only when the category shows them (`show_children`).

`ReactMediaGallery` reads up to 50 `image` children by priority with `url(alias: "i1320")`;
`ReactMediaContactForm` reads `formFields(all: true)` ([Content.formFields](form-fields-api.md)).

## pageExtras(): a fuller question with a fallback

```ts
for (const fields of ['teaser_intro { html } sponsored_content_disclosure', 'teaser_intro { html }']) {
  try { const r = await client.execute(`query ReactMediaPageExtras($alias: String!) { node(urlAlias: $alias) { ... on ${cls} { ${fields} } } }`, { alias }); ... }
  catch { /* the next, smaller question */ }
}
```

The pattern to copy for any optional field: ask for the fuller set, fall back to the smaller one, and never let the
missing field fail the page.

## Item fields: ITEM_SELECTION

Layout blocks list content items. `ITEM_SELECTION` holds the fields media's item views read (`overlay`, `standard`,
`listitem`, `line`, `mini`): `classIdentifier name urlAlias location { id }`, and per class the image in four aliases
with width and height (`i480`, `i400`, `i320`, `i160`), intros, authors, dates, video fields. `toItem()` turns an
answer into an `Item`; the image `srcset` is written only when all three widths 320, 400 and 480 are there.

## Shaping the answer

- `toFull()` turns the node into `FullData` (`ssr/src/types.ts`).
- Rich text passes through `html()`, which calls `tocAnchors()` and `localizeHtml()` ([Rich text and links](rich-text-and-links.md)).
- `buildChrome()` turns menus and footer links into the header and footer data.
- The cache tags of every answer are gathered for the page.

## Try it by hand

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"recipes\") { name classIdentifier ... on ng_category { show_children view_type } } }"}'
```

## See also

- [The content API the SSR service uses](api-overview.md)
- [Exponential Layouts through the API](layouts-api.md)
- [view.resolve in the SSR service](view-resolve-in-react.md)
- [Rich text, links and table-of-contents anchors](rich-text-and-links.md)
- [GraphQL API reference](../graphql-reference.md)
