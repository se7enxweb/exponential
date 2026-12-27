# Energielabel (`energy_label`)

Die EU-Energieeffizienzklasse eines Produkts mit Link zum Produktdatenblatt.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `energy_label` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `lightning-charge` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `energy_class` | Energieeffizienzklasse | Auswahl | ja | `a` | `a`, `b`, `c`, `d`, `e`, `f`, `g` |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="energy_label" custom:energy_class="a" custom:info_url="https://www.example.com/info"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/energy_label.tpl`, Wurzelelement `<div class="exp-tag exp-tag-energy-label">` mit `data-exp-tag="energy_label"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
