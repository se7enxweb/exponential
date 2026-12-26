# Entscheidungsmatrix (`decision_matrix`)

Bewertet Optionen nach gewichteten Kriterien und zeigt die gewichtete Summe jeder Option.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check2-square` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=decision_matrix` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `criteria` | Kriterien mit Gewichten | Text | Pflicht; –1000 |
| `data` | Bewertungen je Option | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="decision_matrix" custom:criteria="Price=3,Quality=2,Support=1" custom:data="Option A=4,3,5;Option B=3,5,2"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/decision_matrix.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
