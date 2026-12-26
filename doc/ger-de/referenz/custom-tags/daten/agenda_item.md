# Programmpunkt (`agenda_item`)

Ein Programmpunkt mit Uhrzeit, Titel, Sprecher und Raum.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=agenda_item` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `start` | Beginn | Text | Pflicht; –5 |
| `end` | Ende | Text | –5 |
| `title` | Titel | Text | Pflicht; –200 |
| `speaker` | Sprecher | Text | –200 |
| `room` | Raum | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="agenda_item" custom:start="09:00" custom:end="09:45" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/agenda_item.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
