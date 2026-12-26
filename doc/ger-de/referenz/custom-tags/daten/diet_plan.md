# Ernährungsplan (`diet_plan`)

Ein Ernährungsplan mit Zweck, täglicher Energiemenge und Dauer; Mahlzeiten oder Regeln stehen darin.

Der Tag nennt Fakten; er ersetzt keinen fachlichen Rat.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list-task` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=diet_plan` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `nutrition_facts`, `howto_step` |
| schema.org | `Diet` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `purpose` | Zweck | Text | –200 |
| `calories` | Energie pro Tag | Zahl | 0–10000 |
| `weeks` | Dauer in Wochen | Zahl | 1–104 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="diet_plan" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/diet_plan.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
