# Affiliate-Produktbox (`affiliate_product_box`)

Ein empfohlenes Produkt mit Links zu Partnershops, als Werbung gekennzeichnet.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `affiliate_product_box` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `storefront` |
| schema.org | `Product` (name ← name, image ← image, description ← @content) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | Text | ja |  | höchstens 120 Zeichen |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `merchant` | Shop | Text | nein |  | höchstens 120 Zeichen |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `secondary_url` | Zweite Linkadresse | Adresse | nein |  |  |
| `secondary_label` | Zweiter Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="affiliate_product_box" custom:name="Pro plan" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now" custom:secondary_url="https://www.example.com/details" custom:secondary_label="Details"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/affiliate_product_box.tpl`, Wurzelelement `<article class="exp-tag exp-tag-affiliate-product-box">` mit `data-exp-tag="affiliate_product_box"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
