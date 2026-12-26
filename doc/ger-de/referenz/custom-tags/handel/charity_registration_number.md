# Registernummer der gemeinnützigen Organisation (`charity_registration_number`)

Die Registernummer einer gemeinnützigen Organisation und das Register, in dem sie eingetragen ist.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `charity_registration_number` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `badge` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `registration` | Registernummer | Text | ja |  | höchstens 60 Zeichen |
| `register` | Register | Text | nein |  | höchstens 160 Zeichen |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="charity_registration_number" custom:registration="Example" custom:info_url="https://www.example.com/info"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/charity_registration_number.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-charity-registration-number">` mit `data-exp-tag="charity_registration_number"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
