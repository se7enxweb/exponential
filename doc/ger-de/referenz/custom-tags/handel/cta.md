# Handlungsaufforderung (`cta`)

Eine Überschrift mit kurzem Text und einer oder zwei Schaltflächen, die zum Handeln auffordern.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `cta` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `hand-index` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `headline` | Überschrift | Text | ja |  | höchstens 160 Zeichen |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `secondary_url` | Zweite Linkadresse | Adresse | nein |  |  |
| `secondary_label` | Zweiter Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `color` | Farbe | Farbtoken | nein |  | ColorTokens[] |
| `alignment` | Ausrichtung | Auswahl | nein | `start` | `start`, `center`, `end` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="cta" custom:headline="Spring sale: 25 % off everything" custom:text="Sign up and get our best offers first." custom:url="https://www.example.com/offer" custom:label="Shop now" custom:secondary_url="https://www.example.com/details" custom:secondary_label="Details"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cta.tpl`, Wurzelelement `<section class="exp-tag exp-tag-cta">` mit `data-exp-tag="cta"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
