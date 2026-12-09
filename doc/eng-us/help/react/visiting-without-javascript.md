---
title: Visiting without JavaScript
audience: user, editor, non-technical
category: getting-started
order: 5
summary: What works on a React page when JavaScript is off or fails - content, menus, links, forms and search - and the few things that need a script, such as the color mode button and the cookie banner.
keywords: without JavaScript, no JavaScript, noscript, JavaScript off, screen reader, text browser, progressive enhancement, hydration, forms, menus, cookie banner
type: help
---
# Visiting without JavaScript

Every React page is rendered completely on the server. The browser receives finished HTML, and the script that comes
afterwards only adds behavior. So a visitor whose JavaScript is off, blocked or failed still gets the whole site.

## What works without a script

| Part | Without JavaScript |
|---|---|
| Text, images, layouts and blocks | complete |
| Main menu, footer, breadcrumbs, links | plain links, all working |
| Forms (contact, search, forgotten password, cart) | plain form posts to the kernel, with the kernel's own answers |
| Search | the search form posts and the results page is a normal page |
| Language and addresses | the same as with JavaScript |

## What needs a script

- **The color mode button** cycles light, dark, darker and system with a script. Without it, the page follows your
  system's setting, or the mode you chose earlier on this site (it is kept in a cookie).
- **The cookie banner** is hidden on the server and shown by a script, as on the media design: without a script
  nothing is stored, so there is nothing to agree to.
- **Search suggestions** while you type, the **Load more** link of long lists (without a script it is a normal link
  to the next page), and the gallery slider's swiping.
- **Editing in place** for signed-in editors.

## Search engines and readers

Because the HTML is complete, search engines and reading tools (screen readers, reader modes, text browsers) see the
whole page without waiting for any script.

## Related pages

- [Accessibility](accessibility.md)
- [Dark mode and color modes](dark-mode-and-color-modes.md)
