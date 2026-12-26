# Umfrageergebnis (`survey_results`)

Die Antworten auf eine Umfragefrage als Balken mit ihrem Anteil, der Zahl der Befragten und der gestellten Frage.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bar-chart-line` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=survey_results` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `question` | Frage | Text | Pflicht; –300 |
| `data` | Antworten mit Anteilen | Mehrzeiliger Text | Pflicht; –8000 |
| `respondents` | Befragte | Zahl | 0– |
| `unit` | Einheit | Text | Vorgabe `%`; –20 |
| `source` | Adresse der Quelle | Adresse (URL) | https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV), `feed` (RSS- oder Atom-Feed) |
| `path` | Pfad in der Quelle | Text | –200 |
| `label_field` | Spalte der Beschriftung | Text | –100 |
| `value_fields` | Spalten der Werte | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="survey_results" custom:question="Example" custom:data="Yes=58;No=31;Not sure=11"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/survey_results.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
