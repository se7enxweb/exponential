# Interactive parts after hydration

> Exponential React · developer and operations guide · [All pages](README.md)

Media's pages get their behavior from jQuery and plugin scripts at the end of the page. `react_media` does not load
those scripts: the same behavior is written in React, starts after hydration, and must leave the same DOM as media's
scripts after the same clicks. Without JavaScript both designs show the same complete page.

## How hydration starts

The document ends with the data it was rendered from and the browser bundle:

```html
<script type="application/json" id="exp-react-data">{"doc":{...},"page":{...}}</script>
<script type="module" src="/react/_ssr/assets/client-<hash>.js"></script>
```

`ssr/src/client.tsx` reads `exp-react-data` and calls `hydrateRoot(document, <Document doc page />)`, with
`onRecoverableError` logging `react_media: hydration <error>`. The JSON is written by `jsonForScript()`, which escapes
`<`, `>`, `&`, U+2028 and U+2029.

## The parts

| Part | Component | media's script | Behavior |
|---|---|---|---|
| Main menu | `Header` (`mainnav-toggle`) | the header script | opens and closes the menu (`mainnav-active`), closes on an outside click |
| Search box | `SearchBox` (`searchbox-toggle`) | the header script | opens the search (`searchbox-active`), `aria-expanded`, focus; type-ahead through media's `search_suggest.js` |
| Color mode | `ColorMode` (`exp-theme-toggle`) | `exp-color-mode.js` | steps light, dark, darker, system; stores `exp-media-theme` in localStorage and the `exp_media_theme` cookie; sets `data-exp-theme` and `data-exp-theme-choice` |
| User menu | `Header` | the header script | opens the signed-in user's menu |
| Cookie banner | `CookieControl` | `exp-cookie-consent.js` | same cookie `ng-cc-consent`, same values; starts closed, opens after mount |
| Sushi bar | `SushiBar` | Swiper (`index-noncritical.js`) | slides per view 1.2, 2.2 from 767 px, 3 from 1199 px |
| Gallery | `GallerySwiper` | Swiper | slide classes as Swiper gives them |
| Load more | `explayouts/LoadMore.tsx` | `ajax-load-more.js` | appends the next page of a paged collection |
| Contact form | `content/ContactForm.tsx` | the embed form script | validation and submit by `fetch()` ([Contact forms](contact-forms.md)) |

The color mode guard in the head is media's own first head script, kept so the page never flashes the wrong theme.
`stepColorMode()` does nothing when media's script already wired the button (`data-wired`).

## The rule for the first render

The server renders without a browser; the browser's first render must produce the same markup. So:

- read `window`, `document.cookie` and `localStorage` only in `useEffect` or in event handlers;
- a slider renders media's plain server markup (`swiper`, `swiper-slide`) first; state classes such as
  `swiper-slide-active` and `swiper-initialized` come once hydrated, as Swiper adds them on media;
- no `Date.now()` or `Math.random()` while rendering.

Media's server HTML carries no runtime classes either; adding them on the server shows up as a DOM difference and as
a different page without JavaScript.

## Load more

A paged collection writes media's `ajax-collection` wrapper and the Load more link. A click asks the same public end
point media's script asks, `/ezjscore/call/expajaxloadmore::loadMore`, with the block id, the page and the page's
node (`loadMoreUrl()` in `lib.ts`), and appends media's markup (`loadMoreFragment()`, `appendPage()`). The link
disappears after the last page (`loadMoreNext()`), and a collection with one page hides its navigation at once, as
media's script does.

To compare it, click every visible Load more link once per round, for two rounds, on both designs, and compare the
item counts of every collection and the DOM after each round.

## Checking a part

- At 375 px open and close the menu, the search and the color mode on both designs; the resulting DOM and screenshots
  must match ([Hydration and console checks](parity-hydration-checks.md)).
- No console errors, no hydration warnings.
- Without JavaScript, the page is still complete and every link works ([Pages without JavaScript](parity-javascript-off.md)).

## See also

- [Parity: hydration and console checks](parity-hydration-checks.md)
- [Block reference](block-reference.md)
- [Porting an Exponential Layouts block](porting-a-block.md)
- [Inline editing for signed-in editors](inline-editing.md)
