# Parity: hydration and console checks

> Exponential React · developer and operations guide · [All pages](README.md)

A React page that looks right can still be broken in the browser: hydration may have failed, a component may throw,
a control may not respond. This check loads the React page in a real browser, collects every warning and error, proves
that React took over the page, and works the header's controls on a phone-sized screen.

## What is collected

For the React side of every case (width and color scheme):

| Source | Kept |
|---|---|
| `console` messages | type `error` and `warning`, and every message mentioning hydration |
| `pageerror` | uncaught exceptions |
| `react_media: hydration ...` | the recoverable hydration errors `client.tsx` logs through `onRecoverableError` |

Media's own console errors are collected too, so the gate can tell a new error from one media already has. The pass
rule is: no error on the React side that media does not have, and no hydration warning at all.

## Is the page hydrated?

React marks the DOM nodes it manages with internal properties. The check asks the browser whether the main menu
button carries one:

```js
() => { const b = document.querySelector('.mainnav-toggle'); return !!b && Object.keys(b).some(k => k.startsWith('__react')); }
```

`false` means the bundle did not load or hydration gave up: look at `GET /_ssr/health` (`client: true` when the
browser bundle is present) and at the network panel for `<prefix>/_ssr/assets/*.js`.

## The controls at 375 px

At the phone width, the check operates the header on both sides and compares the result:

1. the **menu** button opens the main navigation (`mainnav-active`) and closes it again;
2. the **search** toggle opens the search box (`searchbox-active`, `aria-expanded="true"`) and focuses the field;
   typing a word sends the suggestion request on both sides;
3. the **theme** toggle steps the color mode (`data-exp-theme`, `data-exp-theme-choice`).

## Load more, round by round

On pages with paged collections, every visible Load more link is clicked once per round, for two rounds. After each
round, the item count of every `ajax-collection` (list items, grid columns) is compared between the two sides, and the
body DOM (scripts removed) is compared with the DOM tokens; the gates use a floor of 99.7 % for that DOM.

## Doing it by hand

```bash
curl -s http://127.0.0.1:7390/_ssr/health        # "client": true
```

Then open the page with the console open, reload with the cache disabled and look for `react_media: hydration`. In
the Elements panel, select the menu button and check its properties for a `__reactFiber...` key.

## Common causes

| Finding | Cause | Fix |
|---|---|---|
| `react_media: hydration` | the first client render differs from the server's | move browser reads into `useEffect` ([Hydration mismatches](hydration-mismatches.md)) |
| not hydrated, no errors | the bundle did not load: `<prefix>/_ssr/assets/` not routed to the service | route the assets to Node |
| error only on React | a component throws in an effect or handler | fix the component; test the handler |
| an error on both sides | media's own; record it, it is not a React defect | report it for media |

## See also

- [Interactive parts after hydration](interactive-parts.md)
- [Hydration mismatches](hydration-mismatches.md)
- [The parity gate](parity-gate.md)
- [Parity: screenshots](parity-screenshots.md)
