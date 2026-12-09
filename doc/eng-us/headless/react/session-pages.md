# Pages drawn for one session: sign-in, profile, registration, basket, wish list

> Exponential React · developer and operations guide · [All pages](README.md)

Some pages depend on the visitor's own session: a passkey challenge issued into it, its form token, its draft account,
its basket. `react_media` draws them on every request from the kernel's session end point, read **with the visitor's
own cookie**, and never keeps them. The kernel session stays the only truth; every form still posts to the kernel.

## Which pages, and when

`SESSION_KINDS` in `ssr/src/lib.ts` is `['login', 'profile', 'register', 'basket', 'wishlist']`. `renderSession()` in
`ssr/src/server.ts` first decides who draws the page:

| Page | React draws it for | PHP answers (reason) |
|---|---|---|
| `user/login` | a visitor who is not signed in | signed in (`signed in`) |
| `user/edit` | a signed-in visitor | not signed in (`not signed in`); PHP sends to the sign-in page |
| `user/register` | a visitor with the kernel's session cookie, not signed in | signed in; no session cookie yet (`no session yet`): PHP's cookie check redirects to `user/register/2` |
| `shop/basket`, `shop/cart` | a visitor with a session cookie (without one: media's empty basket, cached like any page) | a signed-in visitor without account data (`no account`) |
| `shop/wishlist` | a signed-in visitor | not signed in |

"Signed in" is the kernel's `is_logged_in=true` cookie (`isSignedIn()`); "a session" is any `eZSESSID...` cookie.

## Reading the session

`loadSessionForms()` posts one query to `<siteurl><prefix>/graphql/query`, with the visitor's `Cookie` and the
service's own-request signature `X-Exp-Self`:

| Kind | Query (from `sessionFormsQuery()`) |
|---|---|
| `login` | `accountForms { login { passkeyOptions rememberMe canRegister socialLogin } }` |
| `register` | `accountForms { register { attributes { ... } errorMessage mailCategories { ... } requireConfirmEmail socialLogin } }` |
| `profile` | `accountForms { profile { id login email name ... formToken formTokenField menu { ... } links { ... } } }` |
| `basket` | `commerceBasketGet { ... }`, plus the user's header data when signed in |
| `wishlist` | `commerceWishlistGet { ... }` and the user's header data |

Any status but 200, an answer with errors, or no `accountForms` throws `NotMine`, and PHP draws the page.

## The answer

```text
HTTP/1.1 200 OK
X-Exp-Render: react-ssr
X-Exp-SSR-Cache: BYPASS
Cache-Control: private, no-store
Set-Cookie: <the kernel's own, when it started a session for the passkey challenge>
```

The kernel's `Set-Cookie` is passed on, so the browser signs in with the passkey against the same session that holds
the challenge. Nothing of these pages goes into the page cache or the API answer cache.

## The form token

On a signed-in user's pages (profile, basket, wish list) the session's token (`formToken`, field name
`formTokenField`, `ezxform_token` by default) is written into every POST form and into the head, exactly where
ezformtoken writes it into the PHP page. A cached page never carries a token: these pages are never cached.

## What the kernel still does

- Every form posts to the kernel's view (`user/login`, `user/edit`, `user/register`, the shop's actions) with media's
  field names, and the kernel checks everything as before.
- A second sign-in step (two-factor) and every answer after a post are PHP pages.
- Social sign-in buttons are not drawn; with `[SocialLogin]` providers enabled, compare the page before switching
  `user/login` on.

## Requirements

- Exponential with the GraphQL account forms (`SchemaExtensionList[]=expGraphQLAccountFormsExtension` in
  `graphql.ini`) and, for the basket, the commerce set.
- For the sign-in page, the policy `graphql/query` for the Anonymous role in the siteaccess.
- The request shield lets the service's signed calls through; see [Inline editing](inline-editing.md) for the shield
  rule the browser's own calls need.

## Testing a session page

Compare each page in every state it has: anonymous without a cookie, anonymous with a session, signed in. A
throwaway test user is created for the signed-in runs and removed afterwards; never use a shared administrator.

## See also

- [Module pages and node views](module-pages.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
- [Accounts (kernel API)](../accounts.md)
- [The parity gate](parity-gate.md)
