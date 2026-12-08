---
title: The 404 and error pages
audience: user, editor, website-creator, admin
category: website-creation
order: 13
summary: The "We couldn't find that page" and "This page isn't available" pages on a React site - their status codes, the search box and links they offer, the technical details box, and which error pages stay with PHP.
keywords: 404, not found, error page, We couldn't find that page, This page isn't available, kernel error 20, kernel error 3, 403, access denied, sign in required, status code, technical details
type: help
---
# The 404 and error pages

## Two kinds of "not found"

| Page title | When | Status |
|---|---|---|
| **We couldn't find that page** | the address matches nothing on the site: a typo or an old link | 404 |
| **This page isn't available** | the content was there but is unpublished, removed or moved | 404 |

Both offer a search box and three ways on: the **front page**, the **site map** and **back**. A **Technical details**
box names the kernel error (`kernel 20 (module not found)` with the first part of the address, or
`kernel 3 (not available)`), which helps when you report a broken link.

From 0.0.1.6 these pages are drawn by React, with media's markup and the same status code. Error pages are sent with
`Cache-Control: no-cache, must-revalidate`, so no browser or shared cache keeps them.

## Error pages that stay with PHP

- **Access denied (403)** and **sign-in required**: they depend on who you are, so PHP answers, with media's error
  block and sign-in form.
- Any other kernel error the React design does not know.

## For editors and site builders

A 404 on a page that should exist usually means the address changed: check the item's URL alias in the
administration, or keep the old address working with [Migrating URLs](../migrating-urls.md).
