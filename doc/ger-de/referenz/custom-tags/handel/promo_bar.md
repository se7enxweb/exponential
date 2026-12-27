# Aktionsleiste (`promo_bar`)

Eine schmale Leiste oben auf der Seite mit einer kurzen Aktion, die der Leser schließen kann.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `promo_bar` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `megaphone` |
| Skript | `customtags/exp-dismiss.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/promo_bar.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |
| `color` | Farbe | Farbtoken | nein |  | ColorTokens[] |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="promo_bar" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/promo_bar.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-promo-bar">` mit `data-exp-tag="promo_bar"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/promo_bar.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
