# Entscheidungsprotokoll (`decision_record`)

Hält eine Entscheidung fest: Status, Datum, Entscheider, Kontext, betrachtete Optionen und Folgen darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=decision_record` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `number` | Nummer | Text | –20 |
| `status` | Status | Auswahl | Vorgabe `accepted`; `proposed` (Vorgeschlagen), `accepted` (Angenommen), `rejected` (Abgelehnt), `superseded` (Ersetzt) |
| `date` | Entschieden am | Datum |  |
| `deciders` | Entschieden von | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="decision_record" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/decision_record.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
