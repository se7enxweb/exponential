# Bewertungsraster (`rubric`)

Ein Bewertungsraster: Kriterien in Zeilen, Stufen in Spalten und die Beschreibung jeder Stufe in den Zellen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=rubric` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Kriterien mit einer Beschreibung je Stufe | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Stufen | Text | Pflicht; –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="rubric" custom:data="Structure=Clear and logical, Mostly clear, Hard to follow;Evidence=Well supported, Some support, Little support" custom:series="Excellent, Good, Needs work"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/rubric.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
