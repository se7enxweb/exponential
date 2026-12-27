# Produktkennungen (`product_identifier`)

Artikelnummer, GTIN und Herstellerteilenummer eines Produkts im Satz.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `product_identifier` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `qr-code` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `sku` | Artikelnummer | Text | nein |  | höchstens 64 Zeichen |
| `gtin` | GTIN | Text | nein |  | `[0-9]{8,14}` |
| `mpn` | Herstellerteilenummer | Text | nein |  | höchstens 64 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="product_identifier" custom:sku="EX-1001" custom:gtin="4006381333931"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_identifier.tpl`, Wurzelelement `<span class="exp-tag exp-tag-product-identifier">` mit `data-exp-tag="product_identifier"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
