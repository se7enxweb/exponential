# Ortszeit (`local_time`)

Datum und Uhrzeit im Text, in UTC angegeben und in der Zeitzone jedes Lesers gezeigt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `globe` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=local_time` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/local_time.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Datum (UTC) | Datum | Pflicht |
| `time` | Uhrzeit (UTC) | Text | Pflicht; –5 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="local_time" custom:date="2027-01-15" custom:time="16:00"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/local_time.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
