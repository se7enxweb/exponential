# Externe Datenliste (`data_list`)

Listet Datensätze einer externen JSON- oder CSV-Quelle als Liste aus Beschriftung und Wert, auf dem Server von einem erlaubten Host gelesen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `database` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=data_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `source` | Adresse der Quelle | Adresse (URL) | Pflicht; https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV) |
| `path` | Pfad in der Quelle | Text | –200 |
| `label_field` | Spalte der Beschriftung | Text | Pflicht; –100 |
| `value_field` | Spalte des Werts | Text | –100 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `10`; 1–200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="data_list" custom:source="https://example.org/feed.xml" custom:label_field="name" custom:value_field="value"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
