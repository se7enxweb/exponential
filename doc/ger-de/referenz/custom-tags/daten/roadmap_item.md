# Roadmap-Punkt (`roadmap_item`)

Ein Punkt einer Roadmap mit Status und Zielzeitraum.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `flag` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=roadmap_item` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `status` | Status | Auswahl | Vorgabe `planned`; `planned` (Geplant), `in_progress` (In Arbeit), `done` (Erledigt), `cancelled` (Abgesagt) |
| `target` | Zielzeitraum | Text | –60 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="roadmap_item" custom:title="Example" custom:target="Q2 2027"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/roadmap_item.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
