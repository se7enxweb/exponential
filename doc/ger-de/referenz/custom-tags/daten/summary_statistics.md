# Kennwerte einer Reihe (`summary_statistics`)

Berechnet Anzahl, Summe, Mittelwert, Median, Minimum, Maximum und Standardabweichung einer Werteliste.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `123` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=summary_statistics` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `values` | Werte | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="summary_statistics" custom:values="12,15,17,18,21,22,30"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/summary_statistics.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
