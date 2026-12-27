# Baufinanzierungsrechner (`mortgage_calculator`)

Ein Rechner für die Monatsrate einer Baufinanzierung aus Kaufpreis, Eigenkapital, Zins und Laufzeit.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `mortgage_calculator` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `calculator` |
| Skript | `customtags/exp-calculator.js` (braucht JavaScript) |
| Ausgaben | web, e-mail (Ersatzdarstellung), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `amount` | Betrag | Zahl | nein | `300000` | 0 bis 1000000000 |
| `deposit` | Anzahlung | Zahl | nein | `60000` | 0 bis 1000000000 |
| `rate` | Zinssatz in Prozent | Zahl | nein | `3.5` | 0 bis 100 |
| `years` | Jahre | Zahl | nein | `25` | 1 bis 100 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="mortgage_calculator" custom:title="Spring sale" custom:amount="1000" custom:deposit="500"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/mortgage_calculator.tpl`, Wurzelelement `<section class="exp-tag exp-tag-mortgage-calculator">` mit `data-exp-tag="mortgage_calculator"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail und Druck: die gemeinsame Ersatzdarstellung `customtag/fallback.tpl` (Titel und Text).
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
