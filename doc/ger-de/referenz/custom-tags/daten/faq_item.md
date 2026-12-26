# Frage und Antwort (`faq_item`)

Eine Frage mit ihrer Antwort in einer Liste häufiger Fragen; der Leser klappt die Antwort auf.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `chat-square-text` |
| Im Standard-Set | ja |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Question` (Microdata) |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `question` | Frage | Text | Pflicht; –300 |
| `open` | Anfangs geöffnet | Ja/Nein | Vorgabe `false` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="faq_item" custom:question="How long does delivery take?"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/faq_item.tpl` und `.../ezxmltags/email/faq_item.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
