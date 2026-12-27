# Gegenüberstellung (`feature_comparison`)

Zwei Optionen nebeneinander, etwa wir und die anderen, jede mit Namen und kurzem Text.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `feature_comparison` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `arrow-left-right` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `left_name` | Erste Option | Text | ja |  | höchstens 120 Zeichen |
| `left_text` | Text der ersten Option | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `right_name` | Zweite Option | Text | ja |  | höchstens 120 Zeichen |
| `right_text` | Text der zweiten Option | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="feature_comparison" custom:title="Spring sale" custom:left_name="Example" custom:right_name="Example"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/feature_comparison.tpl`, Wurzelelement `<section class="exp-tag exp-tag-feature-comparison">` mit `data-exp-tag="feature_comparison"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
