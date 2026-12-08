# The switches: enabledTypes, enabledModules, holdAliases

> Exponential React · developer and operations guide · [All pages](README.md)

React takes over a site one page type at a time. Three keys of `ssr/site.config.json` decide which pages the SSR
service renders and which it hands to PHP media: `enabledTypes` (content classes), `enabledModules` (module pages
and node views) and `holdAliases` (single addresses). The service reads the file again when it changes, so a switch
takes effect without a restart, and the PHP media page is always there for everything that is switched off.

## enabledTypes: content classes

```json
"enabledTypes": ["ng_frontpage", "ng_article", "ng_blog_post", "ng_category", "ng_recipe",
                 "ng_landing_page", "ng_topic", "ng_person", "ng_news", "ng_gallery", "ng_contact_form"]
```

- A list of class identifiers. A page whose node is of a class not in the list is declined with
  `X-Exp-SSR-Reason: switched off: <class>`.
- Without the key, every class the service has a component for is rendered.
- A class that is in the list but has no component is still declined (`not ported: <class>`).

## enabledModules: module pages and node views

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword", "shop/cart", "content/search"]
```

The names the service knows (`MODULE_PAGES` and the node views in `ssr/src/lib.ts`):

| Name | Page |
|---|---|
| `content/view/sitemap`, `content/view/tagcloud` | the site map and the tag cloud of a node (`content/view/<view>/<node id>`) |
| `content/search` | the search page with its view parameters |
| `user/forgotpassword` | the empty "forgot password" form |
| `user/login`, `user/edit`, `user/register` | drawn for one session from the session end point |
| `shop/basket`, `shop/cart` | the basket, under the view name of `shop.ini [BasketSettings] BasketViewName` |
| `shop/wishlist` | a signed-in user's wish list |

A module page that is not in the list goes to PHP at once (`module switched off`). That check runs before the page
cache, so switching a module off works on the next request even when a React copy is cached.

## holdAliases: single addresses

```json
"holdAliases": {
  "video": "its manual collection still shows more items than media after PR 473"
}
```

The key is the URL alias inside the siteaccess (without the prefix), the value is the reason. The address is
declined with `held back: <reason>`. Use it to keep one known difference away from visitors while the fix is on its
way, instead of switching off a whole class.

## How a switch reaches cached pages

| Change | When it is seen |
|---|---|
| A module or node view taken out of `enabledModules` | the next request |
| A class taken out of `enabledTypes`, an address added to `holdAliases` | the next render of that page: purge to make it immediate |
| A class or module added | the next render (a declined page is cached as a decision too) |

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'    # everything, rendered again by the warm-up
```

## Changing the switches safely

1. Edit the file (or the one `EXP_SSR_SITE_CONFIG` names) and check it is valid JSON.
2. Purge, then ask the service directly for one page of the class:
   `curl -sI http://127.0.0.1:7390/react/<address> | grep -i '^x-exp'`.
3. Compare the page with PHP media ([the parity gate](parity-gate.md)) before you leave it on.

`exp:react:config` keeps all three keys when it writes the file again. With several web nodes, every node's service
reads its own copy: change them together.

## See also

- [site.config.json and exp:react:config](site-config-json.md)
- [Rolling back](rolling-back.md)
- [Reference: site.config.json keys](reference-site-config.md)
- [Reference: decline reasons](reference-decline-reasons.md)
- [Module pages and node views](module-pages.md)
