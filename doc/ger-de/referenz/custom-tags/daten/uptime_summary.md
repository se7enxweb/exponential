# Verfügbarkeitsübersicht (`uptime_summary`)

Die Verfügbarkeit von Diensten über einen Zeitraum in Prozent mit der zulässigen Ausfallzeit, verglichen mit einem Ziel.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=uptime_summary` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Dienste mit Verfügbarkeit in Prozent | Mehrzeiliger Text | Pflicht; –8000 |
| `target` | Ziel | Zahl | Vorgabe `99.9`; 0–100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="uptime_summary" custom:data="Website=99.98;API=99.91;Mail=100"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/uptime_summary.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
