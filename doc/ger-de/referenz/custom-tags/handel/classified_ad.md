# Kleinanzeige (`classified_ad`)

Eine Kleinanzeige mit Artikel, Preis, Zustand, Ort und Kontakt.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `classified_ad` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `sell` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `condition` | Zustand | Auswahl | nein | `new` | `new`, `used`, `refurbished` |
| `location` | Ort | Text | nein |  | höchstens 200 Zeichen |
| `phone` | Telefonnummer | Text | nein |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-Mail-Adresse | Text | nein |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |
| `date` | Datum | Datum | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="classified_ad" custom:title="Spring sale" custom:price="49.90" custom:location="Hamburg" custom:phone="+49 40 123456" custom:email="shop@example.com"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/classified_ad.tpl`, Wurzelelement `<article class="exp-tag exp-tag-classified-ad">` mit `data-exp-tag="classified_ad"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
