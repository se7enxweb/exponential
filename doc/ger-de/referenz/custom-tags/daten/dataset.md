# Datensatz (`dataset`)

Beschreibt einen veröffentlichten Datensatz mit Lizenz, Abdeckung, Version und Schlagwörtern, als schema.org-Dataset.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `database` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=dataset` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `data_download`, `data_dictionary`, `data_source` |
| schema.org | `Dataset` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `publisher` | Herausgeber | Text | –200 |
| `license` | Adresse der Lizenz | Adresse (URL) |  |
| `temporal` | Zeitraum | Text | –100 |
| `spatial` | Gebiet | Text | –200 |
| `version` | Version | Text | –40 |
| `modified` | Zuletzt aktualisiert | Datum |  |
| `keywords` | Schlagwörter | Text | –300 |
| `url` | Startseite des Datensatzes | Adresse (URL) |  |
| `free` | Frei nutzbar | Ja/Nein | Vorgabe `true` |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="dataset" custom:title="Example" custom:temporal="2015/2025"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dataset.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
