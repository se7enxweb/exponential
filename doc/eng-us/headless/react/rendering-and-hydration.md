# Server rendering and hydration
> Exponential React · developer and operations guide · [All pages](README.md)

How the SSR service turns API answers into a complete HTML document, how the browser takes that document over, and
which rules keep the two identical. Read it before writing a component.

## On the server: one string per page

`renderPage()` in `ssr/src/server.ts` builds a `DocumentData` (title, description, canonical address, media's
stylesheets and head scripts, the address of the browser bundle) and renders the whole document:

```ts
const html = `<!DOCTYPE html>${renderToString(createElement(Document, { doc, page }))}`;
```

`renderToString` produces the finished HTML in one pass; there is no streaming. The string is what the page cache
keeps and what every visitor of that address receives until it is rendered again.

`Document` (`ssr/src/Document.tsx`) writes, in media's order:

- media's head: title, description, Open Graph and Twitter tags, canonical address, JSON-LD breadcrumb, the
  stylesheets media links (the ezjscore packer bundle) and media's first head script (the color mode guard);
- the pagelayout (header, menus, footer, cookie control) and the layout's zones and blocks with media's markup;
- the hydration data and the browser bundle at the end of the body:

```tsx
<script type="application/json" id="exp-react-data" dangerouslySetInnerHTML={{ __html: jsonForScript({ doc, page }) }} />
{doc.clientScript && <script type="module" src={doc.clientScript}></script>}
```

`jsonForScript()` escapes `<`, `>`, `&`, U+2028 and U+2029, so no value can close the script element.

## In the browser: hydrating the whole document

`ssr/src/client.tsx` is the browser entry:

```tsx
const el = document.getElementById('exp-react-data');
if (el?.textContent) {
  const { doc, page } = JSON.parse(el.textContent) as { doc: DocumentData; page: PageData };
  hydrateRoot(document, <Document doc={doc} page={page} />, {
    onRecoverableError(error) {
      console.warn('react_media: hydration', error);
    },
  });
}
```

The browser renders from exactly the data the server used, so the trees match. Every recovered mismatch is written to
the console as `react_media: hydration ...`; the parity gate treats such a line as a failure.

After hydration the interactive parts work through React: the main menu, the color mode, the search box, the user
menu, the sushi bar and gallery sliders, the cookie control and the Load more link of paged lists.

## The editor chunk

For a signed-in user (the kernel's `is_logged_in=true` cookie) on a content page, `client.tsx` loads the inline
editor with a dynamic `import('./edit/index.js')`. Visitors never download it.

## Without JavaScript

The server's HTML is a complete page: content, menus as links, forms that post to the kernel. Nothing needs the
bundle to be readable or navigable, which the parity gate checks with JavaScript switched off.

## The rules that keep server and browser identical

| Do | Instead of |
|---|---|
| render from `doc` and `page` only | reading `window`, `document.cookie` or `localStorage` while rendering |
| take dates formatted from the data (`formatDate()`) | `new Date()` or `toLocaleString()` at render time |
| write media's plain markup and add browser state in `useEffect` | measuring the window during the first render |
| keep media's valid nesting | a `div` inside a `p`, which the browser re-parents |
| insert rich text exactly as the API gave it | post-processing HTML in the browser before hydration |

## The bundle

`vite.client.config.ts` builds `src/client.tsx` into `ssr/dist/client/assets/` with a Vite manifest; the service finds
the entry in `dist/client/.vite/manifest.json` and serves it below `<prefix>/_ssr/assets/` with
`Cache-Control: public, max-age=31536000, immutable`. When the manifest is missing, `GET /_ssr/health` shows
`"client": false`: pages still render but do not hydrate.

## See also

- [Hydration mismatches](hydration-mismatches.md)
- [Interactive parts after hydration](interactive-parts.md)
- [Parity: hydration and console checks](parity-hydration-checks.md)
- [The document head](head-and-seo.md)
