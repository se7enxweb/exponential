# Statistik (`stat`)

Eine Zahl mit Beschriftung und Quelle, etwa eine Einwohnerzahl oder ein Anteil, eingegeben oder aus einer Datenquelle.

Mit `source` wird die Zahl aus der Quelle gelesen (bei JSON der Wert an `path`); `value` erscheint, wenn die Quelle nicht lesbar ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `123` |
| Im Standard-Set | ja |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `value` | Zahl | Text | –40 |
| `label` | Beschriftung | Text | Pflicht; –200 |
| `source_name` | Quelle | Text | –200 |
| `source` | Adresse der Quelle für die Zahl | Adresse (URL) | https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV) |
| `path` | Pfad in der Quelle | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="stat" custom:value="3.8 million" custom:label="inhabitants of Berlin"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/stat.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
