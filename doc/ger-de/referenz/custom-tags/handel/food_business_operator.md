# Lebensmittelunternehmer (`food_business_operator`)

Name und Anschrift des für ein Lebensmittel verantwortlichen Unternehmens, wie es die Kennzeichnungsregeln verlangen.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `food_business_operator` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `none` |
| Symbol | `building-gear` |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `operator` | Verantwortliches Unternehmen | Text | ja |  | höchstens 200 Zeichen |
| `address` | Adresse | Mehrzeiliger Text | ja |  | höchstens 300 Zeichen |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="food_business_operator" custom:operator="Example" custom:address="Example Street 1, 20095 Hamburg"></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/food_business_operator.tpl`, Wurzelelement `<div class="exp-tag exp-tag-food-business-operator">` mit `data-exp-tag="food_business_operator"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<div>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
