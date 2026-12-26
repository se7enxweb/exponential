# Pressekontakt (`press_contact`)

Der Kontakt für Journalisten: Name, Telefon und E-Mail.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `press_contact` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `contact_mail` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | Text | ja |  | höchstens 120 Zeichen |
| `job_title` | Funktion | Text | nein |  | höchstens 120 Zeichen |
| `phone` | Telefonnummer | Text | nein |  | `\+?[0-9][0-9 ()/.-]{2,29}` |
| `email` | E-Mail-Adresse | Text | nein |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="press_contact" custom:name="Pro plan" custom:job_title="Head of purchasing" custom:phone="+49 40 123456" custom:email="shop@example.com"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/press_contact.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-press-contact">` mit `data-exp-tag="press_contact"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
