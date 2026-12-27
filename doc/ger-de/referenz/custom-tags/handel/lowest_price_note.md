# Niedrigster Vorpreis (`lowest_price_note`)

Der niedrigste Preis der letzten 30 Tage vor einer Preissenkung, wie es die EU-Preisregeln verlangen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `lowest_price_note` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `graph-down-arrow` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `price` | Preis | Zahl | ja |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `days` | Tage | Zahl | nein | `30` | 0 bis 3650 |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="lowest_price_note" custom:price="49.90" custom:days="30"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/lowest_price_note.tpl`, Wurzelelement `<span class="exp-tag exp-tag-lowest-price-note">` mit `data-exp-tag="lowest_price_note"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
