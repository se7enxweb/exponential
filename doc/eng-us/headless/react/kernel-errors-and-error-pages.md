# Kernel errors and media's error pages (kernelError)

> Exponential React · developer and operations guide · [All pages](README.md)

When an address has no content, the PHP media design shows one of the kernel's error pages with its status. Since
PR 482, `view.resolve` (and `seo.resolve`) name that kernel error in the field `kernelError`, so `react_media` can draw
the same page with the same status. This page lists the errors, which ones React draws, how the page is built and how
it is cached.

## The kernel errors in the answer

| `kernelError` | `kind` | `status` | What the site shows |
|---|---|---|---|
| `1` | `forbidden` | 403 | access denied (content the reader may not read, PR 477) |
| `3` | `notFound` | 404 | not available: no such location |
| `20` | `notFound` | 404 | module not found: nothing at the address; the page names the address's first part |
| `null` | any | | content, redirects, modules, and the not-found answers the site does not show as one of these (a hidden location, a class the contract does not show) |

These are the kernel's own error numbers (`eZError` kernel numbers), and the PHP templates are
`error/kernel/<n>.tpl` of media.

## What React draws

`kernelErrorPage(kind, kernelError, alias)` in `ssr/src/lib.ts` returns the page, or `null` to leave it to PHP:

| Error | Title | Message | Details box |
|---|---|---|---|
| 20 | We couldn't find that page | The address doesn't match any page on this site. It may have a typo, or the link that brought you here may be out of date. | `Error: kernel 20 (module not found)`, `Address part: <first segment>` |
| 3 | This page isn't available | It may have been unpublished, removed or moved. Try a search, or have a look at what else is on the site. | `Error: kernel 3 (not available)` |
| 1 | (PHP) | media's access-denied page carries a sign-in form with a passkey challenge issued into the visitor's session | |

Both drawn pages have `status: 404`, the search form, and the actions `home`, `sitemap` and `back`.

```ts
if (kernelError === 20) {
  const part = alias.split('/')[0] ?? '';
  return { status: 404, code: '404', title: "We couldn't find that page", ..., search: true,
           actions: ['home', 'sitemap', 'back'],
           details: [['Error', 'kernel 20 (module not found)'], ...(part !== '' ? [['Address part', part]] : [])] };
}
```

## The component

`ssr/src/module/ErrorPage.tsx` is media's `error/parts/page.tpl` with the classes media writes:
`site-error-page`, `site-error`, `site-error-code`, `site-error-title`, `site-error-message`, the search form
`site-error-search` (posting to `<prefix>/content/search`) and the buttons `site-error-buttons`:

| Action | Link |
|---|---|
| `home` | "Go to the home page", the siteaccess root |
| `sitemap` | "Browse the site map", `<prefix>/content/view/sitemap/<root node>` |
| `back` | "Go back", `href="#"` with `data-exp-history-back`, the behavior of media's `exp-page-actions.js` |

After hydration the cursor goes into the search field, as media's `exp-search-focus.js` does, unless something else
already has the focus (the cookie banner on a first visit); then it waits until the banner is answered.

## The flow

1. `loadPage()` asks for `node(urlAlias:)`; there is none.
2. `whyNoContent()` asks `viewResolve(path:) { kind status kernelError }`.
3. `kernelErrorPage()` gives a page: `ErrorPage` is thrown, `produce()` renders the address again as a module page of
   kind `error`.
4. The answer has the error's status and media's headers for an error page:

```text
HTTP/1.1 404 Not Found
X-Exp-Render: react-ssr
Cache-Control: no-cache, must-revalidate
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Pragma: no-cache
```

## Caching of error pages

- In the page cache, in memory only: `persist()` never writes a page whose status is not 200, because any address can
  ask for one and the folder must not grow with them.
- The warm-up never renders error pages again; the next visit renders it.
- A browser or shared cache never keeps them (`no-cache, must-revalidate`).

## Check

```bash
curl -sI https://www.example.com/react/no-such-page | grep -iE '^(HTTP|x-exp-render)'
# HTTP/2 404
# x-exp-render: react-ssr
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
```

Without `EnabledSetList[]=view` the first command shows `x-exp-render: php-fallback`, with PHP media's identical page.

## See also

- [view.resolve in the SSR service](view-resolve-in-react.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [The page cache](page-cache.md)
- [The document head](head-and-seo.md)
- [View resolve (kernel reference)](../view-resolve.md)
