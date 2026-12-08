# Contact forms (ng_contact_form)

> Exponential React · developer and operations guide · [All pages](README.md)

The contact form of the media site is an information collector: its inputs are named after the ids of the content
object's attributes (`ContentObjectAttribute_ezstring_data_text_<id>`). `react_media` draws it with those exact names,
read from the API's `Content.formFields`, and posts it to the kernel's `content/action` as media's form does. This page
explains the data, the markup and the submit.

## The media side

| Template | Part |
|---|---|
| `override/templates/node/view/full/full_ng_contact_form.tpl` | the page: header, intro, the form in its payload view |
| `content/views/payload/ng_contact_form.tpl` | the form: sender fields, honeypot, consents, hidden fields, button |
| `content/datatype/collect/ezstring.tpl`, `ezemail.tpl`, `eztext.tpl`, `ezboolean.tpl` | one input per datatype |

## The data: one query of its own

`CONTACT_FORM_QUERY` in `ssr/src/data.ts` runs only for `ng_contact_form`:

```graphql
query ReactMediaContactForm($alias: String!) { node(urlAlias: $alias) { id location { id }
  ... on ng_contact_form { title full_intro { xml } body { xml } honeypot_field_name honeypot_field_label
                           gdpr_consent_label { xml } newsletter_1_label { xml } }
  formFields(all: true) { identifier attributeId name datatype required collector rows value checked } } }
```

`formFields` is a kernel field ("GraphQL Content.formFields, the information collector fields a form posts"); it gives
the attribute id each input must be named after. A kernel without it fails this query, and only this page declines
(`contact form: ...`); a form without fields declines with `contact form: no fields`.

`toContactForm()` builds `ContactFormData`: the sender fields (`sender_first_name`, `sender_last_name`,
`sender_email`, `sender_message`), the honeypot, the GDPR consent (required) and the newsletter consent, the referer
field, the node and object ids, and the action `aliasHref(prefix, 'content/action')`.

## The markup

`content/ContactForm.tsx` writes media's form, field for field:

```tsx
<form name="contactform" method="post" action={form.action} role="form" className="embed-form js-form-embed">
  {/* sender fields through CollectInput: ezstring, ezemail, eztext as media's collect templates write them */}
  <input type="hidden" name="ContentNodeID" value={form.nodeId} />
  <input type="hidden" name="ContentObjectID" value={form.objectId} />
  <input type="hidden" name="ViewMode" value="payload" />
  <input type="hidden" name="ActionCollectInformation" value="1" />
  <input className="btn btn-primary" type="submit" value="Send form" />
</form>
```

| Datatype | Input name |
|---|---|
| `ezstring` | `ContentObjectAttribute_ezstring_data_text_<id>` |
| `ezemail`, `eztext` | `ContentObjectAttribute_data_text_<id>` |
| `ezboolean` (consents) | `ContentObjectAttribute_data_boolean_<id>` |

## The submit

Without JavaScript, the form posts and the kernel answers with the collected-information page.

With JavaScript, `ContactForm` does what media's embed form script does: `validate()` marks and focuses the first
invalid field (`aria-invalid`), then the form is sent with `fetch()`, and `embedAnswer()` decides:

- a request shield challenge (`429` with `X-RS`): a normal post, which passes the browser check and sends the form;
- a fragment: shown in place of the form, scrolled into view;
- a whole page: the browser opens it;
- an error: "Something went wrong", as media writes it.

## Checking a contact form

1. Compare the page as usual ([The parity gate](parity-gate.md)): the input names carry the attribute ids, so a
   difference there means the form would lose data.
2. Post it on both sides with the same values and compare the answers; both must land on the collected-information
   page and the kernel must have stored both submissions.
3. Repeat with JavaScript off.
4. Remove the test submissions afterwards in the administration.

## See also

- [Forms post to the kernel](forms-post-to-kernel.md)
- [Full views](full-views.md)
- [The request shield and forms (kernel guide)](../../guides/request-shield.md)
- [Forms (kernel API)](../forms.md)
