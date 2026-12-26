# Übung (`workout_set`)

Eine Übung eines Trainingsplans mit Sätzen, Wiederholungen, Gewicht und Pause.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-repeat` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=workout_set` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Übung | Text | Pflicht; –200 |
| `sets` | Sätze | Zahl | 1–50 |
| `reps` | Wiederholungen | Text | –20 |
| `load` | Gewicht | Text | –20 |
| `rest` | Pause in Sekunden | Zahl | 0–600 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="workout_set" custom:title="Example" custom:reps="10-12" custom:load="20 kg"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/workout_set.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
