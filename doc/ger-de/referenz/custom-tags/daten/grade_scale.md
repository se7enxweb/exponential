# Notenskala (`grade_scale`)

Eine Notenskala mit den Noten, ihren Bezeichnungen und den jeweils nötigen Punkten oder Prozenten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `list-ul` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=grade_scale` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Noten: Bezeichnung, Bereich | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="grade_scale" custom:data="1=Very good, 92-100;2=Good, 81-91;3=Satisfactory, 67-80"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/grade_scale.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
