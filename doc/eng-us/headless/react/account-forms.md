# accountForms: the user pages from the session end point

> Exponential React · developer and operations guide · [All pages](README.md)

The sign-in page, the profile and the registration form depend on the visitor's session: a passkey challenge issued
into it, its form token, the draft account it keeps. The GraphQL field `accountForms` (extension
`expGraphQLAccountFormsExtension`, PR 484) gives a design exactly what it needs to draw these pages as the PHP design
does. This page describes the field, where it answers, and how `react_media` uses it.

## Where it answers

`accountForms` answers only on the **session end point** of a siteaccess, `<siteaccess prefix>/graphql/query`, and
is `null` everywhere else (`/api/graphql`, tokens, API keys, public keys). What it gives belongs to the session of the
request, and that end point answers with `Cache-Control: private, no-store`.

It is registered in `settings/graphql.ini`:

```ini
# What the user pages of a design drawn from the API need (sign-in, profile), on the session end point only.
SchemaExtensionList[]=expGraphQLAccountFormsExtension
```

For the sign-in page, the Anonymous role needs the policy `graphql/query` in the siteaccess, because a visitor who is
not signed in calls the session end point.

## The fields

| Type | Field | Meaning |
|---|---|---|
| `AccountForms` | `login: AccountLoginForm!` | the sign-in form as a visitor first sees it |
| | `profile: AccountProfile` | the profile (`user/edit`) of the signed-in user; null for an anonymous one |
| | `register: AccountRegisterForm` | the registration form of this session; null when the view would not draw it |
| `AccountLoginForm` | `passkeyOptions` | JSON for the browser's passkey dialog: a **new** challenge issued into the session each time; null without passkeys |
| | `rememberMe`, `canRegister`, `socialLogin` | "Remember me" offered, "Sign Up" shown, social sign-in offered |
| `AccountProfile` | `id`, `login`, `email`, `name` | the account |
| | `formToken`, `formTokenField` | the session's form token and its field name (`ezxform_token`) |
| | `redirectIfDiscarded` | where the profile's Cancel returns to |
| | `access(module, function)` | whether the user holds the policy (with or without limitations), e.g. `access(module: "expwt", function: "use")` for the editor sidebar of extension expwt; only the user's own rights |
| | `menu: AccountMenu`, `links: AccountLinks` | the header's user menu, the account pages the profile links to |
| `AccountRegisterForm` | `attributes` | `{ id classAttributeId identifier name dataType classIdentifier }` of the draft account |
| | `errorMessage`, `mailCategories`, `requireConfirmEmail`, `socialLogin` | the view's error, optional e-mail categories, `[UserSettings] RequireConfirmEmail` |

## The queries react_media sends

`sessionFormsQuery()` in `ssr/src/data.ts`:

```graphql
query ReactMediaLoginForm { accountForms { login { passkeyOptions rememberMe canRegister socialLogin } } }
query ReactMediaProfile { accountForms { profile { ... } } }
query ReactMediaRegisterForm { accountForms { register { attributes { id classAttributeId identifier name dataType classIdentifier }
  errorMessage mailCategories { identifier name description doubleOptIn } requireConfirmEmail socialLogin } } }
```

The basket and the wish list use the same end point with `commerceBasketGet` and `commerceWishlistGet`, plus
`accountForms { profile { ... } }` for a signed-in visitor's header and form token.

## Sent as the visitor

`loadSessionForms()` posts the query to `${siteUrl}${prefix}/graphql/query` **with the visitor's own `Cookie`
header**, with `redirect: 'manual'` and the API timeout, and the own-request signature `X-Exp-Self` when the request
shield's key is present. So the kernel session stays the only truth:

- the passkey challenge is issued into the visitor's session, and the kernel's `Set-Cookie` headers are passed on to
  the browser (`res.headers.getSetCookie()`);
- the form token is the session's own, written into every POST form and into the head
  (`<meta name="csrf-token">`), where ezformtoken writes it on the PHP page;
- the answer is never cached: the page is `Cache-Control: private, no-store`, `X-Exp-SSR-Cache: BYPASS`.

A refusal, an error or an answer without `accountForms` leaves the page to PHP (`no accountForms`).

## Which visitor gets which page

| Page | Drawn by React for | PHP for |
|---|---|---|
| `user/login` | a visitor who is not signed in | a signed-in visitor |
| `user/edit` | a signed-in visitor | anyone else (PHP sends to the sign-in page) |
| `user/register` | a visitor with the kernel's session cookie who is not signed in | a first visit without the cookie (the kernel's cookie check) |

The forms post to the kernel's views (`user/login`, `user/edit`, `user/register`), which check everything as before.
A second sign-in step (two-factor) and every answer after a post stay on PHP pages.

## Try it

```bash
curl -s -c jar -b jar https://www.example.com/react/graphql/query -H 'Content-Type: application/json' \
  -d '{"query":"{ accountForms { login { rememberMe canRegister socialLogin } } }"}'
```

## See also

- [The session end point](graphql-session-endpoint.md)
- [Pages drawn for one session](session-pages.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
- [Accounts (kernel reference)](../accounts.md)
- [Authentication](../authentication.md)
