---
title: Switch module pages on and off
audience: website-creator, admin
category: website-creation
order: 52
summary: Choose which module pages and node views React renders with enabledModules in site.config.json - the names it knows (search, cart, wish list, sign-in, registration, profile, forgotten password, site map, tag cloud), the shipped ones, and the session rules.
keywords: enabledModules, module pages, content/search, shop/cart, shop/basket, shop/wishlist, user/login, user/register, user/edit, user/forgotpassword, content/view/sitemap, content/view/tagcloud, module switched off, session form
type: help
---
# Switch module pages on and off

`enabledModules` in `ssr/site.config.json` names the module pages and node views React renders. A page that is not
named goes to PHP **at once** (`X-Exp-SSR-Reason: module switched off`), even if a React copy is still in the cache.

## The names

| Name | Page | Shipped (0.0.1.6) | Drawn |
|---|---|---|---|
| `content/view/sitemap` | the site map of a node, `content/view/sitemap/<id>` | on | cached, like content |
| `content/view/tagcloud` | the tag cloud of a node | off | cached; needs the API's tag cloud |
| `content/search` | the search page | on | per search, cached briefly |
| `shop/cart`, `shop/basket` | the cart (after `basketViewName`) | `shop/cart` on | empty cart cached; a session's cart per request |
| `shop/wishlist` | a signed-in user's wish list | off | per request |
| `user/forgotpassword` | the forgotten password form | on | cached |
| `user/login` | the sign-in form | off | per request, never cached |
| `user/register` | the registration form | off | per request, once the browser has a session |
| `user/edit` | the signed-in user's profile | off | per request |

## The session rules

- The cached module pages (forgotten password, search) go to PHP for a visitor with a session
  (`session form`): a cached page cannot carry a session's form token, so PHP draws the form for them.
- The per-request pages read the visitor's own session through the kernel and are sent `private, no-store`.
- The sign-in form of someone already signed in, and the profile of someone who is not, go to PHP.

## Change it

Edit the list and save; no restart. Example that keeps search and the cart on PHP:

```json
"enabledModules": ["content/view/sitemap", "user/forgotpassword"]
```

## Related pages

- [Search on a React site](search-on-a-react-site.md)
- [The shop and the cart](shop-and-cart.md)
- [Signing in and your account](signing-in-and-your-account.md)
