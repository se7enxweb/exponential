# Daten-Download (`data_download`)

Eine Datei eines Datensatzes zum Herunterladen, mit Format und Größe, als schema.org-DataDownload.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `download` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=data_download` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `DataDownload` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Name | Text | Pflicht; –200 |
| `url` | Adresse der Datei | Adresse (URL) | Pflicht |
| `format` | Format | Auswahl | Vorgabe `csv`; `csv` (CSV), `json` (JSON), `xlsx` (Excel), `xml` (XML), `parquet` (Parquet), `zip` (ZIP-Archiv), `pdf` (PDF), `other` (Anderes) |
| `size` | Größe | Text | –30 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="data_download" custom:title="Example" custom:url="https://example.org/data/cities.csv" custom:size="2.4 MB"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_download.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
