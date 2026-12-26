# Tempo (`pace`)

Berechnet Tempo und Geschwindigkeit aus Strecke und Zeit, etwa 5:15 min/km und 11,4 km/h für 10 km in 52:30.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=pace` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `distance` | Strecke in km | Zahl | Pflicht; 0.01–100000 |
| `time` | Zeit | Text | Pflicht; –8 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="pace" custom:distance="10" custom:time="52:30"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/pace.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
