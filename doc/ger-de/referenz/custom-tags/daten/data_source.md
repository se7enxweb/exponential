# Datenquelle (`data_source`)

Nennt die Quelle der gezeigten Daten, mit Herausgeber, Adresse und Abrufdatum.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `database` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=data_source` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `name` | Quelle | Text | Pflicht; –200 |
| `dataset` | Tabelle oder Datensatz | Text | –200 |
| `url` | Adresse | Adresse (URL) |  |
| `retrieved` | Abgerufen am | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="data_source" custom:name="Federal Statistical Office" custom:dataset="Table 12411-0001"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_source.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
