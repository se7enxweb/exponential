# Pressezitat (`press_quote`)

Ein Zitat aus einer Zeitung, Zeitschrift oder Testseite, mit Quelle und Link.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `press_quote` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `chat-square-quote` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `quote` | Zitat | Mehrzeiliger Text | ja |  | höchstens 800 Zeichen |
| `source` | Quelle | Text | ja |  | höchstens 120 Zeichen |
| `date` | Datum | Datum | nein |  |  |
| `url` | Linkadresse | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="press_quote" custom:quote="Delivery was fast and the support team was great." custom:source="Example Magazine" custom:url="https://www.example.com/offer"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/press_quote.tpl`, Wurzelelement `<figure class="exp-tag exp-tag-press-quote">` mit `data-exp-tag="press_quote"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<figure>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
