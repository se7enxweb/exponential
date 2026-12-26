# Zeitleisteneintrag (`timeline_entry`)

Ein datiertes Ereignis einer Zeitleiste mit Titel; das Datum kann ein Jahr, ein Tag oder eine Spanne sein.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=timeline_entry` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `when` | Wann | Text | Pflicht; –60 |
| `date` | Genaues Datum | Datum |  |
| `title` | Titel | Text | Pflicht; –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="timeline_entry" custom:when="1999" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/timeline_entry.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
