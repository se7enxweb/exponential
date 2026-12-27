# Vertragszusammenfassung (`contract_summary`)

Die wesentlichen Vertragsbedingungen vor Abschluss: Preis, Laufzeit, Kündigungsfrist und Verlängerung.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `contract_summary` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `file-earmark-text` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `price` | Preis | Zahl | nein |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `period` | Abrechnungszeitraum | Auswahl | nein | `month` | `month`, `year`, `week`, `day`, `once` |
| `term` | Laufzeit in Monaten | Zahl | nein |  | 1 bis 600 |
| `notice_period` | Kündigungsfrist | Text | nein |  | höchstens 80 Zeichen |
| `auto_renewal` | Verlängert sich automatisch | Ja/Nein | nein | `false` |  |
| `info_url` | Adresse weiterer Informationen | Adresse | nein |  |  |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="contract_summary" custom:title="Spring sale" custom:price="49.90" custom:info_url="https://www.example.com/info"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/contract_summary.tpl`, Wurzelelement `<section class="exp-tag exp-tag-contract-summary">` mit `data-exp-tag="contract_summary"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
