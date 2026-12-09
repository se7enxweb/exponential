---
title: Editing in place does not save
audience: editor, admin
category: support
order: 95
summary: The editor bar of a React page does not appear, or changes are not saved - signed in on the site, the right to edit, the request shield refusing the POST to the siteaccess's GraphQL address (405, EXP-POST), the form token, and Discard.
keywords: editing in place, inline editing, does not save, editor bar missing, 405, EXP-POST, graphql/query, request shield, form token, csrf-token, signed in, content/edit, discard, draft
type: help
---
# Editing in place does not save

## The editor bar does not appear

- **Signed in on the site?** Sign in with the user menu of the site itself; a session in the administration on
  another host does not count. The bar is loaded only with the kernel's `is_logged_in=true` cookie.
- **Allowed to edit this item?** You need the right to edit it (`content/edit`). Try the same item in the
  administration.
- **A page that can be edited?** Titles and intros of articles, blog posts and categories.

## Changes are not saved

Open the browser's network panel and watch the requests to `<prefix>/graphql/query` while you type:

| Answer | Cause | Fix (administrator) |
|---|---|---|
| 405, shield log rule `EXP-POST` | the request shield refuses `POST` to the API address | allow `POST` to `<siteaccess prefix>/graphql/query` in the site's rule file ([the request shield and React](the-request-shield-and-react.md)) |
| 403 | the session is not signed in, or has no right to edit | sign in again; check the role |
| An error about the form token | the editor could not read the session's form token from the PHP page | reload the page; check that the PHP page of the same address answers (`X-Exp-SSR: off`) |

## Publish refused

The bar refuses to publish over a change another editor published meanwhile. Reload and edit again.

## Discard

**Discard** removes your changes from the page. If a draft stays in the administration afterwards, remove it there
under **My drafts**.

## Related pages

- [Editing in place](editing-in-place.md)
