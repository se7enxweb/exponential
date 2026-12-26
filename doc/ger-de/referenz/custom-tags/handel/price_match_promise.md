# Tiefpreisgarantie (`price_match_promise`)

Ein Versprechen, einen anderswo gefundenen niedrigeren Preis anzugleichen, mit den Bedingungen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `price_match_promise` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `price_check` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="price_match_promise" custom:title="Spring sale" custom:terms_url="https://www.example.com/terms"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/price_match_promise.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-price-match-promise">` mit `data-exp-tag="price_match_promise"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
