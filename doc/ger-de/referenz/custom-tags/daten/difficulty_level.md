# Schwierigkeitsgrad (`difficulty_level`)

Zeigt eine Stufe auf einer kurzen Skala, etwa die Schwierigkeit eines Rezepts, einer Wanderung oder eines Kurses.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `sliders` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=difficulty_level` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `level` | Stufe | Zahl | Pflicht; 1–10 |
| `max` | Anzahl der Stufen | Zahl | Vorgabe `3`; 2–10 |
| `label` | Name der Stufe | Text | –60 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="difficulty_level" custom:level="2" custom:label="Medium"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/difficulty_level.tpl` und `.../ezxmltags/email/difficulty_level.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
