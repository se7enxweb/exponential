# Risikoregister (`risk_matrix`)

Ein Register von Risiken mit Eintrittswahrscheinlichkeit und Auswirkung von 1 bis 5, ihrer Punktzahl und der geplanten Maßnahme; hohe Werte sind im Text markiert.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `exclamation-triangle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=risk_matrix` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Risiken: Wahrscheinlichkeit, Auswirkung, Maßnahme | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="risk_matrix" custom:data="Supplier fails=2,5,Second supplier;Key person leaves=3,3,Documentation"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/risk_matrix.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
