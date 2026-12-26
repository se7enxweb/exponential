# Verlängerungserinnerung (`renewal_reminder`)

Eine Erinnerung, dass ein Abo oder eine Lizenz zu einem Datum endet, mit Verlängerungslink.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `renewal_reminder` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `inline` |
| Symbol | `event_repeat` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `date` | Datum | Datum | ja |  |  |
| `url` | Linkadresse | Adresse | ja |  |  |
| `label` | Schaltflächentext | Text | nein |  | höchstens 60 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="renewal_reminder" custom:date="2027-03-31" custom:url="https://www.example.com/offer" custom:label="Shop now">Text</custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/renewal_reminder.tpl`, Wurzelelement `<aside class="exp-tag exp-tag-renewal-reminder">` mit `data-exp-tag="renewal_reminder"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<aside>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
