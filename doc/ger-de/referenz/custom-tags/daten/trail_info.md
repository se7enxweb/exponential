# Wanderweg (`trail_info`)

Eine Wander- oder Radroute mit Länge, Anstieg, Dauer, Schwierigkeit, Start und Ziel.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `signpost-split` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=trail_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `length` | Länge | Zahl | 0– |
| `ascent` | Anstieg | Zahl | 0– |
| `hours` | Dauer | Zahl | 0– |
| `difficulty` | Schwierigkeit | Auswahl | Vorgabe `moderate`; `easy` (Leicht), `moderate` (Mittel), `difficult` (Schwer) |
| `start` | Start | Text | –100 |
| `finish` | Ziel | Text | –100 |
| `circular` | Rundweg | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="trail_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/trail_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
