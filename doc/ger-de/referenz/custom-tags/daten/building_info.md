# Gebäudedaten (`building_info`)

Die Eckdaten eines Gebäudes: Architekt, Bauzeit, Höhe, Geschosse, Stil und Nutzung, und ob es denkmalgeschützt ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `building` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=building_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `LandmarksOrHistoricalBuildings` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `architect` | Architekt | Text | –200 |
| `built` | Bauzeit | Text | –40 |
| `height` | Höhe | Zahl | 0– |
| `floors` | Geschosse | Zahl | 0– |
| `style` | Stil | Text | –100 |
| `use` | Nutzung | Text | –100 |
| `listed` | Denkmalgeschützt | Ja/Nein | Vorgabe `false` |
| `address` | Adresse | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="building_info" custom:title="Example" custom:built="1894-1897"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/building_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
