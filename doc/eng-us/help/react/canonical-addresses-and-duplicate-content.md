---
title: Canonical addresses and duplicate content
audience: website-creator, sales-marketing, admin
category: website-creation
order: 59
summary: Why a React test siteaccess next to the media site does not compete with it in search engines - the canonical address points at the main siteaccess - and what to keep in mind when the React site gets its own host.
keywords: canonical, duplicate content, SEO, test siteaccess, /react/, prefix, own host, main siteaccess, search engines, index
type: help
---
# Canonical addresses and duplicate content

A test siteaccess such as `/react/` shows the same content as the main site. Search engines could see two copies of
every page. The React design prevents that the way media does: every page names its **canonical address**, the
address of the page in the main siteaccess, without the `/react` prefix.

```html
<!-- on https://www.example.com/react/recipes -->
<link rel="canonical" href="https://www.example.com/recipes">
```

So search engines count the main site's page, and the React copy does not compete with it.

## Module pages

Module pages (the search page, the cart, the forgotten password form) name the site's front page as canonical
address, as media does.

## When the React site is the main site

On an installation where the React siteaccess is the default (as on the `sevenx_multisite_react` package, or the
demo with `/` on React), the canonical address is simply the page's own address.

## A React site on its own host

The canonical address is built from the service's `EXP_SSR_SITE_URL` (the site's origin) and the page's address. If
you serve the React siteaccess under a host of its own, decide which host search engines should count and set
`EXP_SSR_SITE_URL` to that origin. The service also reaches the site (its API and media's page head) at that origin
unless `EXP_SSR_API_URL` names another, so the host must answer for the siteaccess.

## Related pages

- [SEO and head tags](seo-and-head-tags.md)
- [Siteaccesses: react, site, admin and editor](siteaccesses-react-site-admin-editor.md)
