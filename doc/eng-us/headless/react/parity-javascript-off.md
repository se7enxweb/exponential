# Parity: pages without JavaScript

> Exponential React · developer and operations guide · [All pages](README.md)

A React page must be complete before any script runs: content, menus, links and plain form posts all work without
JavaScript, exactly as on media. This is also what search engines and slow phones see first. The JavaScript-off
check loads both sides in a browser with scripts disabled and compares what remains.

## Why it catches things the other checks miss

With JavaScript on, React's hydration and media's scripts change the DOM after the first paint. A difference in the
server HTML can be hidden by a script on one side; without scripts it is visible. Typical findings:

- runtime state written into the server HTML (slider classes such as `swiper-initialized`, `aria-label="1 / 8"`),
  which media's server HTML never carries: the React page then looks different until hydration;
- a menu or panel open on the server that media keeps closed;
- content that only appears after an effect, so the page is incomplete without scripts.

## The check

For each page and width, a browser context is created with `javaScriptEnabled: false` (Playwright), once for media
(with `X-Exp-SSR: off`) and once for React:

1. Load the page and take the DOM the browser built from the server HTML (`document.documentElement.outerHTML`).
2. Compare the two with the normalized DOM tokens, body and head ([DOM diff](parity-dom-diff.md)).
3. Take a full-page screenshot of both and compare the pixels ([Screenshots](parity-screenshots.md)).

The browser parses both sides, so markup the HTML parser repairs (an element re-parented out of a `<p>`) is compared
as the visitor's browser sees it.

## What must work without JavaScript

| Part | Without scripts |
|---|---|
| Content, images, rich text | complete, images with their `src` (lazy loading is an attribute, not a script) |
| Main menu, footer links | plain links |
| Search | the header form posts to `<prefix>/content/search` |
| Forms (forgotten password, sign-in, contact) | plain posts to the kernel |
| Category pager | links to `(page)/N` |
| Load more | the link's own address |
| Cookie banner | hidden on both sides until a script shows it |
| Color mode | the theme the server and the guard chose; the toggle needs scripts on both sides |

## Running it by hand

```bash
# the server HTML of both sides, as a browser without scripts gets it
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/fitness > media.html
curl -s https://www.example.com/react/fitness > react.html
grep -c 'swiper-initialized' media.html react.html     # 0 and 0 when the server markup is plain
```

In a browser: DevTools, command menu, "Disable JavaScript", then reload both addresses.

## Pass rule

The JavaScript-off DOM similarity must reach the gate's DOM threshold, and the screenshots must be within the
screenshot tolerance. A page that is equal with scripts and different without them fails: fix the server render.

## See also

- [The parity gate](parity-gate.md)
- [Interactive parts after hydration](interactive-parts.md)
- [Parity: hydration and console checks](parity-hydration-checks.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
