# Verifizierter Kauf (`verified_purchase_badge`)

Eine Kennzeichnung, dass eine Bewertung von einem Kunden stammt, der das Produkt gekauft hat, im Satz.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `verified_purchase_badge` |
| Im Standardsatz | nein |
| Im Satz (inline) | ja |
| Inhalt | `none` |
| Symbol | `patch-check` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<paragraph>Our price: <custom name="verified_purchase_badge"></custom></paragraph>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/verified_purchase_badge.tpl`, Wurzelelement `<span class="exp-tag exp-tag-verified-purchase-badge">` mit `data-exp-tag="verified_purchase_badge"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<span>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
