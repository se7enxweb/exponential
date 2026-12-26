# Antwort (`qa_answer`)

Eine Antwort auf eine Frage, mit Autor, Datum und Stimmen; eine akzeptierte Antwort ist als solche markiert.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `reply` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=qa_answer` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `author` | Autor | Text | –120 |
| `date` | Datum | Datum |  |
| `votes` | Stimmen | Zahl | 0– |
| `accepted` | Akzeptierte Antwort | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="qa_answer"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/qa_answer.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
