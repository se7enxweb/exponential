# Auktionslos (`auction_lot`)

Ein Artikel in einer Auktion mit aktuellem Gebot, Zahl der Gebote und verbleibender Zeit.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `auction_lot` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `hammer` |
| Skript | `customtags/exp-countdown.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/auction_lot.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |
| `current_bid` | Aktuelles Gebot | Zahl | ja |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `bids` | Gebote | Zahl | nein |  | 0 bis 100000000 |
| `deadline` | Endet am | Datum | ja |  |  |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="auction_lot" custom:title="Spring sale" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front" custom:current_bid="120" custom:deadline="2027-03-31" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/auction_lot.tpl`, Wurzelelement `<article class="exp-tag exp-tag-auction-lot">` mit `data-exp-tag="auction_lot"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/auction_lot.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<article>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
