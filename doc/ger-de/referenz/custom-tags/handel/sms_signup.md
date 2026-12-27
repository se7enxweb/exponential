# SMS-Anmeldung (`sms_signup`)

Wie man sich für Angebote per SMS anmeldet: das Stichwort und die Kurzwahl.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `sms_signup` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `chat-left-dots` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `keyword` | Stichwort | Text | ja |  | höchstens 30 Zeichen |
| `short_code` | Kurzwahl | Text | ja |  | `[0-9]{3,8}` |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="sms_signup" custom:keyword="Example" custom:short_code="Example" custom:terms_url="https://www.example.com/terms">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sms_signup.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-sms-signup">` mit `data-exp-tag="sms_signup"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
