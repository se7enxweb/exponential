# Feedback-Frage (`customer_feedback_prompt`)

Eine kurze Frage wie „War das hilfreich?“ mit einem Ja- und einem Nein-Link.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `customer_feedback_prompt` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `hand-thumbs-up` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `question` | Frage | Text | ja |  | höchstens 200 Zeichen |
| `yes_url` | Adresse für Ja | Adresse | ja |  |  |
| `no_url` | Adresse für Nein | Adresse | ja |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="customer_feedback_prompt" custom:question="Was this page helpful?" custom:yes_url="https://www.example.com/" custom:no_url="https://www.example.com/"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/customer_feedback_prompt.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-customer-feedback-prompt">` mit `data-exp-tag="customer_feedback_prompt"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
