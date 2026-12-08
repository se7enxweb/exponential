# Forms post to the kernel

> Exponential React · developer and operations guide · [All pages](README.md)

In `react_media` a form is plain HTML that posts to the Exponential kernel, exactly as media's forms do. The SSR
service answers only `GET` and `HEAD`; a `POST` always goes to PHP (`X-Exp-SSR-Reason: method`), where the kernel
checks the form, runs its workflows and answers with media's page. This gives every form the kernel's validation,
messages, form tokens and permission checks, and makes it work without JavaScript.

## The forms React draws

| Form | Component | Posts to | Fields (media's names) |
|---|---|---|---|
| Site search in the header | `SearchBox` in `pagelayout/Header.tsx` | `<prefix>/content/search` | `SearchText` |
| Forgotten password | `module/ForgotPassword.tsx` | `<prefix>/user/forgotpassword` | `UserEmail`, `GenerateButton` |
| Sign-in | `module/Login.tsx` | `<prefix>/user/login` | `Login`, `Password`, `Cookie` (remember me) |
| Profile | `module/Profile.tsx` | `<prefix>/user/edit` | media's, with the session's form token |
| Registration | `module/Register.tsx` | `<prefix>/user/register` | the draft account's attributes |
| Basket, wish list | `module/Basket.tsx`, `module/Wishlist.tsx` | the shop's actions | media's, with the form token when signed in |
| Contact form | `content/ContactForm.tsx` | the kernel's `content/action` | `ContentObjectAttribute_*_<id>`, `ActionCollectInformation` |
| Search filter bar | `module/Search.tsx` | `<prefix>/content/search` | media's |

The forgotten password form as React writes it:

```tsx
<form method="post" name="forgotpassword" action={aliasHref(page.prefix, 'user/forgotpassword')} className="embed-form">
  <input id="forgotpassword-email" className="form-control" type="email" name="UserEmail" autoComplete="email" required />
  <input className="btn btn-primary" type="submit" name="GenerateButton" value="Send me a link" />
</form>
```

## The rules

1. **Media's action, method, field names and button names.** They are the contract with the kernel's views; a
   renamed field is silently ignored.
2. **Native validation only before the post** (`type="email"`, `required`). The kernel validates again and its
   answer is the PHP page.
3. **No form token in a cached page.** Pages are shared between visitors. A token appears only on pages drawn for
   one session ([Pages drawn for one session](session-pages.md)). The header's search form writes the token only
   when `page.account` carries one.
4. **Visitors with a session get module forms from PHP** (`session form`), unless the page is drawn for one session.
5. **The form works without JavaScript.** Enhancements such as the contact form's `fetch()` submit are added after
   hydration and fall back to a normal post.

## Posting by script: only where media does

Media's embed form script submits some forms by `fetch()` and shows the answer in place. `ContactForm.tsx` does the
same: `fetch(target.action, { method: 'POST', body: new FormData(target) })`. `embedAnswer()` in `lib.ts` reads the
answer:

| Answer | Meaning | What the page does |
|---|---|---|
| `429` with an `X-RS` header naming a challenge | the request shield wants its browser check | a normal post (`HTMLFormElement.prototype.submit`), which passes the check |
| not OK | an error | "Something went wrong", as media shows it |
| a whole HTML document | the kernel answered with a page | the browser goes to `response.url` |
| a fragment | the collected-information answer | shown in place |

Never submit by script to a kernel view media does not submit that way: the views answer HTML pages, not JSON. For
data writes from JavaScript use the GraphQL mutations through `@exponentialcms/write`, as the inline editor does.

## Adding a form

1. Pick a form that needs nothing from the session, or whose session data the session end point gives.
2. Copy media's template markup into a component.
3. Add its page to `MODULE_PAGES` ([Module pages](module-pages.md)), switch it on in `enabledModules`.
4. Compare the page, then post it on both sides and compare the answers: they must be the same PHP page.

## See also

- [Contact forms](contact-forms.md)
- [Pages drawn for one session](session-pages.md)
- [The search page in React](search-page.md)
- [Forms (kernel API)](../forms.md)
