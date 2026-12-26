# Luftqualität (`air_quality`)

Die Luftqualität an einer Messstation: die Stufe in Worten, der Index und der Schadstoff, der sie bestimmt, mit dem Zeitpunkt der Messung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=air_quality` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `level` | Stufe | Auswahl | Pflicht; Vorgabe `good`; `good` (Gut), `fair` (Mittel), `moderate` (Mäßig), `poor` (Schlecht), `very_poor` (Sehr schlecht), `extremely_poor` (Äußerst schlecht) |
| `index` | Indexwert | Zahl | 0–1000 |
| `pollutant` | Hauptschadstoff | Auswahl | Vorgabe ``; `` (Keine Angabe), `pm25` (Feinstaub (PM2,5)), `pm10` (Feinstaub (PM10)), `o3` (Ozon), `no2` (Stickstoffdioxid), `so2` (Schwefeldioxid) |
| `station` | Messstation | Text | –200 |
| `date` | Datum | Datum |  |
| `time` | Uhrzeit | Text | –5 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="air_quality" custom:level="good"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/air_quality.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
