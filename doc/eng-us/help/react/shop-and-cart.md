---
title: The shop and the cart
audience: user, editor, website-creator, admin
category: e-commerce
order: 10
summary: How the cart behaves on a React site - the header's cart link, the empty cart for new visitors, your own cart drawn for your session only, the buttons that post to the kernel, and the checkout and payment steps that stay with PHP.
keywords: shop, cart, basket, shop/cart, shop/basket, basketViewName, wishlist, checkout, payment, add to cart, remove, update, continue shopping, session, private, no-store, e-commerce
type: help
---
# The shop and the cart

## The cart link

The header links to the cart at `/shop/<name>`, where the name comes from `shop.ini [BasketSettings]` and is written
to `basketViewName` in `ssr/site.config.json` (`cart` on the demo: `/react/shop/cart`).

## What you see

| You are | The cart page |
|---|---|
| A new visitor without a session | media's empty cart, drawn by React (the same for everyone, so it is cached) |
| A visitor with items in the cart | your own cart, drawn by React **for your session only**, never cached and never shared |
| Signed in | your cart with your account's header and form token, also only for you |

The cart page is React's when `shop/cart` (or `shop/basket`, following the view name) is in `enabledModules`; it is
switched on in the shipped file from 0.0.1.6.

## The buttons

**Add to cart**, **Update**, **Remove**, **Continue shopping** and **Checkout** are plain form posts to the kernel,
exactly as on the media design. The kernel answers, then you land on the cart again (`/shop/cart`). **Continue
shopping** takes you back to the product you came from.

## What stays with PHP

- The checkout steps after the cart and every payment step: they stay on the kernel's pages.
- A cart with a **shipping line**: its link is not in the API, so PHP draws that cart.
- The wish list (`shop/wishlist`) of a visitor who is not signed in, and the wish list in general unless
  `shop/wishlist` is switched on.

## Privacy

A cart drawn for one session carries `Cache-Control: private, no-store`: no shared cache, proxy or CDN keeps it. The
service reads it with your own session cookie and passes the kernel's cookie updates on to your browser.

## Related pages

- [Sessions and signed-in visitors](sessions-and-signed-in-visitors.md)
- [Switch module pages on and off](switch-module-pages-on-and-off.md)
