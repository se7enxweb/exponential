---
title: "The browser check: \"One moment, please\""
audience: user, editor, admin
category: getting-started
order: 8
summary: The page "One moment, please - Your browser is being checked" that a React site can show before the sign-in, the registration or a form post - why it appears, why its status is 429, and what to do when it does not go away.
keywords: One moment, please, browser check, 429, Too Many Requests, request shield, challenge, Your browser is being checked, sign-in, user/login, user/register, cookies, JavaScript, privacy add-on, pace limit
type: help
---
# The browser check: "One moment, please"

Sometimes, before the sign-in page, the registration form or after a form post, a short page appears:

> **One moment, please**
> Your browser is being checked. This takes a moment and happens only once.

This is the **browser check** of the request shield, the filter in front of the site. It is not an error and it is
not caused by React: the same check protects the PHP pages of the site.

## What happens

1. The shield asks your browser to prove that it is a real browser.
2. The browser solves the check by itself with JavaScript, in a fraction of a second. There is no puzzle.
3. The browser keeps a pass in a cookie and goes on to the page you wanted.

The page is sent with the HTTP status **429**. That is normal for this check; a browser simply continues.

## When it appears

- Always before the sign-in page (`user/login`) and the registration (`user/register`), once per pass.
- After many pages in a short time from one address (more than 120 a minute), for example many people behind one
  office or school connection.
- After many searches in a minute.

## If it does not go away

- **Allow JavaScript and cookies** for this site. A privacy add-on that blocks either keeps the check from finishing;
  the check page says what is missing.
- **Reload** once the add-on allows the site.
- If everyone in your office sees the check at the same time, tell the site's administrator: the shield may see
  you all as one address.

## For administrators

The check's lines are in **Setup > Request shield > Log** with rule ids such as `EXP-LOGIN`, `EXP-PACE` or
`EXP-SEARCHES`. The React contact form handles the check by itself: when the shield asks for it, the form falls back
to a normal post. See [Real visitors get 429](../request-shield/troubleshooting.md) and
[The request shield and React](the-request-shield-and-react.md).
