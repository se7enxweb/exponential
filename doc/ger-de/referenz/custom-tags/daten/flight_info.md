# Flug (`flight_info`)

Ein Flug mit Flugnummer, Fluggesellschaft, Abflug- und Zielflughafen, Zeiten und Terminal.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `send` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=flight_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Flight` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `number` | Flugnummer | Text | Pflicht; –10 |
| `airline` | Fluggesellschaft | Text | –100 |
| `from_airport` | Von | Text | Pflicht; –60 |
| `departs` | Abflug | Text | –5 |
| `to_airport` | Nach | Text | Pflicht; –60 |
| `arrives` | Ankunft | Text | –5 |
| `date` | Datum | Datum |  |
| `terminal` | Terminal | Text | –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="flight_info" custom:number="Example" custom:from_airport="FRA" custom:to_airport="JFK"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/flight_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
