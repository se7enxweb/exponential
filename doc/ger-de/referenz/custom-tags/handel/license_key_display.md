# Lizenzschlüssel (`license_key_display`)

Ein Software-Lizenzschlüssel zum Kopieren, mit Produkt und Version.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `license_key_display` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `key` |
| Skript | `customtags/exp-copy-text.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/license_key_display.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `name` | Name | Text | nein |  | höchstens 120 Zeichen |
| `code` | Code | Text | ja |  | höchstens 40 Zeichen; `[A-Za-z0-9_-]{1,40}` |
| `version` | Version | Text | nein |  | höchstens 40 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="license_key_display" custom:name="Pro plan" custom:code="SPRING25"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/license_key_display.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-license-key-display">` mit `data-exp-tag="license_key_display"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/license_key_display.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
