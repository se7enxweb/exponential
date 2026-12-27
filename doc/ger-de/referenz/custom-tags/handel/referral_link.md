# Empfehlungsprogramm (`referral_link`)

Ein Freunde-werben-Angebot mit der Prämie und einem persönlichen Code zum Kopieren.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `referral_link` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `person-plus` |
| Skript | `customtags/exp-copy-text.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/referral_link.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `reward` | Belohnung | Text | nein |  | höchstens 200 Zeichen |
| `code` | Code | Text | nein |  | höchstens 40 Zeichen; `[A-Za-z0-9_-]{1,40}` |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="referral_link" custom:title="Spring sale" custom:code="SPRING25" custom:url="https://www.example.com/offer" custom:label="Shop now" custom:terms_url="https://www.example.com/terms"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/referral_link.tpl`, Wurzelelement `<section class="exp-tag exp-tag-referral-link">` mit `data-exp-tag="referral_link"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/referral_link.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
