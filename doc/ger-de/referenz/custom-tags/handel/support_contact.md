# Kontakt zum Kundenservice (`support_contact`)

Wie der Kundenservice erreichbar ist: Telefon, E-Mail, Servicezeiten und eine Kontaktseite.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `support_contact` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `support_agent` |
| schema.org | `ContactPoint` (telephone ← phone, email ← email, hoursAvailable ← hours, url ← url) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `phone` | Telefonnummer | Text | nein |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-Mail-Adresse | Text | nein |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |
| `hours` | Öffnungszeiten | Mehrzeiliger Text | nein |  | höchstens 400 Zeichen |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="support_contact" custom:title="Spring sale" custom:phone="+49 40 123456" custom:email="shop@example.com" custom:hours="Mon to Fri 9:00 to 18:00" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/support_contact.tpl`, Wurzelelement `<section class="exp-tag exp-tag-support-contact">` mit `data-exp-tag="support_contact"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
