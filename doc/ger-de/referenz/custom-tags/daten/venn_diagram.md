# Venn-Diagramm (`venn_diagram`)

Zeigt, wie sich zwei Gruppen überschneiden: die Mitglieder jeder Gruppe und beider.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `circle-half` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=venn_diagram` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `a_label` | Erste Gruppe | Text | Pflicht; –60 |
| `a_count` | Nur in der ersten Gruppe | Zahl | Vorgabe `0`; 0– |
| `b_label` | Zweite Gruppe | Text | Pflicht; –60 |
| `b_count` | Nur in der zweiten Gruppe | Zahl | Vorgabe `0`; 0– |
| `both_count` | In beiden Gruppen | Zahl | Vorgabe `0`; 0– |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="venn_diagram" custom:a_label="Read news" custom:b_label="Watch video"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/venn_diagram.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
