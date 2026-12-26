# Reihe (`series_info`)

Beschreibt eine Reihe von Büchern, Filmen oder Veranstaltungen: Zahl der Teile, Jahre und Reihenfolge.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `collection` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=series_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `timeline_entry`, `bibliography_entry` |
| schema.org | `CreativeWorkSeries` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `creator` | Geschaffen von | Text | –200 |
| `parts` | Teile | Zahl | 1– |
| `start` | Von | Zahl | 1000–9999 |
| `end` | Bis | Zahl | 1000–9999 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="series_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/series_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
