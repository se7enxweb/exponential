# Tabellenstand (`standings_table`)

Der Tabellenstand einer Liga oder eines Wettbewerbs: Rang, Team, Spiele, Siege, Unentschieden, Niederlagen und Punkte.

Jede Zeile ist `team=spiele,siege,unentschieden,niederlagen`, in der Reihenfolge der Tabelle; die Punkte werden berechnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list-task` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=standings_table` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Teams | Mehrzeiliger Text | Pflicht; –8000 |
| `win_points` | Punkte für einen Sieg | Zahl | Vorgabe `3`; 0–10 |
| `draw_points` | Punkte für ein Unentschieden | Zahl | Vorgabe `1`; 0–10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="standings_table" custom:data="FC North=10,7,2,1;City United=10,6,3,1;Riverside=10,5,1,4"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/standings_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
