# Produktbewertung (`product_rating_summary`)

Die durchschnittliche Bewertung eines Produkts mit der Zahl der Bewertungen und einem Link dazu.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `product_rating_summary` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `star` |
| schema.org | `AggregateRating` (ratingValue ← rating, reviewCount ← review_count) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `rating` | Bewertung von 5 | Zahl | ja |  | 0 bis 5 |
| `review_count` | Anzahl der Bewertungen | Zahl | nein |  | 0 bis 100000000 |
| `url` | Linkadresse | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="product_rating_summary" custom:rating="4.5" custom:review_count="128" custom:url="https://www.example.com/offer"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_rating_summary.tpl`, Wurzelelement `<div class="exp-tag exp-tag-product-rating-summary">` mit `data-exp-tag="product_rating_summary"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
