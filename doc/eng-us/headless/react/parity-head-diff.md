# Parity: the head diff

> Exponential React · developer and operations guide · [All pages](README.md)

Search engines, social networks and browsers read the `<head>`. A React page must therefore carry the same title,
description, canonical address, Open Graph and Twitter tags, structured data and stylesheets as media's page of the
same address. The head is compared with the same tokens as the body; this page lists what is in it, where React takes
each value from, and the differences that are known and accepted.

## Running it

`exp:react:parity` reports the head similarity next to the body's for every page:

```bash
./console exp:react:parity --url=https://www.example.com/react/recipes/power-up-smoothie --show=20
# ... body 100.00% (... tokens)  head 100.00%  PASS
```

The pass rule of the command is on the body; a gate also requires the head to be equal, apart from the accepted
differences below. To see the head tokens that differ, compare the two heads by hand:

```bash
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/recipes > media.html
curl -s https://www.example.com/react/recipes > react.html
diff <(sed -n '/<head>/,/<\/head>/p' media.html) <(sed -n '/<head>/,/<\/head>/p' react.html)
```

## What the React head holds, and from where

`Document` in `ssr/src/Document.tsx` writes media's head:

| Element | Value |
|---|---|
| `<title>` | the node's name, then ` - <site name>`; the front page: the name alone |
| `meta name="description"` | `metaDescription()`: the page's intro (`teaser_intro` from `pageExtras()`), else `siteDescription` |
| `og:site_name`, `og:type` | the site name, `website` |
| `og:title`, `og:url`, `og:locale` | the node's name, the page's own address without trailing slash, the language with `_` |
| `og:description`, `twitter:description` | the site description, for every page, as media's head writes it |
| `twitter:card`, `twitter:title` | `summary`, the node's name |
| `link rel="canonical"` | the page in the main siteaccess without this siteaccess's prefix; a module page: the site's front page |
| JSON-LD | the breadcrumb (`breadcrumbJson()`) |
| `link rel="home"`, `index`, `search`, icons | as media writes them |
| stylesheets and head scripts | read from media's own page head by `theme.ts` |
| `csrf-param`, `csrf-token` | only on pages drawn for one signed-in session, as ezformtoken writes them |

Module pages follow media's head for a page without a node (xrowmetadata's `share_metadata()`): the site name as
`og:title`, an empty `og:url` and `og:locale`, no image preload.

## Accepted differences

| Difference | Why |
|---|---|
| position of the `viewport` meta | React 19 hoists some head elements; the content is identical |
| attributes media's scripts add at run time (`role="combobox"`, `aria-controls` on the search field) | when the media side was read after its JavaScript ran; compare the server HTML instead |

Everything else is a defect: a missing `og:` tag, a trailing slash in `og:url`, another description source.

## Fixing a head difference

- A wrong value: find its source in the table and fix the data, not the markup, where possible (for example
  `metaDescription()` for the description).
- A missing element: add it to `Document` in media's position and with media's attribute names.
- A stylesheet difference: the head is read from media's page every five minutes; after a stylesheet change deploy
  with the packer cleared, so both sides link the same packed files.

## See also

- [Parity: the normalized DOM diff](parity-dom-diff.md)
- [The parity gate](parity-gate.md)
- [The document head: title, canonical, Open Graph, JSON-LD](head-and-seo.md)
- [SEO and routing (kernel API)](../seo-and-routing.md)
