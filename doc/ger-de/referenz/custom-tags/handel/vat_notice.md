# Mehrwertsteuerhinweis (`vat_notice`)

Der gesetzliche Hinweis zu einem Preis: inklusive oder zuzüglich Mehrwertsteuer, zuzüglich oder ohne Versandkosten.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `vat_notice` |
| Im Standardsatz | ja |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `info` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `kind` | Art | Auswahl | nein | `incl_vat` | `incl_vat`, `excl_vat`, `incl_vat_plus_shipping`, `incl_vat_free_shipping`, `vat_exempt` |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="vat_notice" custom:info_url="https://www.example.com/info"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/vat_notice.tpl`, Wurzelelement `<span class="exp-tag exp-tag-vat-notice">` mit `data-exp-tag="vat_notice"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
