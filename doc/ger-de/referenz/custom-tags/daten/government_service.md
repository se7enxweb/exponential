# Verwaltungsleistung (`government_service`)

Eine Verwaltungsleistung mit zuständiger Stelle, Berechtigten, Gebühren, Bearbeitungszeit und benötigten Unterlagen, als schema.org-GovernmentService.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bank` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=government_service` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `GovernmentService` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `office` | Zuständige Stelle | Text | –200 |
| `audience` | Berechtigte | Text | –200 |
| `fee` | Gebühr | Text | –60 |
| `processing` | Bearbeitungszeit | Text | –60 |
| `documents` | Benötigte Unterlagen | Mehrzeiliger Text | –1000 |
| `url` | Online beantragen | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="government_service" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/government_service.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
