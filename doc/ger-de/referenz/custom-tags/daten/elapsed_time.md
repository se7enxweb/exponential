# Vergangene Zeit (`elapsed_time`)

Zeigt, wie lange etwas her ist, in Jahren oder Tagen, etwa das Alter eines Unternehmens oder eine Serie.

Die Zahl wird beim Erzeugen der Seite berechnet; eine gecachte Seite zeigt den Stand ihrer letzten Erzeugung, Jahre ändern sich einmal im Jahr.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock-history` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=elapsed_time` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Seit | Datum | Pflicht |
| `unit_kind` | Zählen in | Auswahl | Vorgabe `years`; `years` (Jahren), `days` (Tagen) |
| `label` | Beschriftung | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="elapsed_time" custom:date="1999-04-01" custom:label="of open source"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/elapsed_time.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
