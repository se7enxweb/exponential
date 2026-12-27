# Webinar-Anmeldung (`webinar_signup`)

Eine Online-Veranstaltung mit Datum, Uhrzeit und Dauer und einem Link zur Anmeldung.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `webinar_signup` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `camera-video` |
| schema.org | `Event` (name ← title, startDate ← date, url ← url, description ← @content) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `date` | Datum | Datum | ja |  |  |
| `time` | Uhrzeit | Text | nein |  | höchstens 40 Zeichen |
| `duration` | Dauer | Text | nein |  | höchstens 80 Zeichen |
| `organizer` | Veranstalter | Text | nein |  | höchstens 120 Zeichen |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="webinar_signup" custom:title="Spring sale" custom:date="2027-03-31" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/webinar_signup.tpl`, Wurzelelement `<section class="exp-tag exp-tag-webinar-signup">` mit `data-exp-tag="webinar_signup"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
