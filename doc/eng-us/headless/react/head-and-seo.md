# The document head: title, canonical, Open Graph, JSON-LD

> Exponential React · developer and operations guide · [All pages](README.md)

Search engines, link previews and the parity gate all read the `<head>`. `react_media` writes the head media's
pagelayout writes, from the same data: the same title, description, canonical address, Open Graph and Twitter tags,
JSON-LD, icons and stylesheets. This page shows where each value comes from in `ssr/src/server.ts` and
`ssr/src/Document.tsx`, and the rules for module pages.

## The values

| Tag | Content page | Module page (search, basket, sign-in, error ...) |
|---|---|---|
| `<title>` | front page: the node name; any other page: `<node name> - <siteName>` | `<page title> - <siteName>` |
| `meta description` | `metaDescription(teaser intro, siteDescription)` | the site description |
| `link rel="canonical"` | `<EXP_SSR_SITE_URL>/<alias>`: the page in the main siteaccess, without the React prefix | `<EXP_SSR_SITE_URL>/`, the front page, as media writes it |
| `og:title`, `twitter:title` | the node name | `siteName` |
| `og:url` | `<site URL><prefix>/<alias>` without a trailing slash | empty |
| `og:locale` | the language with an underscore (`en_US`) | empty |
| `og:description`, `twitter:description` | `siteDescription` | `siteDescription` |
| `og:site_name`, `og:type`, `twitter:card` | `siteName`, `website`, `summary` | the same |
| `<html lang>` | `language` of `site.config.json` (`en-US`) | the same |

The empty `og:url` and `og:locale` of module pages are media's (xrowmetadata's `share_metadata()` has no node there);
the parity gate compares them as they are.

## metaDescription()

```ts
export function metaDescription(html: string | null, fallback: string): string {
  if (!html) return fallback;
  const text = html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ');
  if (text.trim() === '') return fallback;
  return text.length > 160 ? `${text.slice(0, 157).trim()}...` : text;
}
```

The input is the page's `teaser_intro` (read by `pageExtras()`); the fallback is `siteDescription` of
`site.config.json` (`MetaDataArray[description]` of `site.ini`, written by `exp:react:config`).

## JSON-LD

One `<script type="application/ld+json">` with a `@graph`:

```json
{"@context":"https://schema.org","@graph":[
  {"@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","name":"<siteName>","item":"<canonical>","position":1}]},
  {"@type":"WebPage","url":"<site URL>","license":"https://www.gnu.org/licenses/old-licenses/gpl-2.0.html"}]}
```

A module page has an empty `BreadcrumbList` and a `WebPage` without `url`; the sitemap and the tag cloud are views of a
node and keep the node's breadcrumb. The JSON is written with `jsonForScript()`, which escapes `<`, `>`, `&`, U+2028
and U+2029.

## The rest of the head, in order

- On session pages of a signed-in visitor: `<meta name="csrf-param">` and `<meta name="csrf-token">` with the
  session's form token (from `accountForms { profile { formToken formTokenField } }`), as ezformtoken writes them.
- `meta charset`, `title`, `meta generator` ("Exponential powered by 7x"), `viewport`, `theme-color`, `description`.
- Open Graph, Twitter, `link rel="license"`, Dublin Core license, JSON-LD.
- `canonical`, `home`, `index`, `search` (`<prefix>/content/search`).
- Icons from `/extension/sevenx_themes_media/design/media/images/favicon`.
- media's head scripts (the color mode guard) and media's stylesheets, read from media's own page head
  ([media's page head](media-head.md)).

## Status codes and redirects

The head is only half of SEO parity. The service also sends media's status codes: 404 for the error pages of kernel
errors 20 and 3 ([Kernel errors](kernel-errors-and-error-pages.md)), and the 302 media's `redirect_to_site_root()`
sends for classes without a public full view (`ng_person`), with `eZHTTPTool::redirect()`'s body.

## Checking the head

The head diff of the parity gate compares the two heads as normalized tokens: elements, significant attributes
(`content`, `property`, `rel`, `href` ...) and text, with signed image addresses and packed stylesheet names
normalized. `exp:react:parity` prints the head similarity next to the body's:

```bash
./console exp:react:parity --url=https://www.example.com/react/recipes --ssr=http://127.0.0.1:7390 --show=20
curl -s https://www.example.com/react/recipes | grep -E '<title>|rel="canonical"|og:url'
```

Known harmless differences: React 19 places `viewport` differently in the head, so compare tokens, not lines.

## See also

- [Parity: the head diff](parity-head-diff.md)
- [Reading media's page head](media-head.md)
- [site.config.json and exp:react:config](site-config-json.md)
- [Rich text, links and table-of-contents anchors](rich-text-and-links.md)
- [SEO and routing (kernel reference)](../seo-and-routing.md)
