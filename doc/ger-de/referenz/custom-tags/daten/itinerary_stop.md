# Reisestation (`itinerary_stop`)

Eine Station oder ein Tag eines Reiseverlaufs mit Tag, Ort, Übernachtung und Strecke.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `geo-alt` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=itinerary_stop` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `day` | Tag | Zahl | 1–365 |
| `title` | Ort | Text | Pflicht; –200 |
| `overnight` | Übernachtung | Text | –200 |
| `distance` | Strecke | Zahl | 0– |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="itinerary_stop" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/itinerary_stop.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
