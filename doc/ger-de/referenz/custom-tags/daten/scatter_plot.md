# Streudiagramm (`scatter_plot`)

Zeigt den Zusammenhang zweier Messgrößen als Punkte, eine dritte Größe auf Wunsch als Punktgröße.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `three-dots` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=scatter_plot` einschalten |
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
<paragraph><custom name="scatter_plot" custom:data="A=1.2,30;B=2.5,42;C=3.1,38;D=4.8,61"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/scatter_plot.tpl` und `.../ezxmltags/email/scatter_plot.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
