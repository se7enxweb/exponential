# Schätzung (`estimate`)

Ein geschätzter Wert im Text mit Spanne oder Fehler, etwa 1,2 Millionen (1,0 bis 1,4) oder 42 ± 3.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `dash` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=estimate` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `value` | Schätzwert | Zahl | Pflicht |
| `low` | Untere Grenze | Zahl |  |
| `high` | Obere Grenze | Zahl |  |
| `margin` | Fehler (±) | Zahl | 0– |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="estimate" custom:value="42"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/estimate.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
