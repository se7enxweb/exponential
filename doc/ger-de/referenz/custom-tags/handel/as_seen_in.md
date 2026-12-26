# Pressestimmen (`as_seen_in`)

Eine Liste von Medien, die über das Unternehmen berichtet haben, oft „Bekannt aus“.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `as_seen_in` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `newspaper` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="as_seen_in" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/as_seen_in.tpl`, Wurzelelement `<section class="exp-tag exp-tag-as-seen-in">` mit `data-exp-tag="as_seen_in"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
