# Vertrauenszahl (`social_proof_stat`)

Eine Zahl, die Vertrauen zeigt, etwa die Zahl der Kunden, mit Beschriftung.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `social_proof_stat` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `groups` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `value` | Zahl | Zahl | ja |  | 0 bis 1000000000000 |
| `suffix` | Zusatz | Text | nein |  | höchstens 20 Zeichen |
| `caption` | Beschriftung | Text | ja |  | höchstens 160 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="social_proof_stat" custom:value="1" custom:caption="Example"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/social_proof_stat.tpl`, Wurzelelement `<div class="exp-tag exp-tag-social-proof-stat">` mit `data-exp-tag="social_proof_stat"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
