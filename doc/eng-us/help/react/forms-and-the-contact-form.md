---
title: Forms and the contact form
audience: user, editor, website-creator, admin
category: website-creation
order: 11
summary: How forms work on a React site - every form posts to the kernel with media's field names, the React contact form sends itself in the background and falls back to a normal post, the forgotten password form, and why sign-in and registration are handled per session.
keywords: forms, contact form, ng_contact_form, content/action, collected information, form post, forgotten password, user/forgotpassword, UserEmail, form token, validation, browser check, request shield, without JavaScript
type: help
---
# Forms and the contact form

## The rule: the kernel answers every form

The SSR service only draws pages. Every submission (`POST`) goes to the Exponential kernel, which checks the input,
runs its workflows and answers with its own page. That gives every form on a React site the kernel's validation, its
error messages, its form tokens and its permission checks, and every form works without JavaScript.

## The contact form

A contact page (class `ng_contact_form`) is drawn by React with the same fields, labels and markup as on the media
design. On sending:

1. The form posts to the kernel's `content/action` with media's field names, in the background (`fetch`), as media's
   own form script does.
2. If the request shield asks for its browser check, the form falls back to a normal post, so the message is still
   sent.
3. Without JavaScript it is a normal post from the start.

Either way you end on the kernel's "collected information" page, as on media. The form's fields come from the API;
on a kernel without them, PHP draws the contact page.

## The forgotten password form

`user/forgotpassword` is drawn by React for visitors without a session (switch `user/forgotpassword` in
`enabledModules`). It posts your e-mail address (`UserEmail`) to the kernel; the answer (link sent, unknown address)
is the kernel's page.

## Sign-in, registration and the profile

These forms depend on the visitor's session: each display of the sign-in page carries a new passkey challenge, the
registration form is a draft account of the session. React draws them only when they are switched on, then for one
session at a time and never cached; otherwise, and for a visitor who already has a session, PHP draws them. See
[Signing in and your account](signing-in-and-your-account.md).

## Related pages

- [The browser check: "One moment, please"](the-browser-check-one-moment-please.md)
- [The request shield and React](the-request-shield-and-react.md)
