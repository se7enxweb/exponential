# Gutschein (`coupon`)

Ein Rabattcode zum Kopieren, mit dem Vorteil und der Gültigkeit.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `coupon` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `confirmation_number` |
| Skript | `customtags/exp-copy-text.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/coupon.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `code` | Code | Text | ja |  | höchstens 40 Zeichen; `[A-Za-z0-9_-]{1,40}` |
| `percent` | Rabatt in Prozent | Zahl | nein |  | 0 bis 100 |
| `valid_until` | Gültig bis | Datum | nein |  |  |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="coupon" custom:title="Spring sale" custom:code="SPRING25" custom:percent="25" custom:terms_url="https://www.example.com/terms" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/coupon.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-coupon">` mit `data-exp-tag="coupon"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/coupon.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
