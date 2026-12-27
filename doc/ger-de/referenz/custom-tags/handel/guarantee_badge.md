# Geld-zurück-Garantie (`guarantee_badge`)

Eine Geld-zurück-Garantie für eine Anzahl von Tagen, mit Link zu den Bedingungen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `guarantee_badge` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `currency-exchange` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `days` | Tage | Zahl | ja | `30` | 0 bis 3650 |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="guarantee_badge" custom:days="30" custom:title="Spring sale" custom:terms_url="https://www.example.com/terms">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/guarantee_badge.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-guarantee-badge">` mit `data-exp-tag="guarantee_badge"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
