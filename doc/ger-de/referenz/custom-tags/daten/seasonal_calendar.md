# Saisonkalender (`seasonal_calendar`)

In welchen Monaten etwas Saison hat, etwa Obst und Gemüse oder Vogelzug, als Tabelle der zwölf Monate.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=seasonal_calendar` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Einträge mit ihren Monaten (1 bis 12) | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="seasonal_calendar" custom:data="Asparagus=4,5,6;Strawberries=5,6,7;Apples=8,9,10,11"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/seasonal_calendar.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
