# Balkendiagramm (`bar_chart`)

Vergleicht Werte über Kategorien als Balken, mit einer oder mehreren Reihen, nebeneinander oder gestapelt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bar-chart-line` |
| Im Standard-Set | ja |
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
| `orientation` | Ausrichtung | Auswahl | Vorgabe `horizontal`; `horizontal` (Waagerechte Balken), `vertical` (Senkrechte Säulen) |
| `layout` | Anordnung | Auswahl | Vorgabe `single`; `single` (Eine Reihe), `grouped` (Gruppierte Reihen), `stacked` (Gestapelte Reihen), `percent` (Gestapelt auf 100 %) |
| `style` | Stil | Auswahl | Vorgabe `bar`; `bar` (Balken), `lollipop` (Lollipops), `dot` (Punkte) |
| `source` | Adresse der Quelle | Adresse (URL) | https |
| `format` | Format der Quelle | Auswahl | Vorgabe `json`; `json` (JSON), `csv` (CSV), `feed` (RSS- oder Atom-Feed) |
| `path` | Pfad in der Quelle | Text | –200 |
| `label_field` | Spalte der Beschriftung | Text | –100 |
| `value_fields` | Spalten der Werte | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="bar_chart" custom:data="Berlin=3.8;Hamburg=1.9;Munich=1.5"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bar_chart.tpl` und `.../ezxmltags/email/bar_chart.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
