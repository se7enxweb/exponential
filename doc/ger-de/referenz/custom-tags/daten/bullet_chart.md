# Bullet-Diagramm (`bullet_chart`)

Zeigt einen Messwert im Vergleich zu seinem Ziel und zu Bereichen für schwach, befriedigend und gut.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=bullet_chart` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `value` | Wert | Zahl | Pflicht |
| `target` | Ziel | Zahl |  |
| `poor` | Obergrenze schwach | Zahl |  |
| `satisfactory` | Obergrenze befriedigend | Zahl |  |
| `max` | Maximum | Zahl | Vorgabe `100`; 0– |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="bullet_chart" custom:value="72" custom:target="80" custom:poor="50" custom:satisfactory="75"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bullet_chart.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
