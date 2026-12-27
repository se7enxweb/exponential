# Cashback-Angebot (`cashback_offer`)

Geld zurück nach einem Kauf, mit Betrag, Frist und Bedingungen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `cashback_offer` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `piggy-bank` |
| Skript | `customtags/exp-countdown.js` (nur Verbesserung, funktioniert ohne) |
| Ausgaben | web, e-mail (`email/cashback_offer.tpl`), print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `amount` | Betrag | Zahl | ja |  | 0 bis 1000000000 |
| `currency` | Währung | Auswahl | nein | `eur` | `eur`, `usd`, `gbp`, `chf`, `jpy`, `cad`, `aud`, `sek`, `nok`, `dkk`, `pln`, `czk`, `inr`, `cny`, `brl` |
| `deadline` | Endet am | Datum | nein |  |  |
| `terms_url` | Adresse der Bedingungen | Adresse | nein |  |  |
| `url` | Linkadresse | Adresse | nein |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="cashback_offer" custom:title="Spring sale" custom:amount="1000" custom:terms_url="https://www.example.com/terms" custom:url="https://www.example.com/offer" custom:label="Shop now"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/cashback_offer.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-cashback-offer">` mit `data-exp-tag="cashback_offer"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail: `email/cashback_offer.tpl`, statisch, ohne Skript und ohne Formular.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
