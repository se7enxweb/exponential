# Veränderungstabelle (`change_table`)

Vergleicht je Zeile einen Vorher- und einen Nachher-Wert und berechnet die Änderung absolut und in Prozent.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `arrow-down-up` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=change_table` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Namen für vorher und nachher | Text | –200 |
| `unit` | Einheit | Text | –20 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="change_table" custom:data="Visitors=1200,1850;Orders=95,120;Returns=14,9" custom:series="2025,2026"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/change_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
