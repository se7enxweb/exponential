# Vertrauenssiegel (`trust_badge`)

Ein Siegel für sichere Zahlung, Verschlüsselung, ein Zertifikat oder eine Garantie, mit Link zu den Details.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `trust_badge` |
| Im Standardsatz | ja |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `patch-check` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `kind` | Art | Auswahl | nein | `secure_payment` | `secure_payment`, `encrypted`, `verified_shop`, `certified`, `guarantee`, `privacy` |
| `text` | Text | Mehrzeiliger Text | nein |  | höchstens 600 Zeichen |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="trust_badge" custom:text="Sign up and get our best offers first." custom:info_url="https://www.example.com/info"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/trust_badge.tpl`, Wurzelelement `<div class="exp-tag exp-tag-trust-badge">` mit `data-exp-tag="trust_badge"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
