# Sitzungsprotokoll (`meeting_minutes`)

Das Protokoll einer Sitzung: Datum, Ort, Leitung, Anwesende und Entschuldigte; Tagesordnungspunkte, Beschlüsse und Aufgaben stehen darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-text` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=meeting_minutes` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `agenda_item`, `action_item`, `decision_record` |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `date` | Datum | Datum | Pflicht |
| `place` | Ort | Text | –200 |
| `chair` | Leitung | Text | –100 |
| `minutes_by` | Protokoll | Text | –100 |
| `attendees` | Anwesend | Mehrzeiliger Text | –2000 |
| `apologies` | Entschuldigt | Text | –1000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="meeting_minutes" custom:title="Example" custom:date="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/meeting_minutes.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
