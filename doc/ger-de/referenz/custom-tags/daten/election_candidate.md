# Kandidat (`election_candidate`)

Ein Kandidat einer Wahl mit Partei, Wahlkreis, Listenplatz, Beruf und Alter.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=election_candidate` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Person` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Name | Text | Pflicht; –200 |
| `party` | Partei | Text | –100 |
| `constituency` | Wahlkreis | Text | –100 |
| `list_position` | Listenplatz | Zahl | 1– |
| `profession` | Beruf | Text | –100 |
| `born` | Geburtsjahr | Zahl | 1900–2100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="election_candidate" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/election_candidate.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
