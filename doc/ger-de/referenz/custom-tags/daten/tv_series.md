# Fernsehserie (`tv_series`)

Eine Fernsehserie mit Sender, Jahren, Staffeln und Folgen, als schema.org-TVSeries ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `display` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=tv_series` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `TVSeries` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `network` | Sender oder Dienst | Text | –100 |
| `first_year` | Erstausstrahlung | Zahl | 1900–2200 |
| `last_year` | Letzte Ausstrahlung | Zahl | 1900–2200 |
| `seasons` | Staffeln | Zahl | 1– |
| `episodes` | Folgen | Zahl | 1– |
| `creator` | Erfunden von | Text | –200 |
| `genre` | Genre | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="tv_series" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tv_series.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
