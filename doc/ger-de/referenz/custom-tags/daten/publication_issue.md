# Ausgabe (`publication_issue`)

Eine Ausgabe einer Zeitschrift mit Jahrgang, Nummer, Datum und Seitenzahl, als schema.org-PublicationIssue ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-text` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=publication_issue` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `PublicationIssue` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `periodical` | Zeitschrift | Text | Pflicht; –200 |
| `volume` | Jahrgang | Text | –20 |
| `issue` | Heft | Text | –20 |
| `date` | Erschienen | Datum |  |
| `pages` | Seiten | Zahl | 1– |
| `issn` | ISSN | Text | –9 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="publication_issue" custom:title="Example" custom:periodical="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/publication_issue.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
