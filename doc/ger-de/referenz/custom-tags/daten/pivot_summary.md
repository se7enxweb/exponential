# Kreuztabelle (`pivot_summary`)

Eine Kreuztabelle von Werten nach zwei Merkmalen mit Zeilen- und Spaltensummen, etwa Umsatz nach Region und Quartal.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=pivot_summary` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Spaltennamen | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="pivot_summary" custom:data="North=12,15,11;South=9,10,14" custom:series="Q1, Q2, Q3"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/pivot_summary.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
