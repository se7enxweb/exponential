# Entfernungstabelle (`distance_table`)

Eine Tabelle der Entfernungen zwischen Orten, jeder Ort Zeile und Spalte, etwa Straßenentfernungen zwischen Städten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `table` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=distance_table` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Orte mit Entfernungen zu jedem Ort | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Einheit | Text | Vorgabe `km`; –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="distance_table" custom:data="Berlin=0,289,585;Hamburg=289,0,612;Munich=585,612,0"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/distance_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
