# Wartungsfenster (`maintenance_window`)

Kündigt eine geplante Wartung an: betroffene Dienste, Beginn und Ende und die erwartete Auswirkung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `wrench-adjustable` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=maintenance_window` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `services` | Betroffene Dienste | Text | –300 |
| `date` | Datum | Datum | Pflicht |
| `start` | Von | Text | Pflicht; –5 |
| `end` | Bis | Text | –5 |
| `timezone` | Zeitzone | Text | Vorgabe `UTC`; –40 |
| `impact` | Auswirkung | Auswahl | Vorgabe `partial`; `none` (Keine Unterbrechung erwartet), `partial` (Teilweise Unterbrechung), `full` (Vollständige Unterbrechung) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="maintenance_window" custom:date="2026-12-26" custom:start="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/maintenance_window.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
