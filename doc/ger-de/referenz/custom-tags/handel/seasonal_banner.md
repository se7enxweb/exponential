# Saisonaktion (`seasonal_banner`)

Eine Aktion zu einer Saison oder einem Anlass wie Black Friday, Ostern oder Schulanfang.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `seasonal_banner` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `celebration` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `season` | Saison oder Anlass | Auswahl | nein | `spring` | `spring`, `summer`, `autumn`, `winter`, `holiday`, `black_friday`, `cyber_monday`, `new_year`, `valentines_day`, `easter`, `back_to_school` |
| `headline` | Überschrift | Text | ja |  | höchstens 160 Zeichen |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="seasonal_banner" custom:headline="Spring sale: 25 % off everything" custom:text="Sign up and get our best offers first." custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/seasonal_banner.tpl`, Wurzelelement `<section class="exp-tag exp-tag-seasonal-banner">` mit `data-exp-tag="seasonal_banner"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
