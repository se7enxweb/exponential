---
title: Permissions and what React shows
audience: admin, website-creator
category: hosting
order: 81
summary: Why React pages show exactly what the anonymous role may read - sections, object states and limitations apply through the API - what that means for members-only content, and where the kernel's permission checks happen.
keywords: permissions, policies, roles, anonymous, read, sections, object states, members only, restricted content, 403, access denied, API, content/read, limitations
type: help
---
# Permissions and what React shows

## The anonymous role decides

The SSR service reads the API anonymously (optionally with a public read key, which only changes its rate limit). So
React pages show exactly what the **Anonymous** role may read: the sections, object states and subtree limitations
of that role apply, through the kernel, to every query.

- Content the anonymous role may not read does not appear in React lists and menus.
- A page the anonymous role may not read is not rendered by React; the kernel answers it with its own page (access
  denied or sign-in required).

## Members-only content

Content for signed-in members only is drawn by the kernel for each member's session. A members-only area works as on
any Exponential site: members sign in and read it on the kernel's pages.

## Writes

Every write (a form, the cart, editing in place) goes to the kernel, which checks the visitor's own policies. Editing
in place works with the editor's session and rights; nothing on the page holds a key.

## The GraphQL API's own rules

The API is switched on per siteaccess, and its read access follows the same roles. Making the anonymous role read
more makes React show more, on the React siteaccess as everywhere.

## Related pages

- [Sessions and signed-in visitors](sessions-and-signed-in-visitors.md)
- [The GraphQL API for the siteaccess](graphql-api-for-the-siteaccess.md)
