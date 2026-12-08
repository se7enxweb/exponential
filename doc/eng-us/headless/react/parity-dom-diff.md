# Parity: the normalized DOM diff

> Exponential React · developer and operations guide · [All pages](README.md)

The first check of every gate compares the two documents of an address as structure, not as bytes: both are reduced to
a list of tokens and the share of matching tokens is the similarity. The console command `exp:react:parity` of the
extension does it; this page explains how the tokens are made and how to read the report.

## The command

```bash
./console exp:react:parity --url=https://www.example.com/react/ --url=https://www.example.com/react/recipes
./console exp:react:parity --url=https://www.example.com/react/recipes --ssr=http://127.0.0.1:7390 --min=99 --show=20
./console exp:react:parity --url=https://www.example.com/react/ --json > parity.json
```

| Option | Meaning |
|---|---|
| `--url` | a page of the React siteaccess (repeat for several) |
| `--ssr` | the origin of an SSR service, to fetch the React page from it directly |
| `--min` | the lowest body similarity that passes, in percent (default 100) |
| `--show` | how many differing tokens to list per page (default 10) |
| `--json` | the report as JSON |
| `--screens` | also compare screenshots into this folder ([Screenshots](parity-screenshots.md)) |

The PHP side is fetched with `X-Exp-SSR: off` and the user agent `exp-react-parity`. A page passes when both status
codes are equal and the body similarity reaches `--min`; the exit code is 1 when a page fails.

## The tokens

`expReactParityDom::tokens()` (`classes/expreactparitydom.php`) parses each document with `DOMDocument` and walks
`<body>` (or `<head>`):

- **text**: each text node, whitespace collapsed, as `#<text>`; empty ones are skipped;
- **elements**: `<tag attr=value ...>` and `</tag>`, attributes sorted by name;
- **scripts, styles, SVG**: one token each (`<script <src>>`), their bodies never compared.

Only significant attributes count: `id`, `class`, `href`, `src`, `alt`, `title`, `rel`, `type`, `name`, `role`, `for`,
`aria-label`, `aria-controls`, `aria-hidden`, `width`, `height`, `datetime`, `target`, `hidden`, `action`, `method`,
`placeholder`, `content`, `property`, `lang`, `sizes`, `loading`, and every `data-*`.

Normalized away, because it may differ without changing the page:

| Difference | Normalization |
|---|---|
| attribute order, class order | sorted |
| the origin of an address | `https://host` stripped from `href`, `src`, `content` |
| a signed on-demand image alias address | `/content/image/<token>/` becomes `/var/IMG/` |
| a stored image variation path | `/var/.../storage/images/.../<file>` becomes `/var/IMG/<file>` |
| the packer's file names | `/var/<site>/cache/public/stylesheets/<hash>_<n>` becomes `/var/PACKED/stylesheets` |
| `hidden="hidden"` and `hidden=""` | equal |

## The similarity

`expReactParityDom::compare()` counts the matching tokens of the two lists in order (longest common subsequence) and
relates them to both lists: `similarity = 2 * matching / (a + b)`, in percent with two decimals. One element in the
wrong place costs its tokens, not the whole page.

## Reading the report

```text
https://www.example.com/react/recipes  media 200 / react 200 (react-ssr)  body 100.00% (4211/4211 tokens)  head 100.00%  PASS
https://www.example.com/react/  media 200 / react 200 (react-ssr)  body 98.25% (...)  head 98.10%  FAIL
    only in media: <a class=main-topic href=/react/fitness>
FAIL: 1/2 pages at or above 99 %
```

`only in media:` lists tokens of the media page that the React page does not have at all (up to `--show`); start
with the first one. `(php-fallback)` in the render column means the React side was not React at all.

## The same method in a browser

The live DOM after JavaScript can be compared the same way: take each side's `document.documentElement.outerHTML`
from the browser, remove the scripts, and tokenize both with the same rules. That is how the gate compares the DOM
after Load more clicks and with JavaScript off.

## Typical differences and their causes

| Token only in one side | Usual cause |
|---|---|
| runtime classes (`swiper-initialized`) on the React side | state written on the server; move it into an effect |
| an `srcset`/`sizes` difference | the item image's alias set differs from media's template |
| an anchor id (`eztoc...`) | rich text table-of-contents numbering |
| a link with another address | a link built without `aliasHref()` or `siteHref()` |

## See also

- [The parity gate](parity-gate.md)
- [Parity: the head diff](parity-head-diff.md)
- [Parity: pages without JavaScript](parity-javascript-off.md)
- [Parity in CI](parity-ci-workflow.md)
