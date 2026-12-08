---
title: Signing in and your account on a React site
audience: user, editor
category: account
order: 12
summary: Signing in, registering and editing your profile on a React site - the kernel's session stays the source of truth, two-step sign-in and passkeys stay on the sign-in page, and what a signed-in visitor sees.
keywords: sign in, login, user/login, register, user/register, profile, user/edit, session, eZSESSID, is_logged_in, passkey, two-step sign-in, 2FA, user menu, signed in, private
type: help
---
# Signing in and your account on a React site

## The same accounts, the same session

Signing in on a React site is signing in to Exponential: the kernel checks your password, passkey or second step and
starts your session (the `eZSESSID...` cookie, and `is_logged_in=true` once you are signed in). React never stores a
password or a key.

- **Sign in**: open **Sign in** in the user menu (`user/login`). Expect the browser check first
  ([One moment, please](the-browser-check-one-moment-please.md)).
- **Two-step sign-in and passkeys** work on the sign-in page as everywhere in Exponential; the second step stays on
  the kernel's page.
- **Register**: `user/register` checks first that your browser keeps cookies, then shows the form.
- **Your profile**: `user/edit` when you are signed in.

Whether React or PHP draws these pages depends on the site's switches (`user/login`, `user/register`, `user/edit` in
`enabledModules`; off in the shipped file). When React draws them, it does so for your session only, never cached,
with the kernel's cookies passed through. The pages look the same either way.

## What changes once you are signed in

- Content pages are still React pages, from the same cache, but marked `private, no-store`, so no shared cache
  keeps a copy of a page you saw.
- Pages that only show public content look exactly as for everyone. Personal details (your name in a greeting, the
  number of items in your cart) are drawn by the kernel's pages, not on the cached React pages.
- Editors see the editing bar on pages they may edit: see [Editing in place](editing-in-place.md).

## Signing out

**Sign out** in the user menu ends the kernel session on every page, React or PHP.

## Related pages

- [Your account and signing in](../accounts-and-sign-in.md)
- [Sessions and signed-in visitors](sessions-and-signed-in-visitors.md)
