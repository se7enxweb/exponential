# Zielfortschritt (`goal_progress`)

Zeigt einen erreichten Betrag im Vergleich zum Ziel, etwa gesammelte Spenden oder Unterschriften, mit Anteil und Rest.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `flag` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=goal_progress` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `label` | Ziel | Text | Pflicht; –200 |
| `reached` | Erreicht | Zahl | Pflicht; 0– |
| `goal` | Zielbetrag | Zahl | Pflicht; 0– |
| `unit` | Einheit | Text | –20 |
| `deadline` | Frist | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="goal_progress" custom:label="New roof for the club house" custom:reached="18400" custom:goal="25000"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/goal_progress.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
