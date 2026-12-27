# Bestellschlusshinweis (`order_cutoff_notice`)

Der letzte Bestelltag für eine Lieferung vor einem Feiertag oder Datum.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `order_cutoff_notice` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `calendar-event` |
| Skript | `customtags/exp-countdown.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/order_cutoff_notice.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `date` | Datum | Datum | ja |  |  |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="order_cutoff_notice" custom:date="2027-03-31" custom:title="Spring sale">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/order_cutoff_notice.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-order-cutoff-notice">` mit `data-exp-tag="order_cutoff_notice"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/order_cutoff_notice.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
