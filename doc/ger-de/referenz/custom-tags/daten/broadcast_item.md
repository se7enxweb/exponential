# Sendung (`broadcast_item`)

Eine Sendung in einem Sendeplan mit Beginn, Titel, Folge und ob sie live ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `play-fill` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=broadcast_item` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `start` | Beginn | Text | Pflicht; –5 |
| `title` | Titel | Text | Pflicht; –200 |
| `episode` | Folge | Text | –100 |
| `live` | Live | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="broadcast_item" custom:start="20:15" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/broadcast_item.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
