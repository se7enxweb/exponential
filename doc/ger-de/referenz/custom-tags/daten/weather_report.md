# Wetterbericht (`weather_report`)

Das aktuelle Wetter an einem Ort: Lage, Temperatur, Wind, Luftfeuchte und Niederschlag zu einem Beobachtungszeitpunkt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `sun` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=weather_report` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Ort | Text | Pflicht; –200 |
| `condition` | Wetterlage | Auswahl | Vorgabe `sunny`; `sunny` (Sonnig), `partly_cloudy` (Teilweise bewölkt), `cloudy` (Bewölkt), `rain` (Regen), `thunder` (Gewitter), `snow` (Schnee), `fog` (Nebel) |
| `temperature` | Temperatur | Zahl | -100–70 |
| `wind` | Windgeschwindigkeit | Zahl | 0–500 |
| `humidity` | Luftfeuchte | Zahl | 0–100 |
| `precipitation` | Niederschlag | Zahl | 0– |
| `observed` | Beobachtet am | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="weather_report" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/weather_report.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
