# Amtsinhaber (`office_holder`)

Eine Person in einem öffentlichen Amt mit Amt, Amtszeit, Partei sowie Vorgänger und Nachfolger.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person-badge` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=office_holder` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Person` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Name | Text | Pflicht; –200 |
| `office` | Amt | Text | Pflicht; –200 |
| `from_date` | Im Amt seit | Datum |  |
| `to_date` | Im Amt bis | Datum |  |
| `party` | Partei | Text | –100 |
| `predecessor` | Vorgänger | Text | –200 |
| `successor` | Nachfolger | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="office_holder" custom:title="Example" custom:office="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/office_holder.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
