# Content.formFields: forms that post to the kernel

> Exponential React · developer and operations guide · [All pages](README.md)

A form drawn by React must post exactly what the PHP form posts, or the kernel ignores the input. For information
collection forms (the contact form `ng_contact_form`, polls) the inputs are named after content object attribute
ids, such as `ContentObjectAttribute_ezstring_data_text_<id>`. The GraphQL field `Content.formFields` (PR 478) gives
those ids and everything else a form needs. This page describes the field and how `react_media` builds media's
contact form from it.

## The field

```graphql
formFields(all: Boolean = false): [FormField!]!
```

"Its information collector fields (a form: contact form, poll), in the order of the class; empty for content that
collects nothing. `all: true` lists every field (a form view also names other fields in its inputs)."

| `FormField` field | Type | Meaning |
|---|---|---|
| `identifier` | String | the class attribute identifier (`sender_email`) |
| `attributeId` | Int! | the content object attribute id the input is named after |
| `name`, `description` | String | the attribute's name and description (labels) |
| `datatype` | String | `ezstring`, `eztext`, `ezemail`, `ezboolean` ... |
| `required` | Boolean! | the field must be filled |
| `collector` | Boolean! | the field is an information collector |
| `rows` | Int | rows of a text area |
| `value`, `checked` | String, Boolean | the stored default |

It is a field of every content type, read with the usual read rights; no feature set has to be switched on.

## The query react_media sends

```graphql
query ReactMediaContactForm($alias: String!) { node(urlAlias: $alias) { id location { id }
  ... on ng_contact_form { title full_intro { xml } body { xml } honeypot_field_name honeypot_field_label
                           gdpr_consent_label { xml } newsletter_1_label { xml } }
  formFields(all: true) { identifier attributeId name datatype required collector rows value checked } } }
```

It is a query of its own, so a kernel without `Content.formFields` declines only the contact page
(`contact form: <error>`), and a form without fields declines with `contact form: no fields`.

## From fields to media's inputs

`toContactForm()` in `ssr/src/data.ts` and `ssr/src/content/ContactForm.tsx`:

| media input | Name written by React |
|---|---|
| sender first name, last name (`ezstring`) | `ContentObjectAttribute_ezstring_data_text_<attributeId>` |
| sender e-mail (`ezemail`) | `ContentObjectAttribute_data_text_<attributeId>` (`type="email"`) |
| message (`eztext`) | `ContentObjectAttribute_data_text_<attributeId>` (a text area with `rows`) |
| GDPR and newsletter consent (`ezboolean`, when collecting) | `ContentObjectAttribute_data_boolean_<attributeId>` |
| honeypot | `ContentObjectAttribute_ezstring_data_text_<attributeId>`, `tabIndex=-1` |
| referer (when collecting) | hidden, value `"<prefix>/<alias>"` with its quotes, as `{$node.url|ezurl}` writes it |

And the hidden fields every collection form posts:

```html
<input type="hidden" name="ContentNodeID" value="..." />
<input type="hidden" name="ContentObjectID" value="..." />
<input type="hidden" name="ViewMode" value="payload" />
<input type="hidden" name="ActionCollectInformation" value="1" />
```

The form posts to `<prefix>/content/action` (`aliasHref(config.prefix, 'content/action')`), as media's.

## Sending

- **Without JavaScript**: a normal post to `content/action`; the kernel validates, collects and answers with its page.
- **With JavaScript**: the form is submitted by `fetch()` like media's embed form script
  (`utilities/form/submit.js`), with `new FormData(form)`. `embedAnswer()` in `ssr/src/lib.ts` decides what follows:

| Answer | What happens |
|---|---|
| 429 with `X-RS: challenge` (the request shield's browser check) | a normal form post instead, which passes the check |
| a whole page (`content/collectedinfo`, where the kernel redirects) | the page is opened |
| a fragment (the form with its messages) | it takes the form's place |
| an error | media's "Something went wrong" message |

Validation, required fields, mail sending and the result page stay entirely with the kernel.

## Try it

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"contact\") { formFields { identifier attributeId datatype required } } }"}'
```

## See also

- [Contact forms (ng_contact_form)](contact-forms.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
- [The request shield and the SSR service](request-shield-interplay.md)
- [Forms (kernel feature set)](../forms.md)
- [GraphQL API reference](../graphql-reference.md)
