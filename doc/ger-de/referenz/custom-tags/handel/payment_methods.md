# Zahlungsarten (`payment_methods`)

Die Zahlungsarten, die der Shop annimmt, als Liste von Namen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `payment_methods` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `credit_card` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `methods` | Zahlungsarten (durch ; getrennt) | Text | ja | `card;paypal;sepa;invoice` | `[a-z0-9_]+(;[a-z0-9_]+)*` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="payment_methods" custom:title="Spring sale" custom:methods="card;paypal;sepa;invoice"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/payment_methods.tpl`, Wurzelelement `<section class="exp-tag exp-tag-payment-methods">` mit `data-exp-tag="payment_methods"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
