# Vergleichszahl (`versus_stat`)

Vergleicht zwei Zahlen nebeneinander, etwa dieses Jahr mit dem Vorjahr oder eine Option mit einer anderen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-down-up` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=versus_stat` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `a_label` | Erste Beschriftung | Text | Pflicht; –100 |
| `a_value` | Erste Zahl | Text | Pflicht; –40 |
| `b_label` | Zweite Beschriftung | Text | Pflicht; –100 |
| `b_value` | Zweite Zahl | Text | Pflicht; –40 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="versus_stat" custom:a_label="2025" custom:a_value="1.2 m" custom:b_label="2026" custom:b_value="1.6 m"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/versus_stat.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
