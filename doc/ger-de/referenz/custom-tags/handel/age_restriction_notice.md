# Hinweis auf Altersbeschränkung (`age_restriction_notice`)

Ein Hinweis, dass ein Produkt nur ab einem Mindestalter verkauft wird.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `age_restriction_notice` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `no_adult_content` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `age` | Mindestalter | Zahl | ja | `18` | 0 bis 21 |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="age_restriction_notice" custom:age="18">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/age_restriction_notice.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-age-restriction-notice">` mit `data-exp-tag="age_restriction_notice"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
