# Stempelkarte (`stamp_card`)

Eine Stempelkarte mit gesammelten Stempeln und den für die Belohnung nötigen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `stamp_card` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `clipboard2-check` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `stamps` | Benötigte Stempel | Zahl | nein | `10` | 1 bis 50 |
| `collected` | Gesammelte Stempel | Zahl | nein | `0` | 0 bis 50 |
| `reward` | Belohnung | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="stamp_card" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/stamp_card.tpl`, Wurzelelement `<section class="exp-tag exp-tag-stamp-card">` mit `data-exp-tag="stamp_card"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
