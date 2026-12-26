# Unterrichtsentwurf (`lesson_plan`)

Der Plan einer Unterrichtsstunde: Fach, Klassenstufe, Dauer, Ziele, Material und der Verlauf darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-text` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=lesson_plan` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `learning_objective`, `howto_step` |
| schema.org | `LearningResource` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `subject` | Fach | Text | –100 |
| `grade` | Klassenstufe oder Alter | Text | –40 |
| `minutes` | Dauer | Zahl | 1–600 |
| `materials` | Material | Mehrzeiliger Text | –1000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="lesson_plan" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/lesson_plan.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
