# Fortschrittsbalken (`progress_bar`)

Zeigt, wie weit eine Aufgabe oder ein Projekt ist, als Balken mit dem Prozentwert in Worten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `hourglass-split` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=progress_bar` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `label` | Beschriftung | Text | Pflicht; –200 |
| `value` | Erledigt | Zahl | Pflicht; 0– |
| `max` | Gesamt | Zahl | Vorgabe `100`; 0– |
| `variant` | Farbe | Auswahl | Vorgabe `accent`; `accent` (Akzent), `success` (Erfolg), `warning` (Warnung) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="progress_bar" custom:label="Translation of the manual" custom:value="64"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/progress_bar.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
