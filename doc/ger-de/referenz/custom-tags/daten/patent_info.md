# Patent (`patent_info`)

Ein Patent mit Nummer, Titel, Erfindern, Inhaber, Anmelde- und Erteilungsdatum und Status.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `lightning` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=patent_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `number` | Patentnummer | Text | Pflicht; –40 |
| `title` | Titel | Text | Pflicht; –200 |
| `inventors` | Erfinder | Text | –300 |
| `holder` | Inhaber | Text | –200 |
| `filed` | Angemeldet | Datum |  |
| `granted` | Erteilt | Datum |  |
| `status` | Status | Auswahl | Vorgabe `granted`; `pending` (Angemeldet), `granted` (Erteilt), `expired` (Erloschen) |
| `url` | Registereintrag | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="patent_info" custom:number="EP 1 234 567 B1" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/patent_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
