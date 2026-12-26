# Fahrzeugangebot (`car_listing`)

Ein Auto oder anderes Fahrzeug zum Verkauf mit Marke, Modell, Baujahr, Kilometerstand, Kraftstoff und Preis.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `car_listing` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `directions_car` |
| schema.org | `Car` (brand ← make, model ← model, vehicleModelDate ← year, image ← image, url ← url) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `make` | Marke | Text | ja |  | höchstens 80 Zeichen |
| `model` | Modell | Text | nein |  | höchstens 80 Zeichen |
| `year` | Jahr | Zahl | nein |  | 1800 bis 2200 |
| `mileage` | Kilometerstand in km | Zahl | nein |  | 0 bis 10000000 |
| `fuel` | Kraftstoff | Auswahl | nein | `petrol` | `petrol`, `diesel`, `electric`, `hybrid`, `lpg`, `hydrogen` |
| `condition` | Zustand | Auswahl | nein | `new` | `new`, `used`, `refurbished` |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="car_listing" custom:make="Example" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:price="49.90" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/car_listing.tpl`, Wurzelelement `<article class="exp-tag exp-tag-car-listing">` mit `data-exp-tag="car_listing"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
