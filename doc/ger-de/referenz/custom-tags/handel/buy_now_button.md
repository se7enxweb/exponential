# Sofort-kaufen-Schaltfläche (`buy_now_button`)

Eine Schaltfläche, die ein Produkt des Shops in den Warenkorb legt und den Warenkorb zur Bestellung öffnet.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `buy_now_button` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `shopping_cart_checkout` |
| Ausgaben | web, e-mail (`email/buy_now_button.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `object` | Objekt-ID des Produkts | Zahl | ja |  | 1 bis 2147483647 |
| `quantity` | Menge | Zahl | nein | `1` | 1 bis 10000 |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="buy_now_button" custom:object="57" custom:label="Shop now"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/buy_now_button.tpl`, Wurzelelement `<div class="exp-tag exp-tag-buy-now-button">` mit `data-exp-tag="buy_now_button"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/buy_now_button.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
