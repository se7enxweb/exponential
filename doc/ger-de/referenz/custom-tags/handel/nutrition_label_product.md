# Nährwerte (`nutrition_label_product`)

Die Nährwerte eines Lebensmittels je 100 g oder je Portion.

Ein Tag der Bibliothek benutzerdefinierter Tags, Familie **commerce** (Handel und Marketing), seit 6.0.15. Das Format beschreibt die [Referenz der Tag-Definition](../../custom-tag-definition.md); alle Tags der Familie listet die [Übersicht](README.md).

| Eigenschaft | Wert |
| --- | --- |
| Kennung | `nutrition_label_product` |
| Im Standardsatz | nein |
| Im Satz (inline) | nein |
| Inhalt | `block` |
| Symbol | `egg-fried` |
| schema.org | `NutritionInformation` (servingSize ← serving) |
| Ausgaben | web, e-mail, print, feed, api |

## Attribute

| Attribut | Bezeichnung | Typ | Pflicht | Standard | Werte |
| --- | --- | --- | --- | --- | --- |
| `title` | Titel | Text | nein |  | höchstens 120 Zeichen |
| `serving` | Portionsgröße | Text | nein |  | höchstens 60 Zeichen |
| `calories` | Energie in kcal | Zahl | nein |  | 0 bis 100000 |
| `fat` | Fett in g | Zahl | nein |  | 0 bis 10000 |
| `carbohydrates` | Kohlenhydrate in g | Zahl | nein |  | 0 bis 10000 |
| `sugar` | Zucker in g | Zahl | nein |  | 0 bis 10000 |
| `protein` | Eiweiß in g | Zahl | nein |  | 0 bis 10000 |
| `salt` | Salz in g | Zahl | nein |  | 0 bis 10000 |

## Beispiel

So speichert der Editor den Tag im XML-Text (ezxmltext):

```xml
<custom name="nutrition_label_product" custom:title="Spring sale"><paragraph>Text of the tag.</paragraph></custom>
```

## Darstellung

- Web: `design/standard/templates/content/datatype/view/ezxmltags/nutrition_label_product.tpl`, Wurzelelement `<section class="exp-tag exp-tag-nutrition-label-product">` mit `data-exp-tag="nutrition_label_product"`; Stile aus `stylesheets/customtags/commerce.css` mit den Design-Tokens, heller und dunkler Modus.
- E-Mail, Druck, Feeds: dasselbe Template ohne Skripte und Stylesheet-Links.
- Jeder Wert wird für seinen Kontext maskiert; Adressen nur mit erlaubten Schemata.

## Barrierefreiheit

Native Elemente (`<section>`), ein Titel benennt den Bereich über `aria-labelledby`, Fokusrahmen sichtbar, Ziele mindestens 24 × 24 Pixel, Kontrast nach WCAG 2.2 AA in hellem und dunklem Modus, keine Bewegung bei `prefers-reduced-motion`. Bedeutung hängt nie nur an der Farbe.
