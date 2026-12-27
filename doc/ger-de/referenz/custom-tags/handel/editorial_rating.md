# Redaktionelle Bewertung (`editorial_rating`)

Die Bewertung eines Produkts durch die Redaktion, mit Gesamtnote und Platz für Kriterien.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `editorial_rating` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` (`rating_criteria`, `pros_and_cons`) |
| Symbol | `clipboard-check` |
| schema.org | `Review` (itemReviewed ← item, author ← author, datePublished ← date, reviewBody ← @content) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `item` | Bewertetes Produkt | Text | ja |  | höchstens 160 Zeichen |
| `rating` | Bewertung von 5 | Zahl | ja |  | 0 bis 5 |
| `author` | Autor | Text | nein |  | höchstens 120 Zeichen |
| `date` | Datum | Datum | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="editorial_rating" custom:item="Example" custom:rating="4.5" custom:author="A. Customer"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/editorial_rating.tpl`, Wurzelelement `<section class="exp-tag exp-tag-editorial-rating">` mit `data-exp-tag="editorial_rating"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
