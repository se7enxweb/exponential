# Hydration mismatches

> Exponential React · developer and operations guide · [All pages](README.md)

A hydration mismatch means the HTML the SSR service sent and the tree React builds in the browser differ. React 19
repairs the page in the browser, which costs time and can make content flash. `react_media` is built so that both
sides render from the same data; this page explains that design, how a mismatch is reported, and how to find and fix
one.

## How hydration works here

1. `server.ts` renders the whole document: `renderToString(createElement(Document, { doc, page }))`.
2. `Document.tsx` writes the same `doc` and `page` objects into
   `<script type="application/json" id="exp-react-data">`, escaped by `jsonForScript()`.
3. `client.tsx` reads that JSON and hydrates the whole document:

```tsx
hydrateRoot(document, <Document doc={doc} page={page} />, {
  onRecoverableError(error) {
    console.warn('react_media: hydration', error);
  },
});
```

4. For signed-in users (`is_logged_in=true` cookie) on content pages, the editor chunk is imported afterwards.

The browser renders from exactly the data the server used, so a mismatch can only come from code that renders
differently in the two places.

## How a mismatch shows

In the browser console of a page answered with `X-Exp-Render: react-ssr`:

```text
react_media: hydration <the error React reports, naming the element>
```

The parity gate counts these warnings, and a page with one does not pass (see
[Parity: hydration and console checks](parity-hydration-checks.md)). The gate also checks that hydration happened at
all: a React property (`__react...`) on the main menu button `.mainnav-toggle`.

## Usual causes

| Cause | The pattern the code follows |
|---|---|
| `window`, `document.cookie` or `localStorage` read while rendering | read them in `useEffect`; the cookie banner (`CookieControl.tsx`) starts closed and opens after mount |
| the time or a random number in markup | dates come formatted with the data (`formatDate()` in `lib.ts`), never `new Date()` while rendering |
| locale-dependent formatting (`toLocaleString`) | fixed formats written the way media writes them |
| a slider measuring the window | the sushi bar and the gallery write media's plain Swiper markup on the server; runtime classes come after hydration |
| invalid nesting (a `div` inside a `p`) | the browser moves it before React sees it; keep media's valid markup |
| browser extensions changing the DOM | outside your code; test in a clean browser profile |

Rule of thumb: the first browser render must be a pure function of `doc` and `page`. Everything else goes into an
effect.

## Rich text

Rich text arrives as HTML strings and is inserted with `dangerouslySetInnerHTML`. React does not compare the inner
HTML of such an element, but the string must be identical on both sides; it is, because it comes from the same JSON.
Do not rewrite it in the browser before hydration.

## Finding one

1. Save the server's HTML: `curl -s http://127.0.0.1:7390/react/some/page > server.html`.
2. Open the page with the console open, note the element named in the warning.
3. Search `server.html` for that element and compare it with the element in the DOM inspector.
4. Fix the component so that its first render does not depend on the browser.
5. `npm run typecheck && npm test && npm run build`, restart the service, purge the page.

A headless browser finds them in bulk: load each page in Chromium, collect `console` warnings and `pageerror`
events, and fail on any message that contains `hydrat`.

## See also

- [Server rendering and hydration](rendering-and-hydration.md)
- [Parity: hydration and console checks](parity-hydration-checks.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
- [Testing: unit, PHP and parity](testing.md)
