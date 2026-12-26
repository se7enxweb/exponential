# Archivale (`archive_record`)

Eine Archivale mit Signatur, Laufzeit, Umfang, Provenienz und Zugangsbedingungen, nach ISAD(G).

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `archive` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=archive_record` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `ArchiveComponent` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `reference` | Signatur | Text | Pflicht; –100 |
| `dates` | Laufzeit | Text | –60 |
| `extent` | Umfang | Text | –100 |
| `creator` | Provenienz | Text | –200 |
| `holder` | Verwahrt von | Text | –200 |
| `access` | Zugang | Auswahl | Vorgabe `open`; `open` (Frei), `restricted` (Eingeschränkt), `closed` (Gesperrt) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="archive_record" custom:title="Example" custom:reference="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/archive_record.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
