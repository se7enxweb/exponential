# Immobilienangebot (`property_listing_card`)

Ein Haus oder eine Wohnung zum Kauf oder zur Miete mit Preis, Zimmern, Wohnfläche, Lage und Bild.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `property_listing_card` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `house` |
| schema.org | `Offer` (name ← title, price ← price, image ← image, url ← url, description ← @content) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `offer` | Angebotsart | Auswahl | nein | `for_sale` | `for_sale`, `for_rent` |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `rooms` | Zimmer | Zahl | nein |  | 0 bis 1000 |
| `area` | Wohnfläche in m² | Zahl | nein |  | 0 bis 1000000 |
| `location` | Ort | Text | nein |  | höchstens 200 Zeichen |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="property_listing_card" custom:title="Spring sale" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:location="Hamburg" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/property_listing_card.tpl`, Wurzelelement `<article class="exp-tag exp-tag-property-listing-card">` mit `data-exp-tag="property_listing_card"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
