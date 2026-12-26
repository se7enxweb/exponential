# Kundenbewertung (`customer_review`)

Eine Bewertung eines Produkts oder einer Dienstleistung durch einen Kunden, mit Bewertung, Autor und Datum.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `customer_review` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `reviews` |
| schema.org | `Review` (name ← title, reviewBody ← @content, author ← author) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `rating` | Bewertung von 5 | Zahl | ja |  | 0 bis 5 |
| `author` | Autor | Text | ja |  | höchstens 120 Zeichen |
| `date` | Datum | Datum | nein |  |  |
| `item` | Bewertetes Produkt | Text | nein |  | höchstens 160 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="customer_review" custom:title="Spring sale" custom:rating="4.5" custom:author="A. Customer"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/customer_review.tpl`, Wurzelelement `<article class="exp-tag exp-tag-customer-review">` mit `data-exp-tag="customer_review"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
