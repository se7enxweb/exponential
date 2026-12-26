# Hinweis auf Mitgliederinhalt (`paywall`)

Ein Hinweis, dass der Rest eines Textes für Abonnenten ist, mit Links zum Abonnieren und Anmelden.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `paywall` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `lock` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | ja |  | höchstens 120 Zeichen |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `secondary_url` | Zweite Linkadresse | Adresse | nein |  |  |
| `secondary_label` | Zweiter Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="paywall" custom:title="Spring sale" custom:text="Sign up and get our best offers first." custom:url="https://www.example.com/offer" custom:label="Shop now" custom:secondary_url="https://www.example.com/details" custom:secondary_label="Details"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/paywall.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-paywall">` mit `data-exp-tag="paywall"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
