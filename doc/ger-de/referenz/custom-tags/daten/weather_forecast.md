# Wettervorhersage (`weather_forecast`)

Eine Vorhersage für die nächsten Tage mit Wetterlage, Höchst- und Tiefsttemperatur und Regenwahrscheinlichkeit, von Hand oder aus einer Quelle.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `sun` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=weather_forecast` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Tage: Wetterlage, Höchstwert, Tiefstwert, Regenwahrscheinlichkeit | Mehrzeiliger Text | Pflicht; –8000 |
| `place` | Ort | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="weather_forecast" custom:data="Monday=Sunny, 18, 7, 10;Tuesday=Rain, 14, 9, 80"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/weather_forecast.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
