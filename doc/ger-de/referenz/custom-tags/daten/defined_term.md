# Definierter Begriff (`defined_term`)

Markiert die Stelle im Text, an der ein Begriff definiert wird, auf Wunsch mit seiner Glossarseite verlinkt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bookmark` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=defined_term` einschalten |
| Inline | ja |
| Inhalt | nur Text |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `node` | Glossarseite | Knoten |  |
| `term` | Begriff wie im Glossar | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="defined_term">Text</custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/defined_term.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
