# Verbindung (`transit_connection`)

Eine Verbindung im öffentlichen Verkehr mit ihren Abschnitten: Linien, Abfahrts- und Ankunftszeiten und Umstiegen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-right` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=transit_connection` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Abschnitte: Abfahrt, Ankunft, Linie, nach | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="transit_connection" custom:data="Main Station=08:12, 08:31, S1, Airport;Airport=08:45, 09:20, Bus 77, Trade Fair"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/transit_connection.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
