# Rich text, links and table-of-contents anchors

> Exponential React · developer and operations guide · [All pages](README.md)

Rich text arrives from the API as HTML made by the kernel's own renderer. Before `react_media` writes it into a page,
two small transformations make it identical to what the PHP media design writes: links stay inside the React
siteaccess, and the anchors of the table of contents are numbered as media numbers them. Links in layout blocks follow
the rules of media's link parameter. This page explains the helpers in `ssr/src/lib.ts` and the safety rules.

## Where rich text comes from

The page query asks the `html` of each rich text field, for example `full_intro { html } body { html }`, and
`teaser_intro { html }` for item views. `html()` in `ssr/src/data.ts` passes every one of them through both helpers:

```ts
function html(v: unknown, config: ServiceConfig): string | null {
  const h = str(v);
  return h === null ? null : localizeHtml(tocAnchors(h), config.siteUrl, config.prefix, getSiteConfig().siteaccesses ?? []);
}
```

The contact form reads `xml` instead and strips the tags (`stripTags()`), because media prints those fields as
`$attribute.data_text|strip_tags`.

## localizeHtml(): links inside the siteaccess

The API renders links for the site's main address. `localizeHtml(html, origin, prefix, siteaccesses)` rewrites every
`href` and `src` that points into the site:

| Address in the HTML | Written as |
|---|---|
| `https://www.example.com/fitness` or `/fitness` | `/react/fitness` |
| `/` | `/react` |
| `/var/...`, `/extension/...`, `/design/...`, `/share/...` | unchanged (files) |
| `/react/...` (already inside the prefix) | unchanged |
| `/<other siteaccess>/...` (a name in `site.config.json` `siteaccesses`) | unchanged |
| `//cdn.example.org/...`, `https://other.example.org/...` | unchanged |

The list `siteaccesses` is written by `exp:react:config` from `[SiteAccessSettings] AvailableSiteAccessList`, so a
link a writer made to another siteaccess keeps pointing there.

## tocAnchors(): media's anchor numbers

The kernel's rich text renderer names header anchors `eztoc<n>`. Rendering a second copy in the same request can
number them on (`eztoc1508_0_1` instead of `eztoc0_1`). `tocAnchors()` writes them as a fresh render does:

```ts
export function tocAnchors(h: string): string {
  return h.replace(/(\b(?:name|id)="|href="#)eztoc\d+_(?=\d)/g, '$1eztoc');
}
```

It touches only `name=`, `id=` and `href="#..."` attributes. Since PR 481 the kernel numbers its header anchors
from 1 on every render; the helper keeps pages right on any kernel.

## Inserting the HTML

The HTML is inserted with `dangerouslySetInnerHTML` (the `Html` component of `ssr/src/content/full.tsx`). That is
safe for this source only: it is the kernel's own renderer output. Never pass visitor input or HTML of another origin
through the same component. React does not compare the inner HTML of such an element during hydration, but the string
is the same on both sides because it comes from the same JSON (`exp-react-data`).

## Links of layout blocks: linkHref()

Button blocks and title blocks with `use_link` carry a link parameter. `blockLink()` reads it, `linkHref()` writes the
address as media's `expLayoutsLinkParameter::href()` followed by `|ezurl` does:

| Link | Result |
|---|---|
| type `email` | `mailto:<address>` |
| type `phone` | `tel:<number>` |
| `exp-remote-location://<remote id>`, `ezlocation://<node id>` | the node's URL alias inside the prefix, or `''` when it names nothing |
| a URL with a scheme or `//` | as given |
| a path | inside the prefix (`siteHref()`) |
| a suffix (`#part`, `?x=1`) | appended |
| `javascript:`, `vbscript:`, `data:` | `''`: no link at all |

```ts
return /^\s*(?:javascript|vbscript|data):/i.test(href) ? '' : href;
```

`resolveBlockLinks()` looks up all referenced nodes of a page in one query and stores the result in the block
parameter `link:href`.

## Dates and other text

`formatDate()` turns `2018-08-22T01:49:00-07:00` into `{ iso: '2018-08-22', text: '22 Aug 2018' }` in the site's own
time zone (the offset given), never with `toLocaleString()`, so the server and the browser write the same text.

## Tests

`ssr/test/lib.test.mjs` covers `localizeHtml`, `tocAnchors`, `linkHref` and the block link helpers; run
`npm test` in `ssr/` (it builds first and tests `dist/lib.js`).

## See also

- [The page query](graphql-page-query.md)
- [The document head](head-and-seo.md)
- [Hydration mismatches](hydration-mismatches.md)
- [Security model](security-model.md)
- [Exponential Layouts through the API](layouts-api.md)
