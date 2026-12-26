# Studiengang (`study_program`)

Ein Studiengang mit Abschluss, Dauer, Leistungspunkten, Sprache, Beginn und Zulassung, als schema.org-EducationalOccupationalProgram.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `building` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=study_program` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `EducationalOccupationalProgram` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `provider` | Hochschule oder Schule | Text | –200 |
| `degree` | Abschluss | Text | –100 |
| `semesters` | Regelstudienzeit in Semestern | Zahl | 1–20 |
| `credits` | Leistungspunkte | Zahl | 0– |
| `language` | Sprache | Text | –60 |
| `start` | Beginn | Text | –60 |
| `admission` | Zulassung | Auswahl | Vorgabe `open`; `open` (Zulassungsfrei), `restricted` (Zulassungsbeschränkt), `aptitude` (Eignungsprüfung) |
| `deadline` | Bewerbungsfrist | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="study_program" custom:title="Example" custom:degree="Master of Science" custom:start="Winter semester"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/study_program.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
