# Werbekennzeichnung (`ad_disclosure`)

Ein deutlicher Hinweis, dass ein Inhalt Werbung ist, gesponsert ist, Affiliate-Links enthält oder ein Geschenk war.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `ad_disclosure` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `megaphone` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `kind` | Art | Auswahl | nein | `advertising` | `advertising`, `sponsored`, `affiliate`, `gifted`, `partnership` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="ad_disclosure" custom:kind="advertising">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/ad_disclosure.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-ad-disclosure">` mit `data-exp-tag="ad_disclosure"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
