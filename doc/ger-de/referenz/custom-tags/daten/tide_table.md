# Gezeitentabelle (`tide_table`)

Hoch- und Niedrigwasserzeiten und -höhen an einem Ort für einen oder mehrere Tage.

Jede Tide ist `uhrzeit HW|LW höhe`, HW für Hoch- und LW für Niedrigwasser.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-down-up` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=tide_table` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Tage mit Gezeiten | Mehrzeiliger Text | Pflicht; –8000 |
| `place` | Ort | Text | –100 |
| `unit` | Einheit der Höhe | Text | Vorgabe `m`; –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="tide_table" custom:data="2027-03-01=04:12 HW 3.4, 10:31 LW 0.6, 16:40 HW 3.5, 22:58 LW 0.5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tide_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
