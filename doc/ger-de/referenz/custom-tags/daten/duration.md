# Dauer (`duration`)

Eine Zeitdauer im Text wie 1 Std. 30 Min., maschinenlesbar als ISO-8601-Dauer.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `hourglass-split` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=duration` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `hours` | Stunden | Zahl | Vorgabe `0`; 0–100000 |
| `minutes` | Minuten | Zahl | Vorgabe `0`; 0–59 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="duration"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/duration.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
