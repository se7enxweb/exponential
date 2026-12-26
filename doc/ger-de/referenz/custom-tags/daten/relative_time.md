# Relative Zeit (`relative_time`)

Ein Zeitpunkt im Text, der für den Leser als "vor 3 Tagen" oder "in 2 Stunden" erscheint, mit der genauen Zeit dahinter.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=relative_time` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/relative_time.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Datum | Datum | Pflicht |
| `time` | Uhrzeit | Text | Vorgabe `00:00`; –5 |
| `timezone` | Abstand zu UTC | Text | Vorgabe `+00:00`; –6 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="relative_time" custom:date="2026-12-24"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/relative_time.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
