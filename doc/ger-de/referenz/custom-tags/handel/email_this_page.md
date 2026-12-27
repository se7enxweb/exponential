# Seite per E-Mail senden (`email_this_page`)

Ein Link im Satz, der eine neue E-Mail mit der Adresse der Seite öffnet.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `email_this_page` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `inline` |
| Symbol | `envelope` |
| Skript | `customtags/exp-share.js` (braucht JavaScript) |
| Ausgaben | web, e-mail (Ersatzdarstellung), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Linkadresse | Adresse | nein |  |  |
| `share_text` | Text zum Teilen | Text | nein |  | höchstens 200 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="email_this_page" custom:url="https://www.example.com/offer">Text</custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/email_this_page.tpl`, Wurzelelement `<span class="exp-tag exp-tag-email-this-page">` mit `data-exp-tag="email_this_page"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail und Druck: die gemeinsame Ersatzdarstellung `customtag/fallback.tpl` (Titel und Text).
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
