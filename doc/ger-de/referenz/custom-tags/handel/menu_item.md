# Gericht (`menu_item`)

Ein Gericht oder Getränk der Speisekarte mit Preis, Beschreibung und Allergenen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `menu_item` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `restaurant_menu` |
| schema.org | `MenuItem` (name ← name, description ← text) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | Text | ja |  | höchstens 120 Zeichen |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `allergens` | Allergene (durch ; getrennt) | Text | nein |  | `[a-z0-9_]+(;[a-z0-9_]+)*` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="menu_item" custom:name="Pro plan" custom:text="Sign up and get our best offers first." custom:price="49.90" custom:allergens="gluten;milk;nuts"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/menu_item.tpl`, Wurzelelement `<div class="exp-tag exp-tag-menu-item">` mit `data-exp-tag="menu_item"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
