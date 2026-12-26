# Aufgabe (`action_item`)

Eine in einer Sitzung oder einem Plan vereinbarte Aufgabe mit Verantwortlichem, Fälligkeit und Status.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `check2-square` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=action_item` einschalten |
| Inline | nein (Block) |
| Inhalt | Text und Inline-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `owner` | Verantwortlich | Text | –100 |
| `due` | Fällig | Datum |  |
| `status` | Status | Auswahl | Vorgabe `open`; `open` (Offen), `in_progress` (In Arbeit), `done` (Erledigt) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="action_item">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/action_item.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
