# Trainingsplan (`exercise_plan`)

Ein Trainingsplan mit Ziel, Niveau und Häufigkeit; die Übungen stehen darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `lightning` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=exercise_plan` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `howto_step`, `workout_set` |
| schema.org | `ExercisePlan` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `goal` | Ziel | Text | –200 |
| `level` | Niveau | Auswahl | Vorgabe ``; `` (Alle), `beginner` (Einsteiger), `intermediate` (Fortgeschritten), `expert` (Experte) |
| `per_week` | Einheiten pro Woche | Zahl | 1–14 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="exercise_plan"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/exercise_plan.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
