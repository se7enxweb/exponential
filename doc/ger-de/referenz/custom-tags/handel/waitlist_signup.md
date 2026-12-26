# Anmeldung zur Warteliste (`waitlist_signup`)

Ein Formular, um sich auf die Warteliste für ein noch nicht verfügbares Produkt oder Angebot zu setzen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `waitlist_signup` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `hourglass_top` |
| Ausgaben | web, e-mail (`email/waitlist_signup.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `list` | ID der Newsletter-Liste | Zahl | ja |  | 1 bis 2147483647 |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="waitlist_signup" custom:title="Spring sale" custom:text="Sign up and get our best offers first." custom:list="108" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/waitlist_signup.tpl`, Wurzelelement `<section class="exp-tag exp-tag-waitlist-signup">` mit `data-exp-tag="waitlist_signup"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/waitlist_signup.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
