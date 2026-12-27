# Aktionsschaltfläche (`cta_button`)

Eine einzelne, hervorgehobene Schaltfläche, die zum nächsten Schritt führt.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `cta_button` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `smart_button` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | ja |  | höchstens 60 Zeichen |
| `emphasis` | Betonung | Auswahl | nein | `primary` | `primary`, `secondary`, `outline` |
| `size` | Größe | Auswahl | nein | `medium` | `medium`, `small`, `large` |
| `alignment` | Ausrichtung | Auswahl | nein | `start` | `start`, `center`, `end` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="cta_button" custom:url="https://www.example.com/offer" custom:label="Shop now"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cta_button.tpl`, Wurzelelement `<p class="exp-tag exp-tag-cta-button">` mit `data-exp-tag="cta_button"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<p>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
