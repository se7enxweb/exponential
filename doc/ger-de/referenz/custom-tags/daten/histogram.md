# Histogramm (`histogram`)

Zeigt die Verteilung einer Liste von Werten, gezählt in gleich breite Bereiche.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bar-chart-line` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=histogram` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Einheit | Text | –20 |
| `bins` | Anzahl der Bereiche | Zahl | Vorgabe `8`; 2–40 |
| `source` | Adresse der Quelle | Adresse (URL) | https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV), `feed` (RSS- oder Atom-Feed) |
| `path` | Pfad in der Quelle | Text | –200 |
| `label_field` | Spalte der Beschriftung | Text | –100 |
| `value_fields` | Spalten der Werte | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="histogram" custom:data="12,15,17,18,18,19,21,22,22,23,25,27,30,31,35"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/histogram.tpl` und `.../ezxmltags/email/histogram.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
