# Wachstumsrate (`growth_rate`)

Berechnet die Veränderung zwischen zwei Werten: absolut, in Prozent und über mehrere Jahre die durchschnittliche jährliche Wachstumsrate.

Die jährliche Rate wird auf dem Server durch Intervallhalbierung auf 0,01 Prozent genau bestimmt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `graph-up-arrow` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=growth_rate` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `start` | Anfangswert | Zahl | Pflicht |
| `end` | Endwert | Zahl | Pflicht |
| `years` | Jahre dazwischen | Zahl | 0–200 |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="growth_rate" custom:start="120" custom:end="180" custom:years="5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/growth_rate.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
