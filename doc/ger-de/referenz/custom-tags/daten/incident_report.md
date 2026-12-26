# Störungsmeldung (`incident_report`)

Ein Bericht über eine Störung: was betroffen war, Beginn und Ende, Auswirkung, Ursache und ergriffene Maßnahmen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `exclamation-diamond` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=incident_report` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `affected` | Betroffen | Text | –300 |
| `began` | Beginn | Datum |  |
| `began_time` | Uhrzeit Beginn | Text | –5 |
| `resolved` | Behoben | Datum |  |
| `resolved_time` | Uhrzeit Behebung | Text | –5 |
| `severity` | Schweregrad | Auswahl | Vorgabe `minor`; `minor` (Gering), `major` (Erheblich), `critical` (Kritisch) |
| `cause` | Ursache | Mehrzeiliger Text | –1000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="incident_report" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/incident_report.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
