# Externer Datensatz (`remote_record`)

Zeigt die Felder eines Datensatzes aus einer externen JSON-Quelle, etwa die Angaben eines öffentlichen Registereintrags.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `file-earmark-code` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=remote_record` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `source` | Adresse der Quelle | Adresse (URL) | Pflicht; https |
| `path` | Pfad in der Quelle | Text | –200 |
| `fields` | Gezeigte Felder | Text | Pflicht; –400 |
| `labels` | Beschriftungen der Felder | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="remote_record" custom:source="https://example.org/feed.xml" custom:fields="name, population, area" custom:labels="Name, Population, Area"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/remote_record.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
