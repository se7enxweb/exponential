# Hinweis zu Zoll und Einfuhrabgaben (`duty_and_customs_note`)

Ein Hinweis zu Zöllen und Einfuhrsteuern bei Lieferungen ins Ausland.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `duty_and_customs_note` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `public` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `region` | Region | Text | nein |  | höchstens 200 Zeichen |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="duty_and_customs_note" custom:region="Germany and Austria" custom:info_url="https://www.example.com/info">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/duty_and_customs_note.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-duty-and-customs-note">` mit `data-exp-tag="duty_and_customs_note"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
