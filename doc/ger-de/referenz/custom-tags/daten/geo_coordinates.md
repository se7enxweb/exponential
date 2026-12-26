# Koordinaten (`geo_coordinates`)

Breite und Länge im Text in Grad, Minuten und Sekunden, mit einer Karte verlinkt, als schema.org-Koordinaten ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `geo-alt` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=geo_coordinates` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `GeoCoordinates` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `latitude` | Breite | Zahl | Pflicht; -90–90 |
| `longitude` | Länge | Zahl | Pflicht; -180–180 |
| `map` | Kartenlink | Auswahl | Vorgabe `osm`; `osm` (OpenStreetMap), `none` (Keiner) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="geo_coordinates" custom:latitude="52.5163" custom:longitude="13.3777"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/geo_coordinates.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
