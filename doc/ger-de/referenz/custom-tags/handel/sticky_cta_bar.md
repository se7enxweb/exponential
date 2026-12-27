# Haftende Aktionsleiste (`sticky_cta_bar`)

Eine Leiste mit Handlungsaufforderung, die beim Scrollen unten oder oben am Bildschirm bleibt, bis sie geschlossen wird.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `sticky_cta_bar` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `pin-angle` |
| Skript | `customtags/exp-dismiss.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/sticky_cta_bar.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `position` | Position | Auswahl | nein | `bottom` | `bottom`, `top` |
| `color` | Farbe | Farbtoken | nein |  | ColorTokens[] |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="sticky_cta_bar" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/sticky_cta_bar.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-sticky-cta-bar">` mit `data-exp-tag="sticky_cta_bar"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/sticky_cta_bar.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
