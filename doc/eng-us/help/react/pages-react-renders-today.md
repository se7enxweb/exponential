---
title: Pages React renders today
audience: website-creator, admin, editor
category: website-creation
order: 20
summary: The page types, module pages and node views the React design can render as of sevenx_themes_react 0.0.1.6, which of them the shipped site.config.json switches on, and what stays with the PHP media design.
keywords: page types, content classes, ng_frontpage, ng_landing_page, ng_topic, ng_article, ng_blog_post, ng_news, ng_category, ng_recipe, ng_gallery, ng_contact_form, ng_person, sitemap, tag cloud, search, cart, forgotten password, enabledTypes, enabledModules, coverage
type: help
---
# Pages React renders today

As of `sevenx_themes_react` 0.0.1.6: the contact form, the session basket, the search page, the 404 page and the
showcase tour came with that version (0.0.1.5 and earlier render the other pages). Each page is rendered by React only when it is also **switched on** in
`ssr/site.config.json` (see [Switch page types on and off](switch-page-types-on-and-off.md) and
[module pages](switch-module-pages-on-and-off.md)); everything else is served by PHP media.

## Content pages (by class)

| Page | Class | Switched on in the shipped file |
|---|---|---|
| Front page | `ng_frontpage` | yes |
| Landing pages | `ng_landing_page` | yes |
| Topic pages | `ng_topic` | yes |
| Articles | `ng_article` | yes |
| Blog posts (with share buttons) | `ng_blog_post` | yes |
| News | `ng_news` | yes |
| Categories (first page of the list) | `ng_category` | yes |
| Recipes | `ng_recipe` | yes |
| Galleries | `ng_gallery` | yes |
| Contact forms | `ng_contact_form` | yes |
| Author pages: redirect to the site root, as media does | `ng_person` | yes |
| The showcase tour (`exponential-live`): a landing page with a full view of its own, as in media | `ng_landing_page` | yes |

Front, landing and topic pages are drawn by their layout: React renders them only when every block of the layout is
one it knows ([Blocks React renders](blocks-react-renders.md)).

## Module pages and node views

| Address | Switch in `enabledModules` | Shipped |
|---|---|---|
| `content/view/sitemap/<node id>` | `content/view/sitemap` | on |
| `user/forgotpassword` | `user/forgotpassword` | on |
| `shop/cart` (or `shop/basket`, after `basketViewName`) | `shop/cart` / `shop/basket` | `shop/cart` on |
| `content/search` | `content/search` | on |
| `content/view/tagcloud/<node id>` | `content/view/tagcloud` | off |
| `user/login`, `user/register`, `user/edit` | the same names | off |
| `shop/wishlist` | `shop/wishlist` | off |

The 404 page of an address that matches nothing is drawn by React too, as media draws it
([The 404 and error pages](the-404-and-error-pages.md)).

## Always PHP

- Every `POST`: form submissions, sign-in, the basket's buttons, checkout and payment steps.
- RSS feeds, XML sitemaps, `robots.txt` and downloads.
- Pages with view parameters such as `/(offset)/12`, and addresses with a query string (except the search page).
- The administration (admin, admin4l) and the editor siteaccess.
- Video pages: the shipped file holds back the address `video` (`holdAliases`) until a difference to media is fixed.

## Check a page yourself

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-render'
```

## Related pages

- [Why a page stays with PHP](why-a-page-stays-with-php.md)
- [The file site.config.json](site-config-json.md)
