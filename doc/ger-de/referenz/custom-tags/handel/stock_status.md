# Lagerstatus (`stock_status`)

Ob ein Produkt auf Lager, vorbestellbar oder ausverkauft ist, und ab wann es verfügbar ist.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `stock_status` |
| Im Standardsatz | ja |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `inventory` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `availability` | Verfügbarkeit | Auswahl | ja | `in_stock` | `in_stock`, `out_of_stock`, `preorder`, `backorder`, `limited`, `discontinued` |
| `date` | Datum | Datum | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="stock_status" custom:availability="in_stock"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/stock_status.tpl`, Wurzelelement `<span class="exp-tag exp-tag-stock-status">` mit `data-exp-tag="stock_status"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
