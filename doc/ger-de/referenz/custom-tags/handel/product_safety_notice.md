# Produktsicherheitsinformationen (`product_safety_notice`)

Hersteller, Anschrift und Kontakt sowie die Sicherheitshinweise eines Produkts, wie es die EU-Produktsicherheitsregeln verlangen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `product_safety_notice` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `health_and_safety` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `manufacturer` | Hersteller | Text | ja |  | höchstens 200 Zeichen |
| `address` | Adresse | Mehrzeiliger Text | nein |  | höchstens 300 Zeichen |
| `email` | E-Mail-Adresse | Text | nein |  | `[^@\s<>"]+@[^@\s<>"]+\.[a-z]{2,}` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="product_safety_notice" custom:title="Spring sale" custom:manufacturer="Example" custom:address="Example Street 1, 20095 Hamburg" custom:email="shop@example.com"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/product_safety_notice.tpl`, Wurzelelement `<section class="exp-tag exp-tag-product-safety-notice">` mit `data-exp-tag="product_safety_notice"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
