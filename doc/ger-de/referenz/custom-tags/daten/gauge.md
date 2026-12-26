# Messanzeige (`gauge`)

Zeigt einen Wert auf einer Skala von Minimum bis Maximum, als Halbkreis-Anzeige mit dem Wert in Worten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=gauge` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `label` | Beschriftung | Text | Pflicht; –200 |
| `value` | Wert | Zahl | Pflicht |
| `min` | Minimum | Zahl | Vorgabe `0` |
| `max` | Maximum | Zahl | Vorgabe `100` |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="gauge" custom:label="Air quality index" custom:value="42"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/gauge.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
