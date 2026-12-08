# Module pages and node views (enabledModules)

> Exponential React · developer and operations guide · [All pages](README.md)

A module's page (`user/forgotpassword`, `content/search`, the basket ...) has no content node of its own, so
`loadPage()` cannot draw it. `react_media` lists the few module pages and node views it draws by their exact address,
and each one is switched on by name in `ssr/site.config.json`, `enabledModules`, once it passes parity.

## The list: MODULE_PAGES

In `ssr/src/lib.ts`:

| Address in the siteaccess | Kind | Component | Drawn |
|---|---|---|---|
| `user/forgotpassword` | `forgotpassword` | `module/ForgotPassword.tsx` | cached like any page |
| `user/login` | `login` | `module/Login.tsx` | for one session |
| `user/edit` | `profile` | `module/Profile.tsx` | for one session |
| `user/register` | `register` | `module/Register.tsx` | for one session |
| `shop/basket`, `shop/cart` | `basket` | `module/Basket.tsx` | without a session cookie: media's empty basket, cached; with one: for that session |
| `shop/wishlist` | `wishlist` | `module/Wishlist.tsx` | for one signed-in session |
| `content/search` | `search` | `module/Search.tsx` | its own cache, with view parameters ([The search page](search-page.md)) |

The basket is served under the view name of `shop.ini [BasketSettings] BasketViewName`, which `exp:react:config`
writes into `site.config.json` as `basketViewName`; the header's cart link follows it.

## Node views

Two views of a node are drawn without a layout, matched by `nodeViewRoute()`:

| Address | Switch | Component | media template |
|---|---|---|---|
| `content/view/sitemap/<node id>` | `content/view/sitemap` | `module/Sitemap.tsx` | `node/view/sitemap.tpl` |
| `content/view/tagcloud/<node id>` | `content/view/tagcloud` | `module/TagCloud.tsx` | `node/view/tagcloud.tpl` |

The sitemap's later pages carry `(offset)` and stay with PHP. The tag cloud needs the kernel's `tagCloud` field.

## Switching on

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"]
```

That is the list a live site runs with today. `moduleSwitchedOff()` runs before the page cache, so a module page left
out of the list goes to PHP at once (`module switched off`), even when a React copy is still cached. The file is read
again when it changes; no restart.

## How a module page is drawn

`loadModulePage()` reads only what is around the page: the menus, the footer links and the site info, with the
chrome query. `Document` draws media's pagelayout around `ModuleBody`, which picks the component by `page.module.kind`.
The head is media's for a page without a node: the site name in the title, the site's front page as canonical
address, no image preload.

## The session rule

A module page with a form needs the session's form token when the visitor has a session. In `server.ts`:

- `hasSession()` (a cookie `eZSESSID...` or `is_logged_in`) and a module route: PHP answers (`session form`), so its
  form carries the token ezformtoken writes;
- the kinds in `SESSION_KINDS` (`login`, `profile`, `register`, `basket`, `wishlist`) are instead drawn for that
  request with the visitor's own cookie ([Pages drawn for one session](session-pages.md)).

## Adding a module page

1. Copy media's template markup into a component; same action, method, field and button names.
2. Add the address to `MODULE_PAGES` and the kind to `ModuleKind` in `types.ts`; render it in `ModuleBody`.
3. Build, compare the page with and without a session cookie, then add it to `enabledModules`.

Only pages that need nothing from a session, or whose session data the API gives through the session end point, are
drawn this way. Everything else stays with PHP media, which draws it as always.

## See also

- [Pages drawn for one session](session-pages.md)
- [The search page in React](search-page.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
- [From media's templates to React components](template-to-component-map.md)
