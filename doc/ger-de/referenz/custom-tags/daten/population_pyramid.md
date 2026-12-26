# Bevölkerungspyramide (`population_pyramid`)

Zeigt zwei Gruppen nach Altersstufen als Balken links und rechts einer Mittellinie.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `people` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=population_pyramid` einschalten |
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
<paragraph><custom name="population_pyramid" custom:data="80+=2.1,3.4;60-79=9.8,10.9;40-59=13.6,13.2;20-39=12.4,11.8;0-19=9.5,9.0"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/population_pyramid.tpl` und `.../ezxmltags/email/population_pyramid.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
