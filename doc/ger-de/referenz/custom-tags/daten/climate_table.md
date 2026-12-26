# Klimatabelle (`climate_table`)

Das Klima eines Ortes Monat für Monat: mittlere Höchst- und Tiefsttemperatur, Niederschlag und Sonnenstunden.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `sun` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=climate_table` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Monate: Höchstwert, Tiefstwert, Niederschlag, Sonne | Mehrzeiliger Text | Pflicht; –8000 |
| `place` | Ort | Text | –100 |
| `period` | Bezugszeitraum | Text | Vorgabe `1991-2020`; –40 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="climate_table" custom:data="Jan=3, -2, 42, 50;Jul=24, 14, 58, 230"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/climate_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
