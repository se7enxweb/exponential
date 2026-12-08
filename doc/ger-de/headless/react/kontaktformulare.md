# Kontaktformulare (ng_contact_form)

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Das Kontaktformular der media-Site ist ein Informationssammler: Seine Eingabefelder sind nach den IDs der Attribute
des Inhaltsobjekts benannt (`ContentObjectAttribute_ezstring_data_text_<id>`). `react_media` stellt es mit genau
diesen Namen dar, gelesen aus `Content.formFields` der API, und sendet es wie das Formular von media an
`content/action` des Kernels. Diese Seite erklärt Daten, Markup und Absenden.

## Die Seite von media

| Template | Teil |
|---|---|
| `override/templates/node/view/full/full_ng_contact_form.tpl` | die Seite: Kopf, Einleitung, das Formular in seiner Payload-Ansicht |
| `content/views/payload/ng_contact_form.tpl` | das Formular: Absenderfelder, Honeypot, Einwilligungen, versteckte Felder, Button |
| `content/datatype/collect/ezstring.tpl`, `ezemail.tpl`, `eztext.tpl`, `ezboolean.tpl` | ein Eingabefeld pro Datentyp |

## Die Daten: eine eigene Abfrage

`CONTACT_FORM_QUERY` in `ssr/src/data.ts` läuft nur für `ng_contact_form`:

```graphql
query ReactMediaContactForm($alias: String!) { node(urlAlias: $alias) { id location { id }
  ... on ng_contact_form { title full_intro { xml } body { xml } honeypot_field_name honeypot_field_label
                           gdpr_consent_label { xml } newsletter_1_label { xml } }
  formFields(all: true) { identifier attributeId name datatype required collector rows value checked } } }
```

`formFields` ist ein Kernel-Feld („GraphQL Content.formFields, the information collector fields a form posts“); es
liefert die Attribut-ID, nach der jedes Eingabefeld benannt sein muss. Ein Kernel ohne dieses Feld lässt die Abfrage
scheitern, und nur diese Seite lehnt ab (`contact form: ...`); ein Formular ohne Felder lehnt mit
`contact form: no fields` ab.

`toContactForm()` baut `ContactFormData`: die Absenderfelder (`sender_first_name`, `sender_last_name`,
`sender_email`, `sender_message`), den Honeypot, die DSGVO-Einwilligung (Pflicht) und die Newsletter-Einwilligung, das
Referer-Feld, die Knoten- und Objekt-IDs und die Action `aliasHref(prefix, 'content/action')`.

## Das Markup

`content/ContactForm.tsx` schreibt das Formular von media, Feld für Feld:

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

| Datentyp | Name des Eingabefelds |
|---|---|
| `ezstring` | `ContentObjectAttribute_ezstring_data_text_<id>` |
| `ezemail`, `eztext` | `ContentObjectAttribute_data_text_<id>` |
| `ezboolean` (Einwilligungen) | `ContentObjectAttribute_data_boolean_<id>` |

## Das Absenden

Ohne JavaScript sendet das Formular ab, und der Kernel antwortet mit der Seite der gesammelten Informationen.

Mit JavaScript tut `ContactForm` dasselbe wie das Embed-Formularskript von media: `validate()` markiert und
fokussiert das erste ungültige Feld (`aria-invalid`), dann wird das Formular per `fetch()` gesendet, und
`embedAnswer()` entscheidet:

- eine Challenge des Request Shields (`429` mit `X-RS`): ein normales Absenden, das die Browserprüfung besteht und das
  Formular sendet;
- ein Fragment: wird anstelle des Formulars gezeigt und in den sichtbaren Bereich gescrollt;
- eine ganze Seite: der Browser öffnet sie;
- ein Fehler: „Something went wrong“, wie media es schreibt.

## Ein Kontaktformular prüfen

1. Vergleichen Sie die Seite wie üblich ([Das Paritäts-Gate](paritaets-gate.md)): Die Namen der Eingabefelder
   tragen die Attribut-IDs; ein Unterschied dort hieße, dass das Formular Daten verliert.
2. Senden Sie es auf beiden Seiten mit denselben Werten ab und vergleichen Sie die Antworten; beide müssen auf der
   Seite der gesammelten Informationen landen, und der Kernel muss beide Einsendungen gespeichert haben.
3. Wiederholen Sie das ohne JavaScript.
4. Entfernen Sie die Testeinsendungen danach in der Administration.

## Siehe auch

- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Vollansichten](vollansichten.md)
- [Der Request Shield (Kernel-Anleitung)](../../anleitungen/request-shield.md)
- [Formulare (Kernel-API)](../formulare.md)
