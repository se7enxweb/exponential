# Reparierbarkeitsindex (`repairability_score`)

Der Reparierbarkeitsindex eines Geräts von 10, mit Link zu den Details.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `repairability_score` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `build` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `repair_score` | Reparierbarkeitsindex von 10 | Zahl | ja |  | 0 bis 10 |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="repairability_score" custom:repair_score="1" custom:info_url="https://www.example.com/info"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/repairability_score.tpl`, Wurzelelement `<div class="exp-tag exp-tag-repairability-score">` mit `data-exp-tag="repairability_score"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
