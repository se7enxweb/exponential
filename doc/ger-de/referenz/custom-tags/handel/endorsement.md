# Empfehlung (`endorsement`)

Eine Empfehlung einer Expertin oder bekannten Person, mit Foto und Funktion.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `endorsement` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `hand-thumbs-up` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `quote` | Zitat | Mehrzeiliger Text | ja |  | höchstens 800 Zeichen |
| `author` | Autor | Text | ja |  | höchstens 120 Zeichen |
| `job_title` | Funktion | Text | nein |  | höchstens 120 Zeichen |
| `image` | Bildadresse | Adresse | nein |  | https |
| `alt` | Bildbeschreibung | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="endorsement" custom:quote="Delivery was fast and the support team was great." custom:author="A. Customer" custom:job_title="Head of purchasing" custom:image="https://www.example.com/images/product.jpg" custom:alt="The product from the front"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/endorsement.tpl`, Wurzelelement `<figure class="exp-tag exp-tag-endorsement">` mit `data-exp-tag="endorsement"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<figure>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
