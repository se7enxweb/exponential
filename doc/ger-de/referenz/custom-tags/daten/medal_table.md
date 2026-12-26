# Medaillenspiegel (`medal_table`)

Gold-, Silber- und Bronzemedaillen je Land oder Team mit Summe, in der angegebenen Reihenfolge.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `star` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=medal_table` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Länder: Gold, Silber, Bronze | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="medal_table" custom:data="Norway=16,8,13;Germany=12,10,5"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/medal_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
