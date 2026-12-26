# Energieausweis (`energy_certificate`)

Die Energiekennwerte eines Gebäudes, wie sie Immobilienanzeigen nennen müssen: Klasse, Bedarf und Ausweisart.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `energy_certificate` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `energy_savings_leaf` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `building_class` | Energieeffizienzklasse des Gebäudes | Auswahl | ja | `a_plus` | `a_plus`, `a`, `b`, `c`, `d`, `e`, `f`, `g`, `h` |
| `energy_value` | Energiebedarf in kWh/(m²·a) | Zahl | nein |  | 0 bis 1000 |
| `year` | Jahr | Zahl | nein |  | 1800 bis 2200 |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="energy_certificate" custom:building_class="a_plus"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/energy_certificate.tpl`, Wurzelelement `<div class="exp-tag exp-tag-energy-certificate">` mit `data-exp-tag="energy_certificate"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
