# Content.formFields: Formulare, die an den Kernel senden

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Ein Formular aus React muss genau das senden, was das PHP-Formular sendet, sonst übergeht der Kernel die Eingabe. Bei
Formularen der Informationssammlung (das Kontaktformular `ng_contact_form`, Umfragen) sind die Eingaben nach den IDs
der Inhaltsobjekt-Attribute benannt, etwa `ContentObjectAttribute_ezstring_data_text_<id>`. Das GraphQL-Feld
`Content.formFields` (PR 478) liefert diese IDs und alles andere, was ein Formular braucht. Diese Seite beschreibt das
Feld und wie `react_media` daraus das Kontaktformular von media baut.

## Das Feld

```graphql
formFields(all: Boolean = false): [FormField!]!
```

„Its information collector fields (a form: contact form, poll), in the order of the class; empty for content that
collects nothing. `all: true` lists every field (a form view also names other fields in its inputs).“

| Feld von `FormField` | Typ | Bedeutung |
|---|---|---|
| `identifier` | String | der Bezeichner des Klassenattributs (`sender_email`) |
| `attributeId` | Int! | die ID des Inhaltsobjekt-Attributs, nach der die Eingabe benannt ist |
| `name`, `description` | String | Name und Beschreibung des Attributs (Beschriftungen) |
| `datatype` | String | `ezstring`, `eztext`, `ezemail`, `ezboolean` ... |
| `required` | Boolean! | das Feld muss ausgefüllt werden |
| `collector` | Boolean! | das Feld sammelt Informationen |
| `rows` | Int | Zeilen eines Textbereichs |
| `value`, `checked` | String, Boolean | der gespeicherte Vorgabewert |

Es ist ein Feld jedes Inhaltstyps, gelesen mit den üblichen Leserechten; kein Funktionsbereich muss eingeschaltet
werden.

## Die Abfrage von react_media

```graphql
query ReactMediaContactForm($alias: String!) { node(urlAlias: $alias) { id location { id }
  ... on ng_contact_form { title full_intro { xml } body { xml } honeypot_field_name honeypot_field_label
                           gdpr_consent_label { xml } newsletter_1_label { xml } }
  formFields(all: true) { identifier attributeId name datatype required collector rows value checked } } }
```

Es ist eine eigene Abfrage: Ein Kernel ohne `Content.formFields` lehnt so nur die Kontaktseite ab
(`contact form: <Fehler>`), und ein Formular ohne Felder lehnt mit `contact form: no fields` ab.

## Von den Feldern zu den Eingaben von media

`toContactForm()` in `ssr/src/data.ts` und `ssr/src/content/ContactForm.tsx`:

| Eingabe in media | Von React geschriebener Name |
|---|---|
| Vor- und Nachname des Absenders (`ezstring`) | `ContentObjectAttribute_ezstring_data_text_<attributeId>` |
| E-Mail des Absenders (`ezemail`) | `ContentObjectAttribute_data_text_<attributeId>` (`type="email"`) |
| Nachricht (`eztext`) | `ContentObjectAttribute_data_text_<attributeId>` (ein Textbereich mit `rows`) |
| Einwilligung DSGVO und Newsletter (`ezboolean`, wenn sammelnd) | `ContentObjectAttribute_data_boolean_<attributeId>` |
| Honeypot | `ContentObjectAttribute_ezstring_data_text_<attributeId>`, `tabIndex=-1` |
| Referer (wenn sammelnd) | versteckt, Wert `"<prefix>/<alias>"` mit Anführungszeichen, wie `{$node.url|ezurl}` ihn schreibt |

Dazu die versteckten Felder, die jedes Sammelformular sendet:

```html
<input type="hidden" name="ContentNodeID" value="..." />
<input type="hidden" name="ContentObjectID" value="..." />
<input type="hidden" name="ViewMode" value="payload" />
<input type="hidden" name="ActionCollectInformation" value="1" />
```

Das Formular sendet an `<prefix>/content/action` (`aliasHref(config.prefix, 'content/action')`), wie das von media.

## Absenden

- **Ohne JavaScript**: ein normales POST an `content/action`; der Kernel prüft, sammelt und antwortet mit seiner Seite.
- **Mit JavaScript**: Das Formular wird wie im Einbettungsskript von media (`utilities/form/submit.js`) per `fetch()`
  mit `new FormData(form)` gesendet. `embedAnswer()` in `ssr/src/lib.ts` entscheidet, wie es weitergeht:

| Antwort | Was geschieht |
|---|---|
| 429 mit `X-RS: challenge` (die Browserprüfung des Request Shields) | stattdessen ein normales POST, das die Prüfung besteht |
| eine ganze Seite (`content/collectedinfo`, wohin der Kernel weiterleitet) | die Seite wird geöffnet |
| ein Fragment (das Formular mit seinen Meldungen) | es tritt an die Stelle des Formulars |
| ein Fehler | die Meldung „Something went wrong“ von media |

Prüfung, Pflichtfelder, Mailversand und die Ergebnisseite bleiben ganz beim Kernel.

## Ausprobieren

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"contact\") { formFields { identifier attributeId datatype required } } }"}'
```

## Siehe auch

- [Kontaktformulare (ng_contact_form)](kontaktformulare.md)
- [Formulare senden an den Kernel](formulare-an-den-kernel.md)
- [Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md)
- [Formulare (Funktionsbereich des Kernels)](../formulare.md)
- [GraphQL-API-Referenz](../graphql-referenz.md)
