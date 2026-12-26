# Skalendiagramm (`likert_chart`)

Zeigt Antworten auf einer Zustimmungsskala als Balken, nach links für Ablehnung, nach rechts für Zustimmung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `sliders` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=likert_chart` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Namen der Reihen | Text | –400 |
| `unit` | Einheit | Text | –20 |
| `source` | Adresse der Quelle | Adresse (URL) | https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV), `feed` (RSS- oder Atom-Feed) |
| `path` | Pfad in der Quelle | Text | –200 |
| `label_field` | Spalte der Beschriftung | Text | –100 |
| `value_fields` | Spalten der Werte | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="likert_chart" custom:data="Easy to use=5,10,30,55;Fast=8,17,40,35"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/likert_chart.tpl` und `.../ezxmltags/email/likert_chart.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
