# Statistische Angabe (`statistical_observation`)

Eine amtliche statistische Zahl mit dem Gemessenen, Ort, Zeitpunkt und Quelle, als schema.org-Observation ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=statistical_observation` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Observation` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `measured` | Was gemessen wurde | Text | Pflicht; –200 |
| `value` | Wert | Zahl | Pflicht |
| `unit` | Einheit | Text | –20 |
| `area` | Gebiet | Text | –200 |
| `period` | Zeitraum | Text | –60 |
| `source` | Quelle | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="statistical_observation" custom:measured="Unemployment rate" custom:value="3" custom:unit="%" custom:period="2026-11"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/statistical_observation.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
