# Lernziel (`learning_objective`)

Etwas, das Lernende nach einer Einheit können, mit einem Handlungsverb und auf Wunsch der Stufe der Bloomschen Taxonomie.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check-circle-fill` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=learning_objective` einschalten |
| Inline | nein (Block) |
| Inhalt | Text und Inline-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `level` | Denkstufe | Auswahl | Vorgabe ``; `` (Ohne Angabe), `remember` (Erinnern), `understand` (Verstehen), `apply` (Anwenden), `analyze` (Analysieren), `evaluate` (Bewerten), `create` (Erschaffen) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="learning_objective">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/learning_objective.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
