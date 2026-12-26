# Rabattkennzeichen (`discount_badge`)

Ein Rabatt in Prozent, etwa minus 20 Prozent, im Satz oder auf einem Produkt.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `discount_badge` |
| Im Standardsatz | ja |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `percent` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `percent` | Rabatt in Prozent | Zahl | ja |  | 0 bis 100 |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="discount_badge" custom:percent="25"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/discount_badge.tpl`, Wurzelelement `<span class="exp-tag exp-tag-discount-badge">` mit `data-exp-tag="discount_badge"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
