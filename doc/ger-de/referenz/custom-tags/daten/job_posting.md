# Stellenanzeige (`job_posting`)

Ein Stellenangebot mit Arbeitgeber, Ort, Art der Anstellung, Gehaltsspanne und Bewerbungsschluss, als schema.org-JobPosting.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `briefcase` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=job_posting` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `JobPosting` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `employer` | Arbeitgeber | Text | Pflicht; –200 |
| `location` | Ort | Text | –200 |
| `remote` | Remote-Arbeit | Auswahl | Vorgabe `no`; `no` (Vor Ort), `hybrid` (Hybrid), `full` (Vollständig remote) |
| `employment` | Anstellungsart | Auswahl | Vorgabe `FULL_TIME`; `FULL_TIME` (Vollzeit), `PART_TIME` (Teilzeit), `CONTRACTOR` (Freiberuflich), `TEMPORARY` (Befristet), `INTERN` (Praktikum) |
| `salary_min` | Gehalt ab | Zahl | 0– |
| `salary_max` | Gehalt bis | Zahl | 0– |
| `currency` | Währung | Text | Vorgabe `EUR`; –3 |
| `posted` | Veröffentlicht am | Datum | Pflicht |
| `closes` | Bewerbung bis | Datum |  |
| `apply` | Bewerbungsadresse | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="job_posting" custom:title="Example" custom:employer="Example" custom:posted="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/job_posting.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
