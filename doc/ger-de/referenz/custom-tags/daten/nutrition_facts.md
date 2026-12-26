# Nährwerte (`nutrition_facts`)

Die Nährwerte einer Portion: Energie, Fett, Kohlenhydrate, Zucker, Eiweiß, Ballaststoffe und Salz.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=nutrition_facts` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `NutritionInformation` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `serving` | Portionsgröße | Text | –60 |
| `calories` | Energie | Zahl | 0– |
| `fat` | Fett | Zahl | 0– |
| `saturated_fat` | Gesättigte Fettsäuren | Zahl | 0– |
| `carbohydrates` | Kohlenhydrate | Zahl | 0– |
| `sugar` | Zucker | Zahl | 0– |
| `protein` | Eiweiß | Zahl | 0– |
| `fiber` | Ballaststoffe | Zahl | 0– |
| `salt` | Salz | Zahl | 0– |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="nutrition_facts" custom:serving="100 g"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/nutrition_facts.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
