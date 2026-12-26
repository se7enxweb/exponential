# Öffnungszeiten des Geschäfts (`store_hours_cta`)

Die Öffnungszeiten eines Geschäfts, mit einem Hinweis zu Feiertagen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `store_hours_cta` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `schedule` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `hours` | Öffnungszeiten | Mehrzeiliger Text | ja |  | höchstens 400 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="store_hours_cta" custom:title="Spring sale" custom:hours="Mon to Fri 9:00 to 18:00"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/store_hours_cta.tpl`, Wurzelelement `<section class="exp-tag exp-tag-store-hours-cta">` mit `data-exp-tag="store_hours_cta"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
