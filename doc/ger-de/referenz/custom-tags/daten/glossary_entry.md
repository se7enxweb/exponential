# Glossareintrag (`glossary_entry`)

Ein Begriff eines Glossars mit seiner Definition, Abkürzung und weiteren Bezeichnungen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bookmark` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=glossary_entry` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `DefinedTerm` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `term` | Begriff | Text | Pflicht; –200 |
| `abbreviation` | Abkürzung | Text | –40 |
| `also` | Auch genannt | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="glossary_entry" custom:term="Latency"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/glossary_entry.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
