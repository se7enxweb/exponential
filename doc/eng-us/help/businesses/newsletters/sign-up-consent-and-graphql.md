---
title: Sign-up consent and the newsletter on the GraphQL API
audience: businesses, admin, developer, sales-marketing
category: business-solutions
order: 45
summary: What cjw_newsletter 5.0.0 changes at sign-up - a consent text with a version and a box to tick, the same answer for every address, a mail limit per address - and how a headless front end offers sign-up, confirmation and unsubscribe through the GraphQL API of Exponential 6.0.15, with anonymous calls, rate limits and events.
keywords: consent text, consent version, ConsentSettings, sign-up, subscribe form, double opt-in, same answer for every address, rate limit, SubscribeLimitPerAddress, GraphQL, headless, newsletterSubscribe, newsletterConfirm, newsletterUnsubscribe, PublicListList, ConfirmUrl, anonymous mutations, API key, webhooks, events
type: help
---
# Sign-up consent and the newsletter on the GraphQL API

Can you show which text a subscriber agreed to? Can a headless front end offer the newsletter sign-up? This page
answers both. It is for the person responsible for consent, for the administrator, and for the developer of a front
end. Everything here needs **cjw_newsletter 5.0.0** or later; the GraphQL part also needs **Exponential 6.0.15 or
later** with the GraphQL API switched on.

> **Note**
> This page describes what the software shows and records. It is not legal advice. Have the consent wording reviewed
> by your lawyer or data protection officer.

## Contents

1. [The consent text on the subscribe form](#the-consent-text-on-the-subscribe-form)
2. [Setting the text and its version](#setting-the-text-and-its-version)
3. [What is recorded](#what-is-recorded)
4. [The same answer for every address](#the-same-answer-for-every-address)
5. [Mail limit per address](#mail-limit-per-address)
6. [The newsletter on the GraphQL API](#the-newsletter-on-the-graphql-api)
7. [Anonymous calls](#anonymous-calls)
8. [Rate limits of the API](#rate-limits-of-the-api)
9. [Events for webhooks and subscriptions](#events-for-webhooks-and-subscriptions)
10. [Consent and API checklist](#consent-and-api-checklist)

## The consent text on the subscribe form

The subscribe form (`/newsletter/subscribe`) now shows a consent text with a box. The visitor must tick the box to
sign up. If a list has its own text, the form shows that text too, each with its own box.

The form sends the version of the text it showed. What if you changed the text while the visitor had the form open?
The sign-up is refused, and the visitor sees the form again with the current text. Nothing is stored or sent.

The double opt-in stays as it is: the subscription counts only after the visitor clicks the link in the confirmation
mail ([Opt-in and consent](opt-in-and-consent.md#double-opt-in-for-public-sign-ups)).

## Setting the text and its version

The text lives in `cjw_newsletter.ini [ConsentSettings]`, per siteaccess (one text per language) or for the whole
installation in `settings/override/cjw_newsletter.ini.append.php`:

```ini
[ConsentSettings]
# raise the version whenever the text changes
Version=2026-12
# plain text; empty: the package's default text, translated into the siteaccess's language
Text=Yes, I would like to receive the newsletter of Example Ltd. by e-mail ...
# a list's own text and version, by its content object id (both needed)
ListVersion[123]=members-1
ListText[123]=Yes, I would like to receive the members' newsletter ...
```

- The shipped settings have `Version=1` and an empty `Text`: a short default text in English and German. Review it
  and set your own.
- An empty `Version=` switches the consent off. The form then asks for none, as before 5.0.0, and the API offers no
  list.
- **Raise `Version` every time you change `Text`.** Otherwise one version on the subscriptions names two different
  texts.

Clear the INI cache after a change (`php bin/php/ezcache.php --clear-tag=ini`).

## What is recorded

- Every new subscription stores the consent version and the channel: `form` or `graphql`. The subscription page of
  the administration shows it in the row **Consent** as `<version> (<channel>)`.
- With the e-mail preferences of Exponential 6.0.15, the [consent log](opt-in-and-consent.md#the-consent-log) gets a
  row for the sign-up: source `signup`, action `pending`, and the exact text with its version and channel.
- The confirmation and the unsubscribe are recorded as before.

## The same answer for every address

Can a stranger find out whether an address is on your list by trying to subscribe it? No.

- The form checks every field (a list chosen, a valid address, the consent box) before it looks the address up. A
  known address and a new one get the same warnings and the same page.
- A new address gets the opt-in mail.
- A known address gets an information mail with the link to its settings page. Nothing about that person changes:
  not the lists, not the name, not the interests.
- A blacklisted or suppressed address gets no mail, and the page still looks the same.

The GraphQL API answers the same way ([below](#the-newsletter-on-the-graphql-api)).

## Mail limit per address

Each address gets at most **3 sign-up mails a day** by default: opt-in and information mails, through the form and
the API together. Over the limit, no further mail goes out, and the page stays the same.

```ini
[GraphQLSettings]
SubscribeLimitPerAddress=3
SubscribeLimitPerAddressWindow=86400
```

The limit uses the rate limiter of the GraphQL API of Exponential 6.0.15. A kernel without it has no such limit on the
form.

## The newsletter on the GraphQL API

A headless front end (Next.js, Nuxt, Astro, an app) can offer sign-up, confirmation and unsubscribe through the site's
GraphQL API (`/api/graphql`). The same code serves the HTML form, so both check the same, answer the same and record
the same consent ([GraphQL API](../../../features/6.0/graphql.md)).

Requirements:

- Exponential 6.0.15 or later with the API on (`./console exp:graphql:enable`).
- The lists the API offers, named per siteaccess in `cjw_newsletter.ini [GraphQLSettings] PublicListList[]` (content
  object ids). Until you name one, the schema shows nothing of the newsletter.
- A consent text for each offered list. A named list without one is left out, with a warning in the log.

Optional: `ConfirmUrl` lets the mails of an API sign-up link to your front end's confirmation page. It must be an
`https:` address with `{hash}` in it:

```ini
[GraphQLSettings]
PublicListList[]=123
ConfirmUrl=https://front.example.org/newsletter/confirm/{hash}
```

What a front end calls:

| Call | Answer |
|---|---|
| `{ newsletterLists { id name consent { version text } } }` | The offered lists with the consent text and version to show |
| `newsletterSubscribe(email:, lists:, consentVersion:)` | `ACCEPTED` for every valid sign-up, whatever the address's state |
| `newsletterConfirm(hash:)` | `CONFIRMED` and the ids of the lists |
| `newsletterUnsubscribe(hash:)` | `UNSUBSCRIBED`, also when the subscription has ended already |

```graphql
mutation ($email: String!, $lists: [NewsletterListChoice!]!, $version: String!) {
  newsletterSubscribe(email: $email, lists: $lists, consentVersion: $version) { status }
}
```

The front end shows exactly the text `newsletterLists` returns and names its version in `newsletterSubscribe`. A
sign-up with an older version is refused with `BAD_USER_INPUT`, and the message names the current version. The links
in the newsletters themselves, and one-click unsubscribe in mail programs, still point to the site.

The full reference, with the schema, the errors and examples in `curl` and JavaScript, is the package's
[graphql.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.0.0/doc/graphql.md).

## Anonymous calls

Visitors of a front end are not signed in. The newsletter's three mutations change no content, work only on the
public lists, have their own rate limits and answer the same for every address. So they are open to anonymous callers,
while `graphql.ini [GraphQLSettings] AnonymousMutations` for content stays `disabled`.

With **Exponential 6.0.15 or later** and **cjw_newsletter 5.0.0**, a visitor's browser can call
`newsletterSubscribe`, `newsletterConfirm` and `newsletterUnsubscribe` directly, without signing in. The kernel lets a
schema extension name its own mutations that are open to anonymous callers, and the newsletter names exactly these
three. Every other rule stays: mutations switched on, `POST` only, the form token for a request with a session. A request
that also contains a content mutation is still refused with `FORBIDDEN`. The Anonymous role still needs the newsletter
policies `newsletter/subscribe`, `newsletter/configure` and `newsletter/unsubscribe`, as for the HTML pages.

An option, not a requirement: the front end's server (a Next.js route handler, a Nuxt server route) can call the API
with a personal API key that has the scope `graphql:write`, for example to limit per visitor itself. Raise
`SubscribeLimitPerClient` for that key, because all its calls count as one caller, and keep the limit per address. Do
not set `AnonymousMutations=enabled` for the newsletter: it opens every content mutation to the role Anonymous.

Never put an API key into code that runs in the visitor's browser.

## Rate limits of the API

Besides the API's own request limits:

| Setting (`[GraphQLSettings]`) | Default | Counts |
|---|---|---|
| `SubscribeLimitPerClient`, `SubscribeLimitPerClientWindow` | 10 per 3600 s | Sign-ups per caller (IP address, user or API key) |
| `HashLimitPerClient`, `HashLimitPerClientWindow` | 30 per 3600 s | Confirm and unsubscribe calls per caller |
| `SubscribeLimitPerAddress`, `SubscribeLimitPerAddressWindow` | 3 per 86400 s | Sign-up mails per address, form and API together |

Over a caller limit the answer is `RATE_LIMITED`, with the seconds to wait, and nothing is stored or sent. Over the
address limit the answer stays `ACCEPTED`, so the limit gives nothing away. `0` switches a limit off.

## Events for webhooks and subscriptions

When a subscription is confirmed or ended, through any channel (the site, the API, the administration, mail-in), the
newsletter writes an event of the kind `mutation` to the GraphQL event journal:
`newsletterSubscriptionConfirmed` or `newsletterUnsubscribed`, with the list. The event names the list, never the
person. An import writes no events.

A webhook that receives them, for example for a CRM:

```ini
[GraphQLWebhook_crm]
URL=https://crm.example.org/hooks/newsletter
Events[]=mutation
ClassList[]=cjw_newsletter_list
```

How webhooks and subscriptions work in general:
[GraphQL API, Real time](../../../features/6.0/graphql.md#real-time-webhooks-and-subscriptions).

## Consent and API checklist

- [ ] cjw_newsletter 5.0.0 or later installed.
- [ ] Your own consent text set per language, reviewed by your lawyer or data protection officer.
- [ ] A rule in your team: every change of the text raises `Version`.
- [ ] A test sign-up shows the version and the channel `form` on the subscription page and a row in the consent log.
- [ ] For a front end: Exponential 6.0.15 or later, API on, `PublicListList[]` and `ConfirmUrl` set.
- [ ] The Anonymous role holds `newsletter/subscribe`, `newsletter/configure` and `newsletter/unsubscribe`; a sign-up from the browser without signing in works.
- [ ] Webhooks filtered with `ClassList[]=cjw_newsletter_list` where you want only newsletter events.

## Related pages

- [Newsletters for businesses](README.md)
- [Opt-in and consent](opt-in-and-consent.md)
- [Lists and subscriptions](lists-and-subscriptions.md)
- [GraphQL API](../../../features/6.0/graphql.md)
- [Consent and forms](../security/consent-and-forms.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
