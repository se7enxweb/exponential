# Preisspanne (`price_range`)

Eine Preisspanne vom niedrigsten bis zum höchsten Preis im Satz.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `price_range` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `payments` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `price_from` | Preis ab | Zahl | ja |  | 0 bis 1000000000 |
| `price_to` | Preis bis | Zahl | ja |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="price_range" custom:price_from="19" custom:price_to="99"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/price_range.tpl`, Wurzelelement `<span class="exp-tag exp-tag-price-range">` mit `data-exp-tag="price_range"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
