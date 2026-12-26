# Veranstaltung (`event`)

Eine Veranstaltung mit Datum, Ort, Veranstalter und Status, als schema.org-Event ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | ja |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Event` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `start` | Beginn | Datum | Pflicht |
| `start_time` | Uhrzeit des Beginns | Text | –5 |
| `end` | Ende | Datum |  |
| `location` | Ort | Text | –200 |
| `organizer` | Veranstalter | Text | –200 |
| `mode` | Teilnahme | Auswahl | Vorgabe `offline`; `offline` (Vor Ort), `online` (Online), `mixed` (Vor Ort und online) |
| `status` | Status | Auswahl | Vorgabe `scheduled`; `scheduled` (Geplant), `postponed` (Verschoben), `cancelled` (Abgesagt), `moved_online` (Online verlegt) |
| `url` | Weitere Informationen | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="event" custom:title="Example" custom:start="2027-03-12" custom:start_time="19:30"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/event.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
