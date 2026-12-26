# Kampagnenlink (`utm_link`)

Ein Link im Satz, an dessen Adresse Kampagnenparameter (Quelle, Medium, Name) angehängt werden.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `utm_link` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `inline` |
| Symbol | `link` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `url` | Linkadresse | Adresse | ja |  |  |
| `utm_source` | Kampagnenquelle | Text | ja |  | `[A-Za-z0-9_.-]{1,60}` |
| `utm_medium` | Kampagnenmedium | Text | ja |  | `[A-Za-z0-9_.-]{1,60}` |
| `utm_campaign` | Kampagnenname | Text | ja |  | `[A-Za-z0-9_.-]{1,60}` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="utm_link" custom:url="https://www.example.com/offer" custom:utm_source="newsletter" custom:utm_medium="email" custom:utm_campaign="spring">Text</custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/utm_link.tpl`, Wurzelelement `<span class="exp-tag exp-tag-utm-link">` mit `data-exp-tag="utm_link"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
