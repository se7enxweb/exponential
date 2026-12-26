# Rückgabebedingungen (`returns_policy_box`)

Wie viele Tage der Leser hat, ein Produkt zurückzugeben, und ob die Rücksendung kostenlos ist.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `returns_policy_box` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `assignment_return` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `days` | Tage | Zahl | ja | `30` | 0 bis 3650 |
| `free_returns` | Kostenlose Rücksendung | Ja/Nein | nein | `false` |  |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="returns_policy_box" custom:title="Spring sale" custom:days="30" custom:info_url="https://www.example.com/info"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/returns_policy_box.tpl`, Wurzelelement `<section class="exp-tag exp-tag-returns-policy-box">` mit `data-exp-tag="returns_policy_box"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
